<?php

namespace Tests\Feature;

use App\Enums\ConsentContext;
use App\Models\ConsentTerm;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\Markdown\PdfAnchorExtension;
use App\Services\Markdown\PdfImageExtension;
use App\Services\Markdown\PostLayoutExtension;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use Tests\TestCase;

/**
 * Maquetación de un post: tamaño de imágenes ({width=50%}), alineación de párrafos ({align=center})
 * y recorte no destructivo (Media::applyCrop). Las marcas deben sobrevivir a todo lo que reescribe el .md.
 */
class PostLayoutTest extends TestCase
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

    /** Post con dos imágenes de 200 × 100 (uno.png, dos.png) y este contenido */
    private function makePost(string $md, array $first = []): Post
    {
        $image = fn(string $name, array $extra = []) => [
            'file' => UploadedFile::fake()->image($name, 200, 100), 'ref' => $name, 'alt' => ['es' => null, 'en' => null], ...$extra,
        ];

        $this->actingAs($this->editor)->post(route('panel.posts.store'), [
            'title'          => ['es' => 'Mi lectura', 'en' => null],
            'content_locale' => 'es',
            'content'        => UploadedFile::fake()->createWithContent('post.md', $md),
            'work_id'        => $this->work->id,
            'accept_terms'   => ConsentTerm::activeIds(ConsentContext::PostCreate),
            'images'         => [$image('uno.png', $first), $image('dos.png')],
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Post::sole();
    }

    private function update(Post $post, array $images, ?string $md = null)
    {
        return $this->actingAs($this->editor)->put(route('panel.posts.update', $post), [
            'title'          => ['es' => 'Mi lectura', 'en' => null],
            'content_locale' => 'es',
            'work_id'        => $this->work->id,
            'sync_gallery'   => true,
            'gallery_known'  => $post->getMedia('gallery')->modelKeys(),
            'images'         => $images,
            'content'        => $md === null ? null : UploadedFile::fake()->createWithContent('post.md', $md),
        ]);
    }

    private function raw(Post $post): string
    {
        return Storage::disk('local')->get($post->user->path($post->code) . 'content.md');
    }

    private function media(Post $post, string $key): Media
    {
        return $post->fresh()->getMedia('gallery')->firstWhere('name', $key);
    }

    private const CROP = ['x' => 25, 'y' => 10, 'width' => 50, 'height' => 40];

    // --- Marcas en el .md ---

    public function test_importar_y_ordenar_conservan_el_tamano_y_la_alineacion(): void
    {
        $post = $this->makePost("## A\n\n![Dos](img/dos.png){width=50%} {align=right}\n\n![Uno](uno.png){width=25%}\n\nTexto {align=center}");

        // La galería manda: uno, dos. Cada imagen se mueve con su tamaño; la alineación es del párrafo
        $this->assertSame(
            "## A\n\n![Uno](media:uno){width=25%} {align=right}\n\n![Dos](media:dos){width=50%}\n\nTexto {align=center}",
            $this->raw($post)
        );
    }

    public function test_el_editor_recibe_las_marcas_y_al_guardar_se_conservan(): void
    {
        $post = $this->makePost("## A\n\n![Uno](media:uno){width=50%}\n\nTexto {align=center}");
        $markdown = app(MarkdownService::class);

        $source = $markdown->source($post, 'es');
        $this->assertStringContainsString('){width=50%}', $source['content']);

        $this->assertNotNull($markdown->save($post, 'es', $source['content'] . "\n\nMás {align=right}", $source['version']));
        $this->assertSame("## A\n\n![Uno](media:uno){width=50%}\n\nTexto {align=center}\n\nMás {align=right}", $this->raw($post));
    }

    public function test_quitar_una_imagen_quita_tambien_su_tamano(): void
    {
        $post = $this->makePost("## A\n\nAntes ![Uno](media:uno){width=50%} después\n\n![Dos](media:dos)");

        $this->update($post, [['id' => $this->media($post, 'dos')->id]])->assertSessionHasNoErrors();

        $this->assertSame("## A\n\nAntes  después\n\n![Dos](media:dos)", $this->raw($post));
    }

    public function test_una_imagen_que_no_existe_no_deja_su_tamano_suelto(): void
    {
        $post = $this->makePost("## A\n\n![X](no-esta.png){width=50%}Fin");
        $this->assertSame("## A\n\nFin", $this->raw($post));

        Storage::disk('local')->put($post->user->path($post->code) . 'content.md', '![X](media:perdida){width=50%}');
        $this->assertSame('**[imagen no encontrada: perdida]**', app(MarkdownService::class)->build($post)['content']);
    }

    public function test_las_marcas_no_cuentan_como_texto(): void
    {
        $this->assertSame(
            mb_strlen('Hola adiós'),
            app(MarkdownService::class)->textLength("Hola {align=center}\n\n![a](media:b){width=50%}\n\nadiós")
        );
    }

    // --- PDF ---

    public function test_el_pdf_aplica_las_marcas_y_solo_esas(): void
    {
        $env = new Environment(['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new PostLayoutExtension());
        $html = fn(string $md) => trim((new MarkdownConverter($env))->convert($md)->getContent());

        $this->assertSame('<p class="align-center">Hola <strong>tú</strong></p>', $html('Hola **tú** {align=center}'));
        $this->assertSame('<p class="align-right">Hola</p>', $html("Hola\n{align=right}"));
        $this->assertSame('<p class="align-left"><img style="width: 50%" src="/a.png" alt="a" /></p>', $html('![a](/a.png){width=50%} {align=left}'));
        $this->assertStringContainsString('width: 100%', $html('![a](/a.png){width=999%}'));
        $this->assertSame('<p>Hola {onclick=alert(1)}</p>', $html('Hola {onclick=alert(1)}'));
    }

    public function test_los_titulos_llevan_el_ancla_de_su_entrada_del_indice(): void
    {
        // El título de la cita no está en el índice: no debe desplazar a los siguientes
        $md = "## Uno\n\n> ## Cita\n\n### Con **negrita**\n\n## Uno\n";
        $env = new Environment();
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new PdfAnchorExtension(app(MarkdownService::class)->extract($md)));
        $html = (new MarkdownConverter($env))->convert($md)->getContent();

        $this->assertStringContainsString('<h2 id="seccion-1">Uno</h2>', $html);
        $this->assertStringContainsString('<h2>Cita</h2>', $html);
        $this->assertStringContainsString('<h3 id="seccion-1.1">', $html);
        $this->assertStringContainsString('<h2 id="seccion-2">Uno</h2>', $html);
    }

    public function test_el_pdf_incrusta_las_imagenes_propias_y_enlaza_las_demas(): void
    {
        $post = $this->makePost("## A\n\n![Uno](media:uno){width=50%}\n\n![Dos](media:dos)", ['crop' => self::CROP])->fresh();
        $env = new Environment(['allow_unsafe_links' => false]);
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new PostLayoutExtension());
        $env->addExtension(new PdfImageExtension($post));
        $html = fn(string $md) => (new MarkdownConverter($env))->convert($md)->getContent();
        $path = fn(string $file) => str_replace('\\', '/', $file);

        $own = $html(app(MarkdownService::class)->build($post)['content']);
        // La recortada, con su recorte; y conserva el tamaño
        // 200 × 100 recortada a 100 × 40: el 50 % es del ancho de la hoja
        $this->assertStringContainsString('style="width: 357px" src="' . $path($this->media($post, 'uno')->getPath('crop')) . '"', $own);
        $this->assertStringContainsString('src="' . $path($this->media($post, 'dos')->getPath()) . '"', $own);

        $this->assertStringContainsString('src="' . $path(public_path('IMG\\IconApp.png')) . '"', $html('![a](/IMG/IconApp.png)'));

        // Entre texto, pasa a un párrafo propio y centrado
        $this->assertSame(
            ['<p class="align-right">Antes </p>', '<p class="align-right"> después</p>'],
            array_values(array_filter(
                explode("\n", $html('Antes ![a](/IMG/IconApp.png) después {align=right}')),
                fn(string $line) => $line !== '' && ! str_contains($line, '<img')
            ))
        );
        $this->assertStringStartsWith('<p class="image align-center"><img', $html('![a](/IMG/IconApp.png)'));

        // Nada de internet ni de fuera de public/
        $this->assertStringContainsString('<a href="https://example.com/x.png">Foto</a>', $html('![Foto](https://example.com/x.png)'));
        foreach (['/../.env', '/index.php', '/../resources/x.png', 'file:///etc/passwd', '//example.com/x.png', 'C:/x.png'] as $url) {
            $this->assertSame("<p>Foto</p>\n", $html("![Foto]({$url})"), $url);
        }
    }

    public function test_el_pdf_se_descarga(): void
    {
        $post = $this->makePost("## A\n\nTexto {align=center}\n\n### B");

        $this->get(route('post.pdf', $post->id))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_el_pdf_de_un_borrador_solo_lo_descarga_su_autor(): void
    {
        $post = $this->makePost("## A\n\nTexto");
        $post->update(['publish_date' => null]);

        $this->get(route('post.pdf', $post->id))->assertOk();

        $this->actingAs(User::factory()->create())->get(route('post.pdf', $post->id))->assertNotFound();

        // Publicado: cualquier usuario verificado
        $post->update(['publish_date' => now()->subDay()->toDateString()]);
        $this->get(route('post.pdf', $post->id))->assertOk();
    }

    // --- Recorte ---

    public function test_el_recorte_crea_otra_version_y_conserva_la_original(): void
    {
        $post = $this->makePost("## A\n\n![Uno](media:uno) ![Dos](media:dos)", ['crop' => self::CROP]);
        $media = $this->media($post, 'uno');

        $this->assertEquals(self::CROP, $media->crop);
        $this->assertSame([200, 100], array_slice(getimagesize($media->getPath()), 0, 2));
        $this->assertSame([100, 40], array_slice(getimagesize($media->getPath('crop')), 0, 2));
        $this->assertSame('image/png', getimagesize($media->getPath('crop'))['mime']);

        // El lector ve el recorte; la otra imagen, sin recortar, sigue igual
        $this->assertStringContainsString("]({$media->display_url})", app(MarkdownService::class)->build($post->fresh())['content']);
        $this->assertStringContainsString('/conversions/', $media->display_url);
        $this->assertSame($this->media($post, 'dos')->getUrl(), $this->media($post, 'dos')->display_url);
    }

    public function test_guardar_desde_el_editor_una_imagen_recortada_no_la_duplica(): void
    {
        $post = $this->makePost("## A\n\n![Uno](media:uno){width=50%} ![Dos](media:dos)", ['crop' => self::CROP])->fresh();
        $markdown = app(MarkdownService::class);
        $source = $markdown->source($post, 'es');

        $this->assertStringContainsString('/conversions/', $source['content']);
        $markdown->save($post, 'es', $source['content'], $source['version']);

        $this->assertSame("## A\n\n![Uno](media:uno){width=50%} ![Dos](media:dos)", $this->raw($post));
        $this->assertCount(2, $post->fresh()->getMedia('gallery'));
    }

    public function test_cambiar_y_quitar_el_recorte(): void
    {
        $post = $this->makePost("## A\n\n![Uno](media:uno) ![Dos](media:dos)", ['crop' => self::CROP]);
        $media = $this->media($post, 'uno');
        $file = $media->getPath('crop');
        $url = $media->display_url;
        $other = ['id' => $this->media($post, 'dos')->id];

        $this->update($post, [['id' => $media->id, 'crop' => [...self::CROP, 'width' => 25]], $other])->assertSessionHasNoErrors();
        clearstatcache();
        $this->assertSame([50, 40], array_slice(getimagesize($file), 0, 2));
        $this->assertNotSame($url, $this->media($post, 'uno')->display_url);

        // Sin el campo no se toca
        $this->update($post, [['id' => $media->id], $other])->assertSessionHasNoErrors();
        $this->assertNotNull($this->media($post, 'uno')->crop);

        $this->update($post, [['id' => $media->id, 'crop' => null], $other])->assertSessionHasNoErrors();
        $media = $this->media($post, 'uno');
        $this->assertNull($media->crop);
        $this->assertFileDoesNotExist($file);
        $this->assertFileExists($media->getPath());
        $this->assertSame($media->getUrl(), $media->display_url);
    }

    public function test_reemplazar_una_imagen_recortada_aplica_el_recorte_de_la_nueva(): void
    {
        $post = $this->makePost("## A\n\n![Uno](media:uno) ![Dos](media:dos)", ['crop' => self::CROP]);
        $media = $this->media($post, 'uno');
        $other = ['id' => $this->media($post, 'dos')->id];

        $this->update($post, [
            ['id' => $media->id, 'file' => UploadedFile::fake()->image('otra.jpg', 400, 400), 'ref' => 'uno', 'crop' => null],
            $other,
        ])->assertSessionHasNoErrors();

        $this->assertNull($this->media($post, 'otra')->crop);
        $this->assertNotSame($media->id, $this->media($post, 'otra')->id);
    }

    public function test_copiar_de_la_mediateca_no_hereda_el_recorte(): void
    {
        $post = $this->makePost("## A\n\n![Uno](media:uno) ![Dos](media:dos)", ['crop' => self::CROP]);
        $media = $this->media($post, 'uno');

        $this->update($post, [
            ['id' => $media->id], ['id' => $this->media($post, 'dos')->id], ['media_id' => $media->id, 'ref' => 'copia.png', 'crop' => null],
        ], '![Uno](media:uno) ![Dos](media:dos) ![Copia](copia.png)')->assertSessionHasNoErrors();

        $this->assertNull($this->media($post, 'uno-2')->crop);
        $this->assertNotNull($this->media($post, 'uno')->crop);
    }

    public function test_un_recorte_incompleto_o_fuera_de_rango_no_se_acepta(): void
    {
        $post = $this->makePost('![Uno](media:uno) ![Dos](media:dos)');
        $id = $this->media($post, 'uno')->id;

        $this->update($post, [['id' => $id, 'crop' => ['x' => 0, 'y' => 0, 'width' => 50]]])->assertSessionHasErrors('images.0.crop.height');
        $this->update($post, [['id' => $id, 'crop' => [...self::CROP, 'x' => -5]]])->assertSessionHasErrors('images.0.crop.x');
    }

    public function test_el_formulario_de_editar_recibe_el_recorte(): void
    {
        $post = $this->makePost('![Uno](media:uno) ![Dos](media:dos)', ['crop' => self::CROP]);

        $this->actingAs($this->editor)->withoutVite()->get(route('panel.posts.edit', $post))->assertInertia(fn($page) => $page
            ->where('post.gallery.0.crop.width', 50)
            ->where('post.gallery.1.crop', null));
    }

    public function test_blank_lines_do_not_count_as_text(): void
    {
        $this->assertSame(
            mb_strlen('Hola adiós'),
            app(MarkdownService::class)->textLength("Hola\n\n<br />\n\n<br>\n\nadiós\n\n<br />")
        );
    }
}
