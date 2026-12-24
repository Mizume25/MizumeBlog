<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Notifications\ContributionsReadyNotification;
use App\Services\ContributionExportService;
use App\Services\PostPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/** ZIP de contribuciones: contenido, imágenes, enlace firmado y caducidad. */
class ContributionExportTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private Post $post;
    private string $public;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Notification::fake();

        // public/ de pruebas, con un secreto justo encima
        $this->public = storage_path('framework/testing/export-' . uniqid() . '/public');
        File::ensureDirectoryExists($this->public . '/IMG');
        File::put($this->public . '/IMG/Portada Ñ.png', 'local');
        File::put($this->public . '/index.php', '<?php');
        File::copy(base_path('public/pdf.css'), $this->public . '/pdf.css');
        File::put(dirname($this->public) . '/secreto.png', 'secreto');
        $this->app->usePublicPath($this->public);

        $this->editor = User::factory()->editor()->create();
        $this->post = Post::factory()->forWork(Work::factory()->create())->ownedBy($this->editor)
            ->create(['title' => ['es' => 'Mi título', 'en' => 'My title']]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->public));

        parent::tearDown();
    }

    private function write(Post $post, string $content, string $suffix = ''): void
    {
        Storage::disk('local')->put($post->user->path($post->code) . "content{$suffix}.md", $content);
    }

    /** @return array<string, string> nombre => contenido */
    private function export(): array
    {
        $this->assertTrue(app(ContributionExportService::class)->start($this->editor));

        $files = Storage::disk('local')->files('exports');
        $this->assertCount(1, $files);
        $this->assertSame([], Storage::disk('local')->directories('exports'));

        $zip = new ZipArchive();
        $zip->open(Storage::disk('local')->path($files[0]));
        $entries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[$zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
        }

        $zip->close();

        return $entries;
    }

    public function test_incluye_cada_idioma_y_copia_las_imagenes_propias(): void
    {
        $gallery = $this->post->addMedia(UploadedFile::fake()->image('foto.png'))->usingName('foto')->toMediaCollection('gallery');
        $this->write($this->post, "![a](media:foto){width=50%}\n![b](</IMG/Portada Ñ.png> \"T\")\n![c](https://otra.web/x.png)\n[obra](/works)");
        $this->write($this->post, "## English\n![a](media:foto)", '_en');

        $zip = $this->export();
        $folder = "mizumeblog-contribuciones/mi-titulo-{$this->post->id}/";

        foreach (["mi-titulo-{$this->post->id}-es.md", "mi-titulo-{$this->post->id}-es.pdf",
            "my-title-{$this->post->id}-en.md", "my-title-{$this->post->id}-en.pdf", 'IMG/foto.png', 'IMG/portada-n.png'] as $file) {
            $this->assertArrayHasKey($folder . $file, $zip);
        }

        $md = $zip[$folder . "mi-titulo-{$this->post->id}-es.md"];
        $this->assertStringContainsString('![a](IMG/foto.png){width=50%}', $md);
        $this->assertStringContainsString('![b](IMG/portada-n.png "T")', $md);
        $this->assertStringContainsString('![c](https://otra.web/x.png)', $md);
        $this->assertStringContainsString('[obra](' . url('/works') . ')', $md);
        $this->assertStringNotContainsString($gallery->getUrl(), $md);
    }

    public function test_nunca_lee_fuera_de_las_carpetas_publicas(): void
    {
        Storage::disk('local')->put('privado.png', 'privado');
        $this->write($this->post, implode("\n", [
            '![](../../.env)', '![](/../secreto.png)', '![](/%2e%2e/secreto.png)', '![](/index.php)',
            '![](/storage/../local/privado.png)', '![](file:///etc/passwd)',
        ]));

        $zip = $this->export();

        foreach ($zip as $name => $content) {
            $this->assertStringNotContainsString('..', $name);
            $this->assertStringNotContainsString('/IMG/', $name);
            $this->assertNotContains($content, ['secreto', 'privado', '<?php']);
        }
    }

    public function test_dos_imagenes_con_el_mismo_nombre_no_chocan_y_no_entran_papelera_ni_biografias(): void
    {
        File::ensureDirectoryExists($this->public . '/otra');
        File::put($this->public . '/otra/Portada Ñ.png', 'otra');
        $this->write($this->post, "![](</IMG/Portada Ñ.png>)\n![](</otra/Portada Ñ.png>)");

        $trashed = Post::factory()->forWork(Work::factory()->create())->ownedBy($this->editor)->create();
        $trashed->delete();
        $biography = Post::factory()->forAuthor()->ownedBy($this->editor)->create();

        $zip = $this->export();
        $names = implode("\n", array_keys($zip));

        $this->assertStringContainsString('IMG/portada-n.png', $names);
        $this->assertStringContainsString('IMG/portada-n-2.png', $names);
        $this->assertStringNotContainsString("-{$trashed->id}/", $names);
        $this->assertStringNotContainsString("-{$biography->id}/", $names);
    }

    public function test_avisa_por_correo_a_la_direccion_y_apunta_la_fecha(): void
    {
        $this->editor->forceFill(['locale' => 'en'])->save();
        $this->export();

        Notification::assertSentOnDemand(ContributionsReadyNotification::class, fn($n, $channels, $notifiable) => $notifiable->routes['mail'] === $this->editor->email && $n->locale === 'en');
        $this->assertNotNull($this->editor->fresh()->contributions_exported_at);
    }

    public function test_sin_posts_no_hay_zip_ni_correo(): void
    {
        $this->post->delete();

        $this->assertFalse(app(ContributionExportService::class)->start($this->editor));
        $this->assertSame([], Storage::disk('local')->files('exports'));
        Notification::assertNothingSent();
    }

    public function test_si_falla_no_hay_zip_ni_fecha(): void
    {
        $this->write($this->post, 'texto');
        $this->mock(PostPdfService::class)->shouldReceive('make')->andThrow(new RuntimeException('pdf'));

        try {
            app(ContributionExportService::class)->start($this->editor);
            $this->fail('Debía fallar');
        } catch (RuntimeException) {
        }

        $this->assertSame([], Storage::disk('local')->files('exports'));
        $this->assertNull($this->editor->fresh()->contributions_exported_at);
        Notification::assertNothingSent();
    }

    public function test_el_enlace_firmado_descarga_sin_sesion_y_no_vale_alterado_ni_caducado(): void
    {
        $exports = app(ContributionExportService::class);
        $uuid = (string) \Illuminate\Support\Str::uuid();
        Storage::disk('local')->put($exports->path($uuid), 'zip');

        $url = $exports->url($uuid, now()->addDays(30));

        $this->get($url)->assertOk()->assertDownload('mizumeblog-contribuciones.zip');
        $this->get($url . 'x')->assertForbidden();
        $this->get(route('contributions.download', $uuid))->assertForbidden();
        $this->get($exports->url((string) \Illuminate\Support\Str::uuid(), now()->addDay()))->assertNotFound();

        $this->travel(31)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_los_zip_de_mas_de_30_dias_se_borran(): void
    {
        $disk = Storage::disk('local');
        $disk->put('exports/viejo.zip', 'a');
        $disk->put('exports/nuevo.zip', 'b');
        touch($disk->path('exports/viejo.zip'), now()->subDays(31)->getTimestamp());

        app(ContributionExportService::class)->prune();

        $disk->assertMissing('exports/viejo.zip');
        $disk->assertExists('exports/nuevo.zip');
    }

    public function test_los_zip_no_entran_en_las_copias_de_seguridad(): void
    {
        $this->assertContains(storage_path('app/private/exports'), config('backup.backup.source.files.exclude'));
    }
}
