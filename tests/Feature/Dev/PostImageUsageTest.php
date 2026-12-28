<?php

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Una imagen es de un post solo si aparece en su contenido (PostGalleryService::releaseUnused) */
class PostImageUsageTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private Post $post;
    private MarkdownService $markdown;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->editor = User::factory()->editor()->create();
        $this->post = $this->postOf(Work::factory()->create());
        $this->markdown = app(MarkdownService::class);
        $this->actingAs($this->editor);
    }

    private function postOf(Work $work): Post
    {
        return Post::factory()->create(['user_id' => $this->editor->id, 'work_id' => $work->id, 'publish_date' => now()->subDay()]);
    }

    private function attach(string $name, ?Post $post = null): Media
    {
        return ($post ?? $this->post)->addMedia(UploadedFile::fake()->image("{$name}.png"))->usingName($name)->toMediaCollection('gallery');
    }

    /** Guarda como el editor: escribe y suelta lo que no se usa */
    private function save(string $content, string $locale = 'es', ?Post $post = null): void
    {
        $post = ($post ?? $this->post)->fresh();
        $this->markdown->save($post, $locale, $content, $this->markdown->source($post, $locale)['version']);
        app(PostGalleryService::class)->releaseUnused($post);
    }

    private function gallery(): array
    {
        return $this->post->fresh()->getMedia('gallery')->pluck('name')->all();
    }

    public function test_el_editor_suelta_en_la_mediateca_lo_que_no_sale_en_el_contenido(): void
    {
        $this->attach('usada');
        $unused = $this->attach('suelta');

        $this->putJson(route('works.posts.content.update', [$this->post->work, $this->post]), [
            'content' => '![x](media:usada)', 'locale' => 'es', 'version' => $this->markdown->source($this->post->fresh(), 'es')['version'],
        ])->assertOk();

        $this->assertSame(['usada'], $this->gallery());
        $unused->refresh();
        $this->assertSame(MediaType::Library->value, $unused->collection_name);
        $this->assertSame($this->editor->id, (int) $unused->model_id);
        Storage::disk($unused->disk)->assertExists($unused->getPathRelativeToRoot());
    }

    public function test_basta_con_que_salga_en_un_idioma(): void
    {
        $this->attach('es');
        $this->attach('en');
        $this->markdown->import($this->post->fresh(), 'en', '![x](media:en)');

        $this->save('![x](media:es)');

        $this->assertEqualsCanonicalizing(['es', 'en'], $this->gallery());
    }

    public function test_deshacer_en_el_editor_la_vuelve_a_asociar(): void
    {
        $media = $this->attach('foto');
        $this->save('![x](media:foto)');
        $url = $media->getUrl();

        $this->save('Sin imagen');
        $this->assertSame([], $this->gallery());

        $this->save("![x]({$url})");
        $this->assertSame([$media->id], $this->post->fresh()->getMedia('gallery')->modelKeys());
        $this->assertNull($media->fresh()->getCustomProperty(Media::RELEASED));
    }

    public function test_una_version_anterior_recupera_su_imagen(): void
    {
        $media = $this->attach('foto');
        $this->save('![x](media:foto)');
        $this->save('Sin imagen');

        $old = $this->getJson(route('posts.versions', ['post' => $this->post, 'locale' => 'es']))->assertOk()->json('versions.0.content');
        $this->assertStringContainsString($media->getUrl(), $old);

        $this->save($old);
        $this->assertSame([$media->id], $this->post->fresh()->getMedia('gallery')->modelKeys());
    }

    public function test_reemplazar_cambia_el_nombre_tambien_en_el_otro_idioma_y_en_el_historial(): void
    {
        $media = $this->attach('vieja');
        $this->markdown->import($this->post->fresh(), 'en', '![x](media:vieja)');
        $this->save('![x](media:vieja "T"){width=50%}');
        $this->save('Otra vez ![x](media:vieja)');

        $this->put(route('panel.media.update', $media), ['name' => 'vieja', 'image' => UploadedFile::fake()->image('Nueva Foto.png')])
            ->assertSessionHasNoErrors();

        $this->assertSame(['nueva-foto'], $this->gallery());
        $this->assertSame(['es' => 'Otra vez ![x](media:nueva-foto)', 'en' => '![x](media:nueva-foto)'], $this->markdown->raw($this->post->fresh()));
        $files = Storage::disk('local')->allFiles("history/{$this->post->id}-{$this->post->code}/es");
        $this->assertSame('![x](media:nueva-foto "T"){width=50%}', Storage::disk('local')->get(end($files)));
    }

    public function test_reemplazar_por_un_archivo_con_el_mismo_nombre_conserva_la_clave(): void
    {
        $media = $this->attach('foto');
        $this->save('![x](media:foto)');

        $this->put(route('panel.media.update', $media), ['name' => 'foto', 'image' => UploadedFile::fake()->image('foto.png')]);

        $this->assertSame(['foto'], $this->gallery());
        $this->assertNull($media->fresh());
    }

    public function test_la_imagen_de_otro_editor_vuelve_a_ser_suya(): void
    {
        $owner = User::factory()->editor()->create();
        $media = $owner->addMedia(UploadedFile::fake()->image('ajena.png'))->usingName('Mi dibujo')->toMediaCollection(MediaType::Library->value);

        $this->save("![x]({$media->getUrl()})");
        $this->assertSame(['mi-dibujo'], $this->gallery());

        $this->save('Sin imagen');
        $media->refresh();
        $this->assertSame([$owner->id, 'Mi dibujo'], [(int) $media->model_id, $media->name]);
    }

    public function test_el_formulario_avisa_de_las_que_no_asocia_y_borra_las_copias(): void
    {
        $other = $this->attach('ajena', $this->postOf(Work::factory()->create()));

        $this->put(route('panel.posts.update', $this->post), [
            'title' => ['es' => 'Título', 'en' => null], 'work_id' => $this->post->work_id, 'publish_date' => null,
            'sync_gallery' => '1', 'gallery_known' => [],
            'images' => [['file' => UploadedFile::fake()->image('a.png'), 'ref' => 'a.png'], ['media_id' => $other->id, 'ref' => 'ajena.png']],
        ])->assertSessionHasNoErrors()->assertSessionHas('warning', fn($text) => str_contains($text, '2 imágenes no salen'));

        $this->assertSame([], $this->gallery());
        $this->assertSame(['a'], Media::onCollection(MediaType::Library)->pluck('name')->all());
        $this->assertSame(2, Media::count());
    }

    public function test_reportes_y_reclamaciones_solo_ofrecen_las_que_se_ven(): void
    {
        $this->attach('visible');
        $this->attach('antigua-sin-usar');
        $this->markdown->import($this->post->fresh(), 'es', '![x](media:visible)');

        $this->actingAs(User::factory()->create())->withoutVite();

        $this->get(route('works.posts.reports', [$this->post->work, $this->post]))
            ->assertInertia(fn($page) => $page->has('reportForm.media', 1)->where('reportForm.media.0.name', 'visible'));
        $this->get('/claims?post=' . $this->post->id)
            ->assertInertia(fn($page) => $page->has('media', 1)->where('media.0.name', 'visible'));
    }

    public function test_la_de_una_obra_para_adultos_no_la_ve_un_menor_en_la_mediateca(): void
    {
        $post = $this->postOf(Work::factory()->create(['is_adult' => true]));
        $media = $this->attach('adulta', $post);
        $this->markdown->import($post->fresh(), 'es', 'Sin imagen');
        app(PostGalleryService::class)->releaseUnused($post->fresh());

        $minor = User::factory()->editor()->create(['birth_date' => now()->subYears(16)]);
        $this->assertFalse(Media::visibleTo($minor)->whereKey($media->id)->exists());
        $this->assertSame(MediaType::Library->value, $media->fresh()->collection_name);
    }
}
