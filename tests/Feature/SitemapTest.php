<?php

namespace Tests\Feature;

use App\Enums\PolicyAudience;
use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** sitemap:generate (GenerateSiteMap) y su tarea diaria */
class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private string $public;

    protected function setUp(): void
    {
        parent::setUp();

        // No pisar public/sitemap.xml del proyecto
        $this->public = storage_path('framework/testing/sitemap-' . uniqid());
        File::ensureDirectoryExists($this->public);
        $this->app->usePublicPath($this->public);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->public);

        parent::tearDown();
    }

    private function generate(): string
    {
        $this->artisan('sitemap:generate')->assertSuccessful();

        return File::get($this->public . '/sitemap.xml');
    }

    public function test_incluye_lo_publico_y_deja_fuera_adultos_borradores_y_borrados(): void
    {
        $work = Work::factory()->create();
        $adult = Work::factory()->adult()->create();
        $trashed = Work::factory()->create();
        $author = Author::factory()->create();
        $adultAuthor = Author::factory()->create();
        $adultAuthor->works()->attach($adult);

        $editor = fn() => User::factory()->editor()->create();
        $post = Post::factory()->forWork($work)->ownedBy($editor())->create();
        $draft = Post::factory()->forWork($work)->ownedBy($editor())->draft()->create();
        $adultPost = Post::factory()->forWork($adult)->ownedBy($editor())->create();
        $orphan = Post::factory()->forWork($trashed)->ownedBy($editor())->create();
        $trashed->delete();

        $users = Post::factory()->policy()->create(['code' => 'reglas', 'audience' => PolicyAudience::Users]);
        $editors = Post::factory()->policy()->create(['code' => 'solo-editores', 'audience' => PolicyAudience::Editors]);

        $xml = $this->generate();

        foreach ([route('main'), route('works.index'), route('works.show', $work), route('authors.show', $author),
            route('works.posts.show', [$work, $post]), route('policies.show', $users->code)] as $url) {
            $this->assertStringContainsString("<loc>{$url}</loc>", $xml);
        }

        foreach ([route('works.show', $adult), route('works.show', $trashed), route('authors.show', $adultAuthor),
            route('works.posts.show', [$work, $draft]), route('works.posts.show', [$adult, $adultPost]),
            route('works.posts.show', [$trashed, $orphan]), route('policies.show', $editors->code), route('claims.create')] as $url) {
            $this->assertStringNotContainsString("<loc>{$url}</loc>", $xml);
        }

        $this->assertStringContainsString('<lastmod>', $xml);
    }

    public function test_con_la_base_vacia_genera_las_paginas_fijas(): void
    {
        $xml = $this->generate();

        $this->assertSame(7, substr_count($xml, '<url>'));
    }

    public function test_se_regenera_cada_noche(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn($event) => str_contains($event->command ?? '', 'sitemap:generate'));

        $this->assertNotNull($event);
        $this->assertSame('0 4 * * *', $event->expression);
    }
}
