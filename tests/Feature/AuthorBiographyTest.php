<?php

namespace Tests\Feature;

use App\Enums\ConsentContext;
use App\Enums\EntityStatus;
use App\Enums\RevisionStatus;
use App\Models\Author;
use App\Models\ConsentTerm;
use App\Models\EntityRevision;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Biografía de un autor (artículo con author_id): una en toda la web, de la comunidad.
 * Es del administrador, la edita cualquier editor y pasa por revisión con la ficha del autor.
 */
class AuthorBiographyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;
    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->editor = User::factory()->editor()->create();
        $this->author = Author::factory()->verified()->create();
        EntityRevision::query()->delete();
    }

    private function biography(array $attrs = []): Post
    {
        $post = Post::factory()->ownedBy($this->admin)->forAuthor($this->author)
            ->create($attrs + ['publish_date' => now()->subDay()->toDateString()]);
        app(MarkdownService::class)->import($post, 'es', "## Vida\n\n" . str_repeat('Texto de la vida. ', 60));

        return $post;
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title'          => ['es' => 'Biografía', 'en' => null],
            'description'    => ['es' => null, 'en' => null],
            'publish_date'   => null,
            'content_locale' => 'es',
            'work_id'        => null,
            'author_id'      => $this->author->id,
            'accept_terms'   => ConsentTerm::activeIds(ConsentContext::PostCreate),
            ...$overrides,
        ];
    }

    private function saveContent(Post $post, User $as, string $content, ?string $version = null)
    {
        $version ??= app(MarkdownService::class)->source($post->fresh(), 'es')['version'];

        return $this->actingAs($as)->putJson(route('authors.content.update', $this->author),
            ['content' => $content, 'locale' => 'es', 'version' => $version]);
    }

    private function assertModerated(): EntityRevision
    {
        $ticket = EntityRevision::sole();

        $this->assertSame(EntityStatus::Pending, $this->author->fresh()->status);
        $this->assertSame(RevisionStatus::Pending, $ticket->status);
        $this->assertSame('author', $ticket->revisable_type);
        $this->assertSame($this->author->id, $ticket->revisable_id);

        return $ticket;
    }

    public function test_la_que_crea_un_editor_es_del_administrador_y_queda_pendiente(): void
    {
        $this->actingAs($this->editor)->post(route('panel.posts.store'), $this->payload())
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame($this->admin->id, Post::sole()->user_id);

        $changes = $this->assertModerated()->diff();
        $this->assertSame('Biografía', $changes['article_title.es']['new']);
        $this->assertStringContainsString('## Biografía', $changes['article_content.es']['new']);
    }

    public function test_la_que_crea_un_administrador_es_suya_y_queda_verificada(): void
    {
        $other = User::factory()->admin()->create();

        $this->actingAs($other)->post(route('panel.posts.store'), $this->payload())->assertSessionHasNoErrors();

        $this->assertSame($other->id, Post::sole()->user_id);
        $this->assertTrue($this->author->fresh()->isVerified());
    }

    public function test_un_autor_no_puede_tener_dos(): void
    {
        $this->biography();

        $this->actingAs($this->editor)->post(route('panel.posts.store'), $this->payload())->assertSessionHasErrors('author_id');
    }

    public function test_cualquier_editor_edita_sus_datos_y_un_usuario_comun_no(): void
    {
        $post = $this->biography();

        $this->actingAs(User::factory()->create())->put(route('panel.posts.update', $post), $this->payload());
        $this->assertSame(0, EntityRevision::count());

        $this->actingAs($this->editor)->get(route('panel.posts.edit', $post))->assertOk();
        $this->put(route('panel.posts.update', $post), $this->payload(['title' => ['es' => 'Nuevo', 'en' => null]]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nuevo', $post->fresh()->getTranslation('title', 'es'));
        $this->assertSame($this->admin->id, $post->fresh()->user_id);
        $this->assertSame('Nuevo', $this->assertModerated()->diff()['article_title.es']['new']);
    }

    public function test_cualquier_editor_escribe_el_contenido_y_el_admin_lo_acepta(): void
    {
        $post = $this->biography();

        $this->saveContent($post, $this->editor, "## Vida\n\nCambiado. " . str_repeat('Más texto. ', 60))->assertOk();

        $ticket = $this->assertModerated();
        $this->assertStringContainsString('Cambiado', $ticket->diff()['article_content.es']['new']);

        $this->actingAs($this->admin)->get(route('panel.backoffice.tickets.show', $ticket))->assertOk();
        $this->put(route('panel.backoffice.tickets.approve', $ticket))->assertSessionHas('success');
        $this->assertTrue($this->author->fresh()->isVerified());
    }

    public function test_un_conflicto_no_guarda_ni_verifica_ni_deja_ticket(): void
    {
        $post = $this->biography();
        $this->author->markAsPending();
        EntityRevision::query()->delete();

        $this->saveContent($post, $this->admin, 'Otro', 'version-antigua')->assertStatus(409);

        $this->assertSame(EntityStatus::Pending, $this->author->fresh()->status);
        $this->assertSame(0, EntityRevision::count());
    }

    public function test_un_usuario_comun_no_escribe_el_contenido(): void
    {
        $post = $this->biography();

        $this->saveContent($post, User::factory()->create(), 'Otro')->assertForbidden();
        $this->actingAs($this->editor)->putJson(
            route('authors.content.update', Author::factory()->create()),
            ['content' => 'x', 'locale' => 'es', 'version' => 'x'],
        )->assertForbidden();
    }

    public function test_subir_una_imagen_desde_el_editor_pasa_por_revision(): void
    {
        $this->biography();

        $this->actingAs($this->editor)
            ->postJson(route('authors.media.store', $this->author), ['image' => UploadedFile::fake()->image('retrato.png')])
            ->assertCreated()->assertJsonPath('media.name', 'retrato');

        $this->assertStringContainsString('retrato', $this->assertModerated()->diff()['article_gallery']['new']);
    }

    public function test_solo_los_editores_reciben_el_contenido_editable_y_la_ven_sin_publicar(): void
    {
        $post = $this->biography();
        $url = route('authors.show', $this->author);

        $this->get($url)->assertInertia(fn($page) => $page->where('source', null)->has('locales'));
        $this->actingAs($this->editor)->get($url)->assertInertia(fn($page) => $page->has('source.version'));

        $post->update(['publish_date' => null]);
        $this->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertRedirect();
    }

    public function test_el_tema_no_cambia_de_tipo_al_editar(): void
    {
        $post = $this->biography();
        $work = Work::factory()->create();
        $this->actingAs($this->editor);

        $this->put(route('panel.posts.update', $post), $this->payload(['work_id' => $work->id, 'author_id' => null]))
            ->assertSessionHasErrors(['work_id', 'author_id']);
        $this->put(route('panel.posts.update', $post), $this->payload(['author_id' => Author::factory()->create()->id]))
            ->assertSessionHasErrors('author_id');

        $own = Post::factory()->ownedBy($this->editor)->forWork($work)->create();
        $this->put(route('panel.posts.update', $own), $this->payload(['author_id' => Author::factory()->create()->id]))
            ->assertSessionHasErrors('author_id');
    }

    public function test_solo_un_admin_la_borra(): void
    {
        $post = $this->biography();

        $this->assertFalse($this->editor->can('delete', $post));
        $this->assertTrue($this->admin->can('delete', $post));
    }

    public function test_un_post_de_obra_sigue_siendo_solo_de_su_autor_y_sin_tickets(): void
    {
        $work = Work::factory()->create();
        $post = Post::factory()->ownedBy($this->editor)->forWork($work)->create();
        EntityRevision::query()->delete();

        $this->assertFalse(User::factory()->editor()->create()->can('update', $post));
        $this->actingAs($this->editor)->put(route('panel.posts.update', $post), $this->payload(['work_id' => $work->id, 'author_id' => null]))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, EntityRevision::count());
    }

    public function test_si_un_admin_deja_de_serlo_sus_biografias_pasan_a_otro(): void
    {
        $post = $this->biography();
        $other = User::factory()->admin()->create();

        $this->actingAs($other)->put(route('panel.backoffice.users.update', $this->admin), ['role' => 'editor', 'featured_quota' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame($other->id, $post->fresh()->user_id);
    }

    public function test_la_migracion_pasa_las_de_los_editores_al_administrador(): void
    {
        $post = $this->biography();
        DB::table('posts')->where('id', $post->id)
            ->update(['user_id' => $this->editor->id, 'featured_at' => now(), 'featured_by' => $this->editor->id]);
        $own = Post::factory()->ownedBy($this->editor)->forWork(Work::factory()->create())->create();

        (require database_path('migrations/2026_12_13_100400_assign_author_posts_to_admin.php'))->up();

        $this->assertSame($this->admin->id, $post->fresh()->user_id);
        $this->assertNull($post->fresh()->featured_at);
        $this->assertSame($this->editor->id, $own->fresh()->user_id);
    }
}
