<?php

namespace Tests\Feature\Main;

use App\Enums\ExternalSource;
use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Support\ShareCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Cards de 1200 × 630 al compartir un enlace (ShareCard, ShareCardService) */
class ShareCardTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('share-cards-');
        config(['content.share_cards' => $this->folder]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    private function card(string $type, int $id, string $locale = 'es'): TestResponse
    {
        return $this->get("/cards/{$type}/{$id}/{$locale}.jpg");
    }

    private function assertCard(TestResponse $response): void
    {
        $response->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $file = $response->baseResponse->getFile()->getPathname();
        [$width, $height, $type] = getimagesize($file);

        $this->assertSame([1200, 630, IMAGETYPE_JPEG], [$width, $height, $type]);
        // WhatsApp descarta las imágenes que pesan mucho
        $this->assertLessThan(300_000, filesize($file));
    }

    public function test_un_invitado_recibe_la_card_de_obra_post_autor_y_sitio(): void
    {
        $work = Work::factory()->create();
        $work->addMedia(UploadedFile::fake()->image('portada.png', 400, 600))->toMediaCollection('cover');
        $post = Post::factory()->forWork($work)->create();
        $author = Author::factory()->create();
        Post::factory()->forAuthor($author)->create();

        $this->assertCard($this->card('work', $work->id));
        $this->assertCard($this->card('post', $post->id, 'en'));
        $this->assertCard($this->card('author', $author->id));
        $this->assertCard($this->get('/cards/site/es.jpg'));
    }

    public function test_titulos_dificiles_no_la_rompen(): void
    {
        foreach (['進撃の巨人', str_repeat('Larguísimo ', 40), str_repeat('x', 200), '🐢', 'A'] as $title) {
            $this->assertCard($this->card('work', Work::factory()->create(['title' => ['es' => $title]])->id));
        }
    }

    public function test_una_portada_que_no_se_puede_leer_deja_la_tortuga(): void
    {
        $work = Work::factory()->create();
        $media = $work->addMedia(UploadedFile::fake()->image('portada.png'))->toMediaCollection('cover');
        Storage::disk($media->disk)->put($media->getPathRelativeToRoot(), 'roto');

        $this->assertCard($this->card('work', $work->id));
    }

    public function test_lo_que_un_invitado_no_puede_ver_no_tiene_card(): void
    {
        $adult = Work::factory()->adult()->create();
        $author = Author::factory()->create();
        $adult->authors()->attach($author);
        Post::factory()->forAuthor($author)->create();
        $hidden = Post::factory()->create();
        $hidden->forceFill(['hidden_at' => now()])->save();

        // Tampoco para quien sí puede verlo: la card es pública
        $this->actingAs(User::factory()->admin()->create());

        $this->card('work', $adult->id)->assertNotFound();
        $this->card('post', Post::factory()->forWork($adult)->create()->id)->assertNotFound();
        $this->card('post', Post::factory()->draft()->create()->id)->assertNotFound();
        $this->card('post', $hidden->id)->assertNotFound();
        $this->card('author', $author->id)->assertNotFound();
        $this->card('author', Author::factory()->create()->id)->assertNotFound();
        $this->card('work', 999999)->assertNotFound();
        $this->get('/cards/user/1/es.jpg')->assertNotFound();
        $this->card('work', Work::factory()->create()->id, 'fr')->assertNotFound();
    }

    public function test_solo_se_dibuja_otra_vez_si_cambian_los_datos_y_no_se_acumulan(): void
    {
        $work = Work::factory()->create(['title' => ['es' => 'Antes']]);
        $url = ShareCard::for($work)->url();

        $this->card('work', $work->id);
        $first = File::files($this->folder)[0]->getFilename();
        $this->card('work', $work->id);
        $this->assertSame([$first], array_map(fn($file) => $file->getFilename(), File::files($this->folder)));

        $work->update(['title' => ['es' => 'Después']]);
        $this->card('work', $work->id);

        $this->assertCount(1, File::files($this->folder));
        $this->assertNotSame($first, File::files($this->folder)[0]->getFilename());
        $this->assertNotSame($url, ShareCard::for($work->fresh())->url());
    }

    public function test_la_portada_enlazada_de_anilist_no_se_usa(): void
    {
        config(['services.anilist.link_covers' => true]);
        $work = Work::factory()->create();
        $work->externalReference()->create([
            'source' => ExternalSource::AniList, 'external_id' => '1', 'url' => 'https://anilist.co/anime/1',
            'cover_url' => 'https://s4.anilist.co/portada.jpg', 'user_id' => User::factory()->create()->id,
        ]);

        $this->assertNull(ShareCard::for($work)->image);
    }
}
