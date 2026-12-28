<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use App\Enums\EntityStatus;
use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** CRUD de obras, autores, etiquetas e imágenes desde el taller (routes/private/entities.php). */
class EntityCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private Author $author;
    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->editor = User::factory()->editor()->create();
        $this->author = Author::factory()->verified()->create();
        $this->tag = Tag::factory()->create();

        EntityRevision::query()->delete();
        $this->actingAs($this->editor);
    }

    private function image(string $name = 'a.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 60);
    }

    private function work(array $overrides = []): array
    {
        return [
            'title'    => ['es' => 'Ataque a los titanes', 'en' => 'Attack on Titan'],
            'category' => 'animemanga',
            'medium'   => 'manga',
            'authors'  => [$this->author->id],
            'tags'     => [$this->tag->id],
            ...$overrides,
        ];
    }

    private function author(array $overrides = []): array
    {
        return ['name' => 'Hajime', 'last_name' => 'Isayama', 'description' => ['es' => str_repeat('Autor de manga. ', 5)], ...$overrides];
    }

    // --- Obras ---

    public function test_crear_una_obra(): void
    {
        $this->post(route('panel.works.store'), $this->work([
            'abbreviation' => 'AOT', 'cover' => $this->image(), 'status' => 'verified', 'home_at' => now()->toDateString(),
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');

        $work = Work::sole();

        $this->assertSame('AOT', $work->abbreviation);
        $this->assertSame(['es' => 'Ataque a los titanes', 'en' => 'Attack on Titan'], $work->getTranslations('title'));
        $this->assertNull($work->publish_date);
        $this->assertSame([$this->author->id], $work->authors->modelKeys());
        $this->assertSame([$this->tag->id], $work->tags->modelKeys());
        $this->assertNotNull($work->cover_url);
        // No se aceptan desde el formulario
        $this->assertSame(EntityStatus::Pending, $work->status);
        $this->assertNull($work->home_at);
        $this->assertSame($this->editor->id, $work->created_by);
        $this->assertSame(1, EntityRevision::count());

        // Sin sinopsis, abreviatura ni fecha, las páginas siguen abriendo
        $this->get(route('panel.works.edit', $work))->assertOk();
        $this->get(route('works.show', $work))->assertOk();
        $this->get(route('works.index'))->assertOk();
    }

    public function test_validacion_de_una_obra(): void
    {
        Author::factory()->create()->delete();

        $this->post(route('panel.works.store'), $this->work([
            'title' => ['es' => null], 'medium' => 'x', 'sinopsi' => ['es' => 'corta'], 'tags' => [],
            'authors' => [Author::onlyTrashed()->value('id')], 'cover' => UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml'),
        ]))->assertSessionHasErrors(['title.es', 'medium', 'sinopsi.es', 'tags', 'authors.0', 'cover']);

        $this->assertSame(0, Work::count());
    }

    public function test_novela_visual_se_crea_se_edita_y_se_filtra(): void
    {
        $this->post(route('panel.works.store'), $this->work(['medium' => 'novela_visual']))->assertSessionHasNoErrors();

        $work = Work::sole();
        $this->assertSame('novela_visual', $work->medium->value);
        $this->get(route('panel.works.edit', $work))->assertOk();

        foreach (['novela_visual' => 1, 'manga' => 0] as $medium => $total) {
            $this->get(route('works.index', ['medium' => $medium]))
                ->assertInertia(fn ($page) => $page->where('paginated.total', $total));
        }
    }

    public function test_novela_web_se_crea_con_sus_detalles_y_se_filtra(): void
    {
        $this->post(route('panel.works.store'), $this->work([
            'medium' => 'novela_web', 'details' => ['chapters' => 320, 'state' => 'ongoing', 'volumes' => 9],
        ]))->assertSessionHasNoErrors();

        $work = Work::sole();
        $this->assertSame('novela_web', $work->medium->value);
        $this->assertSame('animemanga', $work->medium->category()->value);
        // Solo los detalles de su medio: los volúmenes no se guardan
        $this->assertEquals(['chapters' => 320, 'state' => 'ongoing'], $work->details);

        foreach (['novela_web' => 1, 'novela_ligera' => 0] as $medium => $total) {
            $this->get(route('works.index', ['medium' => $medium]))
                ->assertInertia(fn ($page) => $page->where('paginated.total', $total));
        }
    }

    public function test_avisa_de_un_posible_duplicado_hasta_confirmarlo(): void
    {
        $this->post(route('panel.works.store'), $this->work());
        Work::sole()->delete();

        $this->post(route('panel.works.store'), $this->work(['title' => ['en' => 'Attack on Titan']]))->assertSessionHasErrors('confirm_duplicate');
        $this->assertSame(1, Work::withTrashed()->count());

        $this->post(route('panel.works.store'), $this->work(['confirm_duplicate' => '1']))->assertSessionHasNoErrors();
        $this->assertSame(2, Work::withTrashed()->count());
    }

    public function test_el_mismo_titulo_en_otro_medio_es_otra_obra(): void
    {
        $this->post(route('panel.works.store'), $this->work(['medium' => 'manga']))->assertSessionHasNoErrors();

        // Otro medio: sin aviso. Cada una con su página
        $this->post(route('panel.works.store'), $this->work(['medium' => 'anime']))->assertSessionHasNoErrors();
        $this->assertSame(['ataque-a-los-titanes', 'ataque-a-los-titanes-anime'], Work::orderBy('id')->pluck('slug')->all());

        foreach (Work::all() as $work) {
            $this->get(route('works.show', $work))->assertOk()->assertInertia(fn ($page) => $page->where('work.id', $work->id)->etc());
        }

        // El mismo medio: avisa, también si la otra está en la papelera, y deja confirmar
        Work::firstWhere('medium', 'anime')->delete();
        $this->post(route('panel.works.store'), $this->work(['medium' => 'anime']))->assertSessionHasErrors('confirm_duplicate');
        $this->post(route('panel.works.store'), $this->work(['medium' => 'anime', 'confirm_duplicate' => '1']))->assertSessionHasNoErrors();
        $this->assertSame('ataque-a-los-titanes-anime-2', Work::latest('id')->value('slug'));
    }

    public function test_detalles_segun_el_medio_y_enlaces(): void
    {
        $expected = [
            'anime'         => ['seasons' => 4, 'episodes' => 87, 'studio' => 'MAPPA', 'state' => 'completed'],
            'manga'         => ['volumes' => 34, 'chapters' => 139, 'state' => 'completed'],
            'novela_ligera' => ['volumes' => 34, 'state' => 'completed'],
            'novela_visual' => ['duration' => 120, 'developer' => '07th Expansion', 'state' => 'completed'],
            'pelicula'      => ['duration' => 120, 'studio' => 'MAPPA'],
            'libro'         => ['pages' => 412],
            'novela'        => ['pages' => 412],
            'poema'         => ['pages' => 412],
        ];
        $all = ['seasons' => '4', 'episodes' => '87', 'studio' => ' MAPPA ', 'volumes' => '34', 'chapters' => '139', 'developer' => '07th Expansion', 'duration' => '120', 'pages' => '412', 'state' => 'completed', 'otro' => 'x'];
        $link = ['label' => 'Wikipedia', 'url' => 'https://es.wikipedia.org/wiki/Shingeki_no_Kyojin'];

        // Cada medio guarda solo los suyos, también al cambiar de medio
        $this->post(route('panel.works.store'), $this->work(['details' => $all, 'links' => [$link]]))->assertSessionHasNoErrors();
        $work = Work::sole();

        foreach ($expected as $medium => $details) {
            $category = \App\Enums\WorkMedium::from($medium)->category()->value;
            $this->put(route('panel.works.update', $work), $this->work(['category' => $category, 'medium' => $medium, 'details' => $all, 'links' => [$link]]))->assertSessionHasNoErrors();
            $this->assertSame($details, $work->fresh()->details, $medium);
        }

        $this->assertEquals([$link], json_decode(json_encode($work->fresh()->links), true));

        // Se ven en la ficha y en el ticket, con palabras
        $this->put(route('panel.works.update', $work), $this->work(['medium' => 'anime', 'details' => $all, 'links' => [$link]]));
        $this->get(route('works.show', $work))->assertInertia(fn ($page) => $page->where('work.details.seasons', 4)->where('work.links.0.url', $link['url'])->etc());
        $this->get(route('panel.works.edit', $work))->assertOk();

        $this->actingAs(User::factory()->admin()->create());
        $ticket = EntityRevision::latest('id')->first();
        $shown = json_encode($this->get(route('panel.backoffice.tickets.show', $ticket))->assertOk()->inertiaProps(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach (['Temporadas: 4 · Episodios: 87 · Estudio: MAPPA · Estado: Terminada', "Wikipedia ({$link['url']})"] as $text) {
            $this->assertStringContainsString($text, $shown);
        }

        // Vaciarlos los quita
        $this->put(route('panel.works.update', $work), $this->work())->assertSessionHasNoErrors();
        $this->assertSame([[], []], [$work->fresh()->details, $work->fresh()->links]);
    }

    public function test_detalles_y_enlaces_no_validos(): void
    {
        $bad = fn (array $data) => $this->post(route('panel.works.store'), $this->work($data));

        $bad(['medium' => 'anime', 'details' => ['seasons' => '0', 'episodes' => 'muchos', 'state' => 'otro', 'studio' => str_repeat('a', 101)]])
            ->assertSessionHasErrors(['details.seasons', 'details.episodes', 'details.state', 'details.studio']);

        foreach (['http://example.com', 'javascript:alert(1)', 'wikipedia.org', 'https://'] as $url) {
            $bad(['links' => [['label' => 'x', 'url' => $url]]])->assertSessionHasErrors('links.0.url');
        }

        $bad(['links' => [['label' => '', 'url' => 'https://a.es']]])->assertSessionHasErrors('links.0.label');
        $bad(['links' => array_fill(0, 2, ['label' => 'x', 'url' => 'https://a.es'])])->assertSessionHasErrors('links.0.url');
        $bad(['links' => array_map(fn (int $i) => ['label' => 'x', 'url' => "https://a.es/{$i}"], range(1, 6))])->assertSessionHasErrors('links');
        $this->assertSame(0, Work::count());

        // Aunque llegue por otro camino, un enlace que no es https no se guarda
        $work = Work::factory()->create(['links' => [['label' => 'x', 'url' => 'javascript:alert(1)'], ['label' => 'ok', 'url' => 'https://a.es']]]);
        $this->assertSame(['https://a.es'], array_column($work->fresh()->links, 'url'));
    }

    public function test_editar_una_obra_vacia_un_idioma_y_cambia_la_portada(): void
    {
        $this->post(route('panel.works.store'), $this->work(['cover' => $this->image()]));
        $work = Work::sole();
        $work->markAsVerified();
        EntityRevision::query()->delete();

        $this->put(route('panel.works.update', $work), $this->work([
            'title' => ['es' => 'Ataque a los titanes', 'en' => null], 'cover' => $this->image('nueva.jpg'),
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');

        $work->refresh();
        $this->assertSame(['es' => 'Ataque a los titanes'], $work->getTranslations('title'));
        $this->assertSame('nueva', $work->getFirstMedia('cover')->name);
        $this->assertSame(1, Media::count());
        $this->assertEqualsCanonicalizing(['title.en', 'cover'], EntityRevision::sole()->changedFields());
    }

    public function test_editar_conserva_los_autores_de_la_papelera(): void
    {
        $this->post(route('panel.works.store'), $this->work());
        $work = Work::sole();
        $other = Author::factory()->create();
        $work->authors()->attach($other);
        $other->delete();

        $this->put(route('panel.works.update', $work), $this->work(['abbreviation' => 'AOT']))->assertSessionHasNoErrors()->assertRedirect(route('works.index'));

        $other->restore();
        $this->assertCount(2, $work->authors()->get());
    }

    public function test_borrar_una_obra_solo_si_no_tiene_posts(): void
    {
        $work = Work::factory()->create();
        $post = Post::factory()->forWork($work)->create();

        $this->delete(route('panel.works.destroy', $work))->assertSessionHas('error');
        $this->assertNotSoftDeleted($work);

        $post->delete();
        $this->delete(route('panel.works.destroy', $work))->assertRedirect(route('works.index'));
        $this->assertSoftDeleted($work);
        $this->assertTrue(EntityRevision::where('action', RevisionAction::Delete)->sole()->isPending());
    }

    // --- Autores ---

    public function test_ciclo_de_vida_de_un_autor(): void
    {
        $work = Work::factory()->create();
        EntityRevision::query()->delete();

        $this->post(route('panel.authors.store'), $this->author(['works' => [$work->id], 'profile' => $this->image()]))
            ->assertSessionHasNoErrors();

        $author = Author::where('last_name', 'Isayama')->sole();
        $this->assertSame([$work->id], $author->works->modelKeys());
        $this->assertNotNull($author->profile_url);
        $this->assertSame(1, EntityRevision::count());

        $this->get(route('panel.authors.edit', $author))->assertOk();

        // Sin obras, el formulario no envía la lista
        $this->put(route('panel.authors.update', $author), $this->author(['birth_year' => 1986]))->assertSessionHasNoErrors()->assertRedirect(route('authors.index'));
        $this->assertSame(1986, $author->fresh()->birth_year);
        $this->assertCount(0, $author->works()->get());

        $this->delete(route('panel.authors.destroy', $author))->assertRedirect(route('authors.index'));
        $this->assertSoftDeleted($author);
    }

    public function test_la_descripcion_de_un_autor_es_opcional(): void
    {
        $this->post(route('panel.authors.store'), $this->author(['description' => ['es' => 'corta']]))->assertSessionHasErrors('description.es');

        // El formulario no envía el campo si los dos idiomas están vacíos
        $data = $this->author();
        unset($data['description']);
        $this->post(route('panel.authors.store'), $data)->assertSessionHasNoErrors();

        $author = Author::where('last_name', 'Isayama')->sole();
        $this->assertSame([], $author->getTranslations('description'));
        $this->get(route('panel.authors.edit', $author))->assertOk();
        $this->get(route('authors.index'))->assertOk();

        // Se añade y se vuelve a quitar
        $this->put(route('panel.authors.update', $author), $this->author())->assertSessionHasNoErrors();
        $this->assertNotEmpty($author->fresh()->getTranslations('description'));
        $this->put(route('panel.authors.update', $author), $data)->assertSessionHasNoErrors();
        $this->assertSame([], $author->fresh()->getTranslations('description'));
    }

    public function test_un_autor_necesita_una_identidad_y_avisa_de_duplicados(): void
    {
        $this->post(route('panel.authors.store'), $this->author(['name' => null, 'last_name' => null]))->assertSessionHasErrors('name');

        $this->post(route('panel.authors.store'), $this->author())->assertSessionHasNoErrors();
        $this->post(route('panel.authors.store'), $this->author())->assertSessionHasErrors('confirm_duplicate');
    }

    public function test_un_autor_con_articulo_no_se_borra(): void
    {
        Post::factory()->forAuthor($this->author)->create();

        $this->delete(route('panel.authors.destroy', $this->author))->assertSessionHas('error');
        $this->assertNotSoftDeleted($this->author);
    }

    // --- Etiquetas ---

    public function test_las_etiquetas_pasan_por_revision(): void
    {
        $this->post(route('panel.tags.store'), ['name' => ['es' => 'Terror', 'en' => 'Horror']])->assertSessionHas('success');
        $tag = Tag::latest('id')->first();
        $this->assertFalse($tag->isVerified());

        $this->put(route('panel.tags.update', $tag), ['name' => ['es' => 'Miedo', 'en' => 'Horror']])->assertSessionHas('success');
        $this->assertSame('Miedo', $tag->fresh()->name);
        $this->assertSame(1, EntityRevision::count());

        $this->delete(route('panel.tags.destroy', $tag));
        $this->assertSoftDeleted($tag);
    }

    public function test_las_etiquetas_no_se_repiten_y_se_guardan_con_un_formato_unico(): void
    {
        $this->post(route('panel.tags.store'), ['name' => ['es' => '  recuentos   de la vida ', 'en' => 'slice of Life']])->assertSessionHas('success');
        $tag = Tag::latest('id')->first();
        $this->assertSame(['es' => 'Recuentos de la vida', 'en' => 'Slice of Life'], $tag->getTranslations('name'));

        // Mayúsculas, guiones y el otro idioma
        $this->post(route('panel.tags.store'), ['name' => ['es' => 'SLICE-OF-LIFE', 'en' => 'Other']])->assertSessionHasErrors('name.es');

        // Editar: ella misma no cuenta como repetida, las demás sí
        $this->put(route('panel.tags.update', $tag), ['name' => ['es' => 'RECUENTOS de la vida', 'en' => 'Slice of life']])->assertSessionHasNoErrors();
        $other = Tag::factory()->create(['name' => ['es' => 'Miedo', 'en' => 'Horror']]);
        $this->put(route('panel.tags.update', $other), ['name' => ['es' => 'Miedo', 'en' => 'slice of life']])->assertSessionHasErrors('name.en');

        // Las importaciones la reutilizan; en la papelera también cuenta, y la importación la restaura
        $this->assertTrue(Tag::findOrCreateNormalized('Slice-of-Life', 'en')->is($tag));
        $tag->fresh()->delete();
        $this->post(route('panel.tags.store'), ['name' => ['es' => 'Slice of life', 'en' => 'Other']])->assertSessionHasErrors('name.es');
        $this->assertTrue(Tag::findOrCreateNormalized('slice of life', 'en')->is($tag));
        $this->assertNotSoftDeleted($tag);
    }

    // --- Imágenes ---

    /** Sube una imagen a la mediateca, sin usar */
    private function loose(string $file = 'uno.jpg'): Media
    {
        $this->post(route('panel.media.store'), ['image' => $this->image($file), 'credit' => ['artist' => 'Mizume'], 'alt' => ['es' => 'Texto']])
            ->assertSessionHasNoErrors();

        return Media::latest('id')->first();
    }

    public function test_una_imagen_se_sube_a_la_mediateca_sin_asociarla_a_nada(): void
    {
        $media = $this->loose();

        $this->assertSame('library', $media->collection_name);
        $this->assertSame('Mizume', $media->credit['artist']);
        $this->assertSame(0, EntityRevision::count());
        $this->get(route('panel.workshop.media', ['type' => 'library']))->assertOk()
            ->assertInertia(fn(Assert $page) => $page->has('paginated.data', 1)->missing('paginated.data.0.model'));

        // Quien la subió la edita y la sustituye; otro editor no
        $this->put(route('panel.media.update', $media), ['name' => 'Otra', 'image' => $this->image('dos.jpg')])->assertSessionHasNoErrors();
        $media = Media::sole();
        $this->assertSame(['Otra', 'library'], [$media->name, $media->collection_name]);

        $this->actingAs(User::factory()->editor()->create());
        $this->delete(route('panel.media.destroy', $media))->assertForbidden();
    }

    public function test_se_asocia_al_primer_post_que_la_usa_y_a_los_demas_se_copia(): void
    {
        $media = $this->loose();
        // Otro editor también puede usarla
        $first = Post::factory()->ownedBy(User::factory()->editor()->create())->forWork(Work::factory()->create())->create();
        $second = Post::factory()->forWork(Work::factory()->create())->create();

        app(PostGalleryService::class)->sync($first, [['media_id' => $media->id, 'alt' => ['es' => 'Nuevo'], 'crop' => ['x' => 0, 'y' => 0, 'width' => 50, 'height' => 50]]]);

        // La misma imagen, no una copia
        $this->assertSame(1, Media::count());
        $media->refresh();
        $this->assertSame(['gallery', 'uno', $first->id], [$media->collection_name, $media->name, (int) $media->model_id]);
        $this->assertSame('Nuevo', $media->getCustomProperty('alt.es'));
        $this->assertSame('Mizume', $media->credit['artist']);
        $this->assertTrue($media->hasGeneratedConversion('crop'));

        app(PostGalleryService::class)->sync($second, [['media_id' => $media->id]]);
        $this->assertSame(2, Media::count());
        $this->assertSame($first->id, (int) $media->refresh()->model_id);
    }

    public function test_al_insertarla_en_el_editor_tambien_se_asocia(): void
    {
        $media = $this->loose();
        $post = Post::factory()->ownedBy($this->editor)->forWork(Work::factory()->create())->create();
        $markdown = app(MarkdownService::class);

        $markdown->save($post, 'es', "![Gato]({$media->getUrl()})", $markdown->source($post, 'es')['version']);

        $this->assertSame(1, Media::count());
        $this->assertSame(['gallery', $post->id], [$media->refresh()->collection_name, (int) $media->model_id]);
        $this->assertStringContainsString('(media:uno)', Storage::disk('local')->get($post->user->path($post->code) . 'content.md'));
    }

    public function test_se_borra_si_nadie_la_usa(): void
    {
        $old = $this->loose();
        $this->travel(Media::UNUSED_DAYS)->days();
        $new = $this->loose('dos.jpg');
        $work = Work::factory()->create();
        $cover = $work->addMedia($this->image())->toMediaCollection('cover');
        Media::whereKey($cover->id)->update(['updated_at' => now()->subYear()]);

        $this->assertSame([$old->id], Media::unused()->pluck('id')->all());

        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->firstWhere('description', 'media-unused');
        $event->run($this->app);

        $this->assertEqualsCanonicalizing([$new->id, $cover->id], Media::pluck('id')->all());
    }

    public function test_editar_los_datos_de_una_portada_es_un_ticket_de_la_imagen(): void
    {
        $work = Work::factory()->verified()->create();
        $media = $work->addMedia($this->image())->withCustomProperties(Media::creditProperties('A'))->toMediaCollection('cover');
        EntityRevision::query()->delete();

        $this->put(route('panel.media.update', $media), ['name' => 'Portada', 'alt' => ['es' => 'Texto']])->assertSessionHasNoErrors();

        $media->refresh();
        $this->assertSame('Portada', $media->name);
        $this->assertNull($media->credit);
        $this->assertFalse($media->moderated);
        $this->assertTrue($work->fresh()->isVerified());
        $this->assertSame('media', EntityRevision::sole()->revisable_type);

        $this->delete(route('panel.media.destroy', $media))->assertSessionHas('success');
        $this->assertSame(RevisionAction::Delete, EntityRevision::sole()->action);
    }

    public function test_la_galeria_la_edita_su_autor_sin_tickets_y_el_archivo_nuevo_da_el_nombre(): void
    {
        $post = Post::factory()->ownedBy($this->editor)->create();
        $media = $post->addMedia($this->image())->usingName('clave')->toMediaCollection('gallery');
        app(MarkdownService::class)->import($post->fresh(), 'es', '![x](media:clave)');
        EntityRevision::query()->delete();

        $this->put(route('panel.media.update', $media), ['name' => 'otra', 'image' => $this->image('b.png')])->assertSessionHasNoErrors();

        $new = Media::sole();
        $this->assertSame('b', $new->name);
        $this->assertSame('![x](media:b)', app(MarkdownService::class)->raw($post->fresh())['es']);
        $this->assertSame('b.png', $new->file_name);
        $this->assertSame($media->order_column, $new->order_column);
        $this->assertSame(0, EntityRevision::count());

        $this->actingAs(User::factory()->editor()->create());
        $this->put(route('panel.media.update', $new), ['name' => 'x'])->assertForbidden();
        $this->get(route('panel.media.edit', $new))->assertForbidden();
        $this->get(route('panel.workshop.media'))->assertOk()
            ->assertInertia(fn($page) => $page->where('paginated.data.0.can_update', false)->missing('paginated.data.0.model'));
    }

    // --- Acceso ---

    public function test_un_usuario_comun_no_puede_tocar_las_fichas(): void
    {
        $work = Work::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post(route('panel.works.store'), $this->work())->assertRedirect(route('forms.request'));
        $this->delete(route('panel.works.destroy', $work))->assertRedirect(route('forms.request'));
        $this->assertNotSoftDeleted($work);
    }

    public function test_limite_de_cambios_por_hora_salvo_para_el_admin(): void
    {
        // Los envíos con errores no cuentan
        $this->post(route('panel.tags.store'), [])->assertSessionHasErrors();
        $this->flushSession();

        foreach (range(1, 20) as $i) {
            $this->post(route('panel.tags.store'), ['name' => ['es' => "Tag {$i}", 'en' => "Tag {$i}"]])->assertRedirect();
        }
        $this->post(route('panel.tags.store'), ['name' => ['es' => 'Otra', 'en' => 'Otra']])->assertTooManyRequests();

        $this->actingAs(User::factory()->admin()->create());
        foreach (range(1, 22) as $i) {
            $this->post(route('panel.tags.store'), ['name' => ['es' => "A {$i}", 'en' => "A {$i}"]])->assertRedirect();
        }
    }
}
