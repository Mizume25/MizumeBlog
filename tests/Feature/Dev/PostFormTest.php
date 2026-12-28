<?php

namespace Tests\Feature;

use App\Enums\ConsentContext;
use App\Enums\MediaType;
use App\Enums\PostType;
use App\Models\ConsentTerm;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Formulario del taller: panel.posts.store / panel.posts.update (PostController),
 * con el gestor de imágenes (PostGalleryService) y el .md (MarkdownService::import).
 */
class PostFormTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private Work $work;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->editor = User::factory()->editor()->create();
        $this->work = Work::factory()->create();
    }

    /** Texto suficiente para publicar */
    private function longText(): string
    {
        return "## Sección\n\n" . str_repeat('Texto de la lectura. ', 40);
    }

    private function md(string $content, string $name = 'post.md'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title'          => ['es' => 'Mi lectura', 'en' => null],
            'description'    => ['es' => null, 'en' => null],
            'publish_date'   => null,
            'content_locale' => 'es',
            'work_id'        => $this->work->id,
            'author_id'      => null,
            'accept_terms'   => ConsentTerm::activeIds(ConsentContext::PostCreate),
            ...$overrides,
        ];
    }

    private function store(array $overrides = [])
    {
        return $this->actingAs($this->editor)->post(route('panel.posts.store'), $this->payload($overrides));
    }

    private function content(Post $post, string $locale = 'es'): string
    {
        // En bruto, tal como queda en disco (source() cambiaría media:clave por la URL)
        $post = $post->fresh();

        return Storage::disk('local')->get($post->user->path($post->code) . ($locale === 'es' ? 'content.md' : "content_{$locale}.md"));
    }

    // --- Crear ---

    public function test_crear_sin_md_empieza_de_cero_con_un_contenido_de_partida(): void
    {
        $this->store()->assertRedirect()->assertSessionHas('success');

        $post = Post::sole();

        $this->assertSame(PostType::Article, $post->type);
        $this->assertSame($this->editor->id, $post->user_id);
        $this->assertNotNull($post->terms_accepted_at);
        $this->assertSame("## Mi lectura\n\n", $this->content($post));
        $this->assertSame(['es' => true, 'en' => false], app(MarkdownService::class)->locales($post));
    }

    public function test_un_usuario_comun_no_puede_crear(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('panel.posts.store'), $this->payload())
            // role:editor no da 403: lleva al formulario de solicitud de permisos
            ->assertRedirect(route('forms.request'));

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_las_imagenes_se_asocian_en_el_orden_del_gestor_con_su_texto_alternativo(): void
    {
        $this->store([
            'content' => $this->md("## A\n\n![Uno](img/uno.png)\n\n![Dos](C:\\fotos\\Dos.jpg \"Título\")"),
            'images'  => [
                ['file' => UploadedFile::fake()->image('Dos.jpg'), 'ref' => 'Dos.jpg', 'alt' => ['es' => 'Segunda', 'en' => null]],
                ['file' => UploadedFile::fake()->image('uno.png'), 'ref' => 'uno.png', 'alt' => ['es' => null, 'en' => null]],
            ],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $gallery = Post::sole()->getMedia('gallery');

        $this->assertSame(['dos', 'uno'], $gallery->pluck('name')->all());
        $this->assertSame(['es' => 'Segunda'], $gallery[0]->getCustomProperty('alt'));
        $this->assertNull($gallery[1]->getCustomProperty('alt'));

        // Las rutas del ordenador pasan a media:clave (por nombre de archivo, ignorando carpeta y mayúsculas)
        // El .md sigue el orden del gestor (dos, uno): el texto no se mueve, las imágenes sí
        $this->assertSame("## A\n\n![Dos](media:dos \"Título\")\n\n![Uno](media:uno)", $this->content(Post::sole()));
    }

    public function test_al_reemplazar_antes_de_guardar_el_md_cita_el_archivo_nuevo(): void
    {
        // El autor sustituyó foto.png en el gestor por otra.png: el md subido aún dice foto.png
        $this->store([
            'content' => $this->md("![Foto](foto.png)"),
            'images'  => [['file' => UploadedFile::fake()->image('otra.png'), 'ref' => 'foto.png']],
        ]);

        $this->assertSame('![Foto](media:otra)', $this->content(Post::sole()));
    }

    public function test_las_imagenes_del_md_que_no_se_suben_se_quitan_y_se_avisa(): void
    {
        $this->store([
            'content' => $this->md("Antes ![Falta](falta.png) ![Externa](https://example.com/x.png) ![Clave](media:no-existe) después"),
        ])->assertSessionHas('warning', fn($text) => str_contains($text, '2 imágenes'));

        $this->assertSame('Antes  ![Externa](https://example.com/x.png)  después', $this->content(Post::sole()));
    }

    public function test_de_la_mediateca_se_copia_sin_tocar_la_original(): void
    {
        $other = Post::factory()->create(['user_id' => User::factory()->editor()]);
        $original = $other->addMedia(UploadedFile::fake()->image('portada.png'))
            ->usingName('portada')
            ->withCustomProperties(['credit' => ['artist' => 'Ana', 'social' => null]])
            ->toMediaCollection('gallery');

        $this->store(['content' => $this->md('![Portada](portada.png)'), 'images' => [['media_id' => $original->id, 'alt' => ['es' => 'Nueva', 'en' => null]]]])
            ->assertSessionHasNoErrors();

        $copy = Post::where('user_id', $this->editor->id)->sole()->getMedia('gallery')->sole();

        $this->assertNotSame($original->id, $copy->id);
        $this->assertSame($original->id, $copy->getCustomProperty('source_id'));
        $this->assertSame('Ana', $copy->getCustomProperty('credit.artist'));
        $this->assertSame(['es' => 'Nueva'], $copy->getCustomProperty('alt'));
        $this->assertNull($original->fresh()->getCustomProperty('alt'));
    }

    public function test_cada_imagen_necesita_un_origen(): void
    {
        $this->store(['images' => [['alt' => ['es' => 'Sin nada', 'en' => null]]]])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('posts', 0);
    }

    // --- Publicar: longitud mínima ---

    public function test_se_crea_sin_contenido_y_siempre_como_borrador(): void
    {
        // Aunque la fecha se envíe a mano
        $this->store(['publish_date' => now()->toDateString()])->assertSessionHasNoErrors();

        $this->assertNull(Post::sole()->publish_date);
        $this->assertFalse(Post::sole()->isPublished());
    }

    public function test_con_poco_contenido_no_se_publica_ni_se_programa(): void
    {
        $post = $this->ownPost();

        $this->update($post, ['publish_date' => now()->toDateString()])->assertSessionHasErrors('publish_date');
        $this->update($post, ['publish_date' => now()->subDay()->toDateString(), 'content' => $this->md('Poco texto')])
            ->assertSessionHasErrors('publish_date');
        $this->update($post, ['publish_date' => now()->addWeek()->toDateString()])->assertSessionHasErrors('publish_date');
        $this->update($post, ['publish_date' => now()->addWeek()->toDateString(), 'content' => $this->md($this->longText())])
            ->assertSessionHasNoErrors();
    }

    public function test_las_imagenes_no_cuentan_como_contenido(): void
    {
        $images = str_repeat('![una imagen con un texto alternativo largo](https://example.com/a.png) ', 30);

        $this->update($this->ownPost(), ['publish_date' => now()->toDateString(), 'content' => $this->md($images)])
            ->assertSessionHasErrors('publish_date');
    }

    public function test_creado_escribe_su_contenido_y_despues_lo_publica(): void
    {
        $this->store()->assertSessionHasNoErrors();
        $post = Post::sole();

        // Su autor lo abre en borrador y guarda desde el editor
        $this->get(route('works.posts.show', [$this->work, $post]))->assertOk();
        $this->putJson(route('works.posts.content.update', [$this->work, $post]), [
            'content' => $this->longText(),
            'locale'  => 'es',
            'version' => app(MarkdownService::class)->source($post, 'es')['version'],
        ])->assertOk();

        $this->update($post, ['publish_date' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->assertTrue($post->fresh()->isPublished());
    }

    // --- Editar ---

    private function ownPost(array $attributes = []): Post
    {
        return Post::factory()->forWork($this->work)->create([
            'user_id' => $this->editor->id,
            'publish_date' => null,
            ...$attributes,
        ]);
    }

    private function update(Post $post, array $data, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->editor)->put(route('panel.posts.update', $post), [
            'title'        => ['es' => 'Editado', 'en' => null],
            'description'  => ['es' => null, 'en' => null],
            'publish_date' => null,
            'work_id'      => $post->work_id,
            'author_id'    => null,
            ...$data,
        ]);
    }

    public function test_el_gestor_reordena_cambia_el_alt_reemplaza_y_borra(): void
    {
        $post = $this->ownPost();
        $add = fn($name) => $post->addMedia(UploadedFile::fake()->image("{$name}.png"))->usingName($name)->toMediaCollection('gallery');
        [$a, $b, $c] = [$add('a'), $add('b'), $add('c')];

        app(MarkdownService::class)->import($post->fresh(), 'es', "![A](media:a) ![B](media:b) ![C](media:c)");

        $this->update($post->fresh(), [
            'sync_gallery' => '1',
            'gallery_known' => [$a->id, $b->id, $c->id],
            'images' => [
                ['id' => $c->id, 'alt' => ['es' => 'Tercera', 'en' => 'Third']],
                // Reemplazo de b: toma el nombre del archivo nuevo
                ['id' => $b->id, 'file' => UploadedFile::fake()->image('nueva.png')],
                // a no llega: se borra
            ],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $gallery = $post->fresh()->getMedia('gallery');

        $this->assertSame(['c', 'nueva'], $gallery->pluck('name')->all());
        $this->assertSame($c->id, $gallery[0]->id);
        $this->assertNotSame($b->id, $gallery[1]->id);
        $this->assertSame(['es' => 'Tercera', 'en' => 'Third'], $gallery[0]->getCustomProperty('alt'));
        $this->assertNull($a->fresh());
        $this->assertNull($b->fresh());

        // La referencia de la borrada desaparece; la reemplazada cita el archivo nuevo
        // (el orden de las imágenes en el .md sigue al del gestor: c, nueva)
        $this->assertSame(' ![C](media:c) ![B](media:nueva)', $this->content($post));
    }

    /** Tres imágenes a, b, c en la galería y citadas en el .md en ese orden, con texto entre ellas */
    private function postWithThreeImages(string $markdown = "Inicio\n\n![A](media:a)\n\nMedio\n\n![B](media:b \"tb\")\n\nFin ![C](media:c)\n"): array
    {
        $post = $this->ownPost();
        $add = fn($name) => $post->addMedia(UploadedFile::fake()->image("{$name}.png"))->usingName($name)->toMediaCollection('gallery');
        $media = [$add('a'), $add('b'), $add('c')];

        app(MarkdownService::class)->import($post->fresh(), 'es', $markdown);

        return [$post, ...$media];
    }

    public function test_reordenar_en_el_gestor_reordena_las_imagenes_del_md_sin_tocar_el_texto(): void
    {
        [$post, $a, $b, $c] = $this->postWithThreeImages();

        $this->update($post->fresh(), [
            'sync_gallery'  => '1',
            'gallery_known' => [$a->id, $b->id, $c->id],
            'images'        => [['id' => $c->id], ['id' => $a->id], ['id' => $b->id]],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$c->id, $a->id, $b->id], $post->fresh()->getMedia('gallery')->pluck('id')->all());

        // El texto queda donde estaba; cada imagen (con su alt y título) cambia de hueco
        $this->assertSame(
            "Inicio\n\n![C](media:c)\n\nMedio\n\n![A](media:a)\n\nFin ![B](media:b \"tb\")\n",
            $this->content($post)
        );
    }

    public function test_reordenar_tambien_reordena_el_otro_idioma(): void
    {
        [$post, $a, $b, $c] = $this->postWithThreeImages();
        app(MarkdownService::class)->import($post->fresh(), 'en', "![A](media:a) ![B](media:b)");

        $this->update($post->fresh(), [
            'sync_gallery'  => '1',
            'gallery_known' => [$a->id, $b->id, $c->id],
            'images'        => [['id' => $b->id], ['id' => $a->id], ['id' => $c->id]],
        ])->assertSessionHasNoErrors();

        $this->assertSame('![B](media:b) ![A](media:a)', $this->content($post, 'en'));
    }

    public function test_el_orden_del_gestor_manda_aunque_el_md_llegue_en_la_misma_peticion(): void
    {
        [$post, $a, $b, $c] = $this->postWithThreeImages();

        $this->update($post->fresh(), [
            'sync_gallery'  => '1',
            'gallery_known' => [$a->id, $b->id, $c->id],
            'content'       => $this->md('![A](a.png) ![B](b.png) ![C](c.png)'),
            'images'        => [['id' => $b->id], ['id' => $c->id], ['id' => $a->id]],
        ])->assertSessionHasNoErrors();

        $this->assertSame('![B](media:b) ![C](media:c) ![A](media:a)', $this->content($post));
    }

    public function test_al_crear_las_imagenes_del_md_siguen_el_orden_del_gestor(): void
    {
        $this->store([
            'content' => $this->md('![Uno](uno.png) ![Dos](dos.png)'),
            'images'  => [
                ['file' => UploadedFile::fake()->image('dos.png'), 'ref' => 'dos.png'],
                ['file' => UploadedFile::fake()->image('uno.png'), 'ref' => 'uno.png'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame('![Dos](media:dos) ![Uno](media:uno)', $this->content(Post::sole()));
    }

    public function test_las_imagenes_nuevas_van_al_final_y_las_no_citadas_se_sueltan(): void
    {
        [$post, $a, $b, $c] = $this->postWithThreeImages('![A](media:a) ![C](media:c) ![A otra vez](media:a)');

        $this->update($post->fresh(), [
            'sync_gallery'  => '1',
            'gallery_known' => [$a->id, $b->id, $c->id],
            // b (no citada) en medio; la nueva al final
            'images'        => [['id' => $c->id], ['id' => $b->id], ['id' => $a->id],
                                ['file' => UploadedFile::fake()->image('d.png'), 'ref' => 'd.png']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['c', 'a'], $post->fresh()->getMedia('gallery')->pluck('name')->all());
        $this->assertEqualsCanonicalizing(['b', 'd'], Media::onCollection(MediaType::Library)->pluck('name')->all());
        // Solo cuenta el primer uso de cada imagen; la repetición queda donde estaba
        $this->assertSame('![C](media:c) ![A](media:a) ![A otra vez](media:a)', $this->content($post));
    }

    public function test_un_reemplazo_conserva_su_posicion_y_su_hueco_en_el_md(): void
    {
        [$post, $a, $b, $c] = $this->postWithThreeImages('![A](media:a) ![B](media:b) ![C](media:c)');

        $this->update($post->fresh(), [
            'sync_gallery'  => '1',
            'gallery_known' => [$a->id, $b->id, $c->id],
            'images'        => [['id' => $a->id], ['id' => $b->id, 'file' => UploadedFile::fake()->image('x.png')], ['id' => $c->id]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['a', 'x', 'c'], $post->fresh()->getMedia('gallery')->pluck('name')->all());
        $this->assertSame('![A](media:a) ![B](media:x) ![C](media:c)', $this->content($post));
    }

    public function test_sin_sync_gallery_el_md_no_se_reordena(): void
    {
        [$post, $a, $b, $c] = $this->postWithThreeImages('![C](media:c) ![A](media:a)');

        $this->update($post->fresh(), [])->assertSessionHasNoErrors();

        $this->assertSame('![C](media:c) ![A](media:a)', $this->content($post));
    }

    public function test_una_imagen_subida_desde_el_editor_mientras_tanto_no_se_borra(): void
    {
        $post = $this->ownPost();
        $known = $post->addMedia(UploadedFile::fake()->image('a.png'))->usingName('a')->toMediaCollection('gallery');
        // Subida desde el editor (otra pestaña) después de abrir el formulario
        $later = $post->addMedia(UploadedFile::fake()->image('b.png'))->usingName('b')->toMediaCollection('gallery');
        app(MarkdownService::class)->import($post->fresh(), 'es', '![B](media:b)');

        $this->update($post->fresh(), [
            'sync_gallery'  => '1',
            'gallery_known' => [$known->id],
            'images'        => [],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$later->id], $post->fresh()->getMedia('gallery')->modelKeys());
    }

    public function test_sin_sync_gallery_la_galeria_no_se_toca(): void
    {
        $post = $this->ownPost();
        $post->addMedia(UploadedFile::fake()->image('a.png'))->toMediaCollection('gallery');
        app(MarkdownService::class)->import($post->fresh(), 'es', '![A](media:a)');

        $this->update($post, [])->assertSessionHasNoErrors();

        $this->assertCount(1, $post->fresh()->getMedia('gallery'));
        $this->assertSame('Editado', $post->fresh()->getTranslation('title', 'es'));
    }

    public function test_no_se_puede_usar_una_imagen_de_otro_post_como_propia(): void
    {
        $post = $this->ownPost();
        $foreign = Post::factory()->create(['user_id' => User::factory()->editor()])->addMedia(UploadedFile::fake()->image('x.png'))->toMediaCollection('gallery');

        $this->update($post, ['sync_gallery' => '1', 'images' => [['id' => $foreign->id]]])
            ->assertSessionHasErrors('images.0.id');

        $this->assertNotNull($foreign->fresh());
    }

    public function test_el_md_nuevo_solo_sustituye_su_idioma(): void
    {
        $post = $this->ownPost();
        $markdown = app(MarkdownService::class);
        $markdown->import($post, 'es', 'Castellano');
        $markdown->import($post, 'en', 'English');

        $this->update($post, ['content' => $this->md('Nuevo inglés'), 'content_locale' => 'en'])->assertSessionHasNoErrors();

        $this->assertSame('Castellano', $this->content($post, 'es'));
        $this->assertSame('Nuevo inglés', $this->content($post, 'en'));
    }

    public function test_editar_no_puede_publicar_un_contenido_pobre(): void
    {
        $post = $this->ownPost();
        app(MarkdownService::class)->import($post, 'es', 'Poco');

        $this->update($post, ['publish_date' => now()->toDateString()])->assertSessionHasErrors('publish_date');

        // Con un .md largo en el mismo envío, sí
        $this->update($post, ['publish_date' => now()->toDateString(), 'content' => $this->md($this->longText())])
            ->assertSessionHasNoErrors();

        $this->assertTrue($post->fresh()->isPublished());
    }

    public function test_la_fecha_no_puede_ser_anterior_a_2025(): void
    {
        $post = $this->ownPost();
        $content = fn() => $this->md($this->longText());

        $this->update($post, ['publish_date' => '2024-12-31', 'content' => $content()])->assertSessionHasErrors('publish_date');
        $this->update($post, ['publish_date' => Post::MIN_PUBLISH_DATE, 'content' => $content()])->assertSessionHasNoErrors();
        $this->assertStringStartsWith(Post::MIN_PUBLISH_DATE, $post->fresh()->publish_date);
    }

    public function test_un_post_con_una_fecha_anterior_a_2025_se_puede_seguir_editando(): void
    {
        $post = $this->ownPost(['publish_date' => '2024-06-01']);
        $content = fn() => $this->md($this->longText());

        $this->update($post, ['publish_date' => '2024-06-01', 'content' => $content()])->assertSessionHasNoErrors();
        $this->update($post, ['publish_date' => '2024-05-31', 'content' => $content()])->assertSessionHasErrors('publish_date');
    }

    public function test_solo_su_autor_o_un_admin_editan(): void
    {
        $post = $this->ownPost();

        $this->update($post, [], User::factory()->editor()->create())->assertForbidden();
        $this->update($post, [], User::factory()->admin()->create())->assertSessionHasNoErrors();
    }

    public function test_el_formulario_de_editar_recibe_la_galeria_en_orden(): void
    {
        $post = $this->ownPost();
        $first = $post->addMedia(UploadedFile::fake()->image('a.png'))->usingName('a')
            ->withCustomProperties(['alt' => ['es' => 'Texto']])->toMediaCollection('gallery');
        $second = $post->addMedia(UploadedFile::fake()->image('b.png'))->usingName('b')->toMediaCollection('gallery');
        \App\Models\Media::setNewOrder([$second->id, $first->id]);

        $this->actingAs($this->editor)->get(route('panel.posts.edit', $post))
            ->assertInertia(fn($page) => $page
                ->where('post.gallery.0.id', $second->id)
                ->where('post.gallery.1.alt.es', 'Texto')
                // Sin publicar, su autor puede abrirlo para escribir el contenido
                ->where('post.show_url', route('works.posts.show', [$this->work, $post->id]))
                ->where('minPublishLength', Post::MIN_PUBLISH_LENGTH));
    }

    // --- Vista del post sin publicar ---

    public function test_un_post_sin_publicar_solo_lo_ve_su_autor(): void
    {
        $post = $this->ownPost();
        $url = route('works.posts.show', [$this->work, $post->id]);

        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->editor()->create())->get($url)->assertNotFound();
        $this->actingAs($this->editor)->get($url)->assertOk();
    }

    // --- Editor: imágenes del ordenador escritas a mano ---

    public function test_el_editor_resuelve_las_rutas_del_ordenador_que_estan_en_la_galeria(): void
    {
        $post = $this->ownPost(['publish_date' => now()->toDateString()]);
        $post->addMedia(UploadedFile::fake()->image('Mi Foto.png'))->usingName('mi-foto')->toMediaCollection('gallery');

        $markdown = app(MarkdownService::class);
        $version = $markdown->source($post->fresh())['version'];

        $this->actingAs($this->editor)
            ->putJson(route('works.posts.content.update', [$this->work, $post->id]), [
                'content' => "![a](<C:\\Users\\yo\\Mi Foto.png>) ![b](otra.png) ![c](media:sin-imagen)",
                'locale'  => 'es',
                'version' => $version,
            ])->assertOk();

        // La que está pasa a media:clave; la que no, fuera; las media: que faltan se conservan en el editor
        $this->assertSame('![a](media:mi-foto)  ![c](media:sin-imagen)', $this->content($post));
        $this->assertTrue(Str::contains($markdown->build($post->fresh())['content'], '/storage/'));
    }
}
