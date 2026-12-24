<?php

namespace Tests\Feature;

use App\Enums\PostHiddenReason;
use App\Enums\UserRole;
use App\Models\Claim;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Models\ViolationLog;
use App\Models\Work;
use App\Services\ContentPurgeService;
use App\Services\EditorRoleService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** Borrado definitivo (ContentPurgeService) y la tarea diaria content:purge. */
class ContentPurgeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Notification::fake();

        $this->admin = User::factory()->admin()->create();
        $this->editor = User::factory()->editor()->create();
    }

    private function makePost(array $attributes = []): Post
    {
        $post = Post::factory()->forWork(Work::factory()->create())->ownedBy($this->editor)
            ->create(['publish_date' => now()->subDay()->toDateString(), ...$attributes]);

        Storage::disk('local')->put($this->file($post), 'texto');
        Storage::disk('local')->put("history/{$post->id}-{$post->code}/es/20260101-000000-000000.md", 'antes');
        $post->addMedia(UploadedFile::fake()->image('a.png'))->toMediaCollection('gallery');

        return $post;
    }

    private function file(Post $post): string
    {
        return $this->editor->path($post->code) . 'content.md';
    }

    private function purge(Post ...$posts): \Illuminate\Support\Collection
    {
        return app(ContentPurgeService::class)->purgePosts(new Collection($posts));
    }

    public function test_borra_el_post_con_todo_lo_que_cuelga(): void
    {
        $post = $this->makePost();
        $other = $this->makePost();
        $image = $post->getFirstMedia('gallery');
        $path = $image->getPathRelativeToRoot();

        $comment = Comment::factory()->create(['post_id' => $post->id]);
        Comment::factory()->replyTo($comment)->create();
        $only = Report::factory()->forPost($post)->create();
        $only->media()->attach($image->id);
        $shared = Report::factory()->forPost($post)->create();
        $shared->posts()->attach($other);
        $claim = Claim::factory()->resolved(\App\Enums\ClaimStatus::Rejected, $this->admin)->create();
        $claim->posts()->attach($post);
        $claim->media()->attach($image->id);
        $log = ViolationLog::factory()->create(['user_id' => $this->editor->id, 'post_id' => $post->id]);

        $this->assertTrue($this->purge($post)->isEmpty());

        $this->assertNull(Post::withTrashed()->find($post->id));
        $this->assertSame(0, Comment::count());
        $this->assertNull(Report::find($only->id));
        $this->assertSame([$other->id], Report::find($shared->id)->posts->modelKeys());
        $this->assertNotNull($claim->fresh());
        $this->assertSame(0, DB::table('claims_post')->count());
        $this->assertNotNull(DB::table('claims_media')->where('claims_id', $claim->id)->value('snapshot'));
        $this->assertNull($log->fresh()->post_id);
        $this->assertDatabaseMissing('media', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('local')->assertMissing($this->file($post));
        Storage::disk('local')->assertMissing("history/{$post->id}-{$post->code}/es/20260101-000000-000000.md");
        Storage::disk('local')->assertExists($this->file($other));
        $this->assertNotNull($other->fresh()->getFirstMedia('gallery'));
    }

    public function test_con_una_reclamacion_abierta_no_se_borra(): void
    {
        [$direct, $byImage, $free] = [$this->makePost(), $this->makePost(), $this->makePost()];

        Claim::factory()->underReview()->create()->posts()->attach($direct);
        Claim::factory()->create()->media()->attach($byImage->getFirstMedia('gallery')->id);
        Claim::factory()->expired()->create()->posts()->attach($free);

        $blocked = $this->purge($direct, $byImage, $free);

        $this->assertEqualsCanonicalizing([$direct->id, $byImage->id], $blocked->pluck('id')->all());
        $this->assertNotNull($direct->fresh()->getFirstMedia('gallery'));
        Storage::disk('local')->assertExists($this->file($direct));
        $this->assertNull(Post::withTrashed()->find($free->id));
    }

    public function test_las_paginas_y_biografias_se_ignoran(): void
    {
        $policy = Post::factory()->policy()->create();
        $biography = Post::factory()->forAuthor()->create();

        $this->purge($policy, $biography);

        $this->assertNotNull($policy->fresh());
        $this->assertNotNull($biography->fresh());
    }

    public function test_si_la_transaccion_falla_no_se_pierde_ningun_archivo(): void
    {
        $post = $this->makePost();
        $path = $post->getFirstMedia('gallery')->getPathRelativeToRoot();
        Post::forceDeleted(fn() => throw new RuntimeException('fallo'));

        try {
            $this->purge($post);
            $this->fail('Debía fallar');
        } catch (RuntimeException) {
        }

        $this->assertNotNull($post->fresh());
        $this->assertNotNull($post->fresh()->getFirstMedia('gallery'));
        Storage::disk('public')->assertExists($path);
        Storage::disk('local')->assertExists($this->file($post));
    }

    public function test_la_tarea_borra_a_los_30_dias_lo_que_un_ex_editor_no_conserva(): void
    {
        $published = $this->makePost();
        $draft = $this->makePost(['publish_date' => null]);
        $withdrawn = $this->makePost();
        $withdrawn->hide(PostHiddenReason::Moderation);

        app(EditorRoleService::class)->revoke($this->editor, $this->admin);

        $this->travel(29)->days();
        $this->artisan('content:purge')->assertSuccessful();
        $this->assertNotNull(Post::find($draft->id));

        $this->travel(2)->days();
        $this->artisan('content:purge')->assertSuccessful();

        $this->assertNull(Post::withTrashed()->find($draft->id));
        $this->assertNotNull(Post::find($published->id));
        // Retirado pero publicado: lo conserva, así que no se borra
        $this->assertNotNull(Post::find($withdrawn->id));
    }

    public function test_sin_conservarlos_se_borran_tambien_los_retirados(): void
    {
        $withdrawn = $this->makePost();
        $withdrawn->hide(PostHiddenReason::Moderation);
        $published = $this->makePost();
        $this->editor->forceFill(['keeps_posts' => false])->save();

        app(EditorRoleService::class)->revoke($this->editor, $this->admin);
        $this->travel(31)->days();
        $this->artisan('content:purge');

        $this->assertNull(Post::withTrashed()->find($withdrawn->id));
        $this->assertNull(Post::withTrashed()->find($published->id));
    }

    public function test_un_retirado_de_un_editor_no_se_borra_nunca(): void
    {
        $post = $this->makePost();
        $post->hide(PostHiddenReason::Moderation);

        $this->travel(90)->days();
        $this->artisan('content:purge');

        $this->assertNotNull(Post::find($post->id));
    }

    public function test_sin_zip_no_borra_y_lo_vuelve_a_pedir(): void
    {
        $draft = $this->makePost(['publish_date' => null]);
        $this->editor->forceFill(['role' => UserRole::User])->save();
        $draft->hide(PostHiddenReason::AuthorLeft);
        $this->travel(31)->days();
        // ZIP anterior a ocultarlo: no vale
        $this->editor->forceFill(['contributions_exported_at' => now()->subDays(40)])->save();
        $this->mock(\App\Services\PostPdfService::class)->shouldReceive('make')->andThrow(new RuntimeException('pdf'));

        $this->artisan('content:purge')->assertSuccessful();

        $this->assertNotNull(Post::find($draft->id));
    }

    public function test_un_zip_que_faltaba_se_relanza_y_borra_en_la_siguiente_pasada(): void
    {
        $draft = $this->makePost(['publish_date' => null]);
        $this->editor->forceFill(['role' => UserRole::User])->save();
        $draft->hide(PostHiddenReason::AuthorLeft);
        $this->travel(31)->days();

        $this->artisan('content:purge');
        $this->assertNotNull(Post::find($draft->id));
        $this->assertNotNull($this->editor->fresh()->contributions_exported_at);

        $this->artisan('content:purge');
        $this->assertNull(Post::withTrashed()->find($draft->id));
    }
}
