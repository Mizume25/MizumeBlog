<?php

namespace Tests\Feature;

use App\Enums\DriveError;
use App\Enums\DriveStatus;
use App\Exceptions\DriveException;
use App\Jobs\Drive\FinishDriveBackup;
use App\Jobs\Drive\StartDriveBackup;
use App\Models\DriveConnection;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\Drive\DriveClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Google Drive: conexión, copia de seguridad e imágenes. Nunca llama a Google (FakeDriveClient). */
class DriveTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'refresh-secreto';

    private User $user;
    private FakeDriveClient $drive;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config(['services.google_drive.client_id' => 'id', 'services.google_drive.client_secret' => 'secret', 'services.google_drive.picker_key' => 'key']);

        $this->app->instance(DriveClient::class, $this->drive = new FakeDriveClient);
        $this->user = User::factory()->editor()->create();
        $this->actingAs($this->user);
    }

    /** Cada petición real carga su usuario: sin esto, el test seguiría viendo la conexión anterior */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->user->unsetRelation('driveConnection');

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function connection(array $attributes = []): DriveConnection
    {
        return $this->user->driveConnection()->create(['refresh_token' => self::TOKEN, 'status' => DriveStatus::Connected, ...$attributes]);
    }

    /** @param string[] $locales */
    private function makePost(string $title, array $locales = ['es'], array $attributes = [], ?User $user = null): Post
    {
        $user ??= $this->user;
        $post = Post::factory()->ownedBy($user)->forWork(Work::factory()->create())
            ->create(['title' => ['es' => $title, 'en' => "{$title} EN"], 'publish_date' => now()->subDay()->toDateString(), ...$attributes]);

        foreach ($locales as $locale) {
            $suffix = $locale === 'es' ? '' : "_{$locale}";
            Storage::disk('local')->put($user->path($post->code) . "content{$suffix}.md", "# Texto {$locale}\n\n![foto](media:foto)");
            Storage::disk('local')->put($user->path($post->code) . "index{$suffix}.json", '[]');
        }

        return $post;
    }

    // --- Conexión ---

    public function test_conectar_guarda_el_token_cifrado_y_nunca_lo_envia(): void
    {
        $this->get(route('drive.connect'))->assertRedirect();
        $state = session('drive_oauth_state');
        $this->assertSame(40, strlen($state));

        $this->get(route('drive.callback', ['state' => $state, 'code' => 'abc']))
            ->assertRedirect(route('drive.show'))->assertSessionHas('success');

        $connection = $this->user->driveConnection()->sole();
        $this->assertSame(self::TOKEN, $connection->refresh_token);
        $this->assertStringNotContainsString(self::TOKEN, DB::table('drive_connections')->value('refresh_token'));
        $this->assertStringNotContainsString(self::TOKEN, $connection->toJson());
        $this->assertStringNotContainsString(self::TOKEN, $this->get(route('drive.show'))->assertOk()->getContent());
    }

    public function test_un_state_falso_no_conecta(): void
    {
        $this->get(route('drive.callback', ['state' => '', 'code' => 'abc']))->assertSessionHas('error');

        $this->get(route('drive.connect'));
        $state = session('drive_oauth_state');
        $this->get(route('drive.callback', ['state' => 'otro', 'code' => 'abc']))->assertSessionHas('error');

        // Un intento fallido gasta el state
        $this->get(route('drive.callback', ['state' => $state, 'code' => 'abc']))->assertSessionHas('error');
        $this->assertSame(0, DriveConnection::count());
    }

    public function test_sin_el_permiso_de_drive_o_al_cancelar_no_conecta(): void
    {
        $this->drive->granted = false;
        $this->get(route('drive.connect'));
        $this->get(route('drive.callback', ['state' => session('drive_oauth_state'), 'code' => 'abc']))->assertSessionHas('error');

        $this->get(route('drive.connect'));
        $this->get(route('drive.callback', ['state' => session('drive_oauth_state'), 'error' => 'access_denied']))->assertSessionHas('warning');

        $this->assertSame(0, DriveConnection::count());
    }

    public function test_solo_usuarios_verificados(): void
    {
        $this->actingAs(User::factory()->unverified()->create());
        $this->get(route('drive.show'))->assertRedirect(route('verification.notice'));

        auth()->logout();
        $this->post(route('drive.backup'))->assertRedirect(route('login'));
    }

    public function test_solo_para_quien_publica_y_al_dejar_de_ser_editor_se_retira(): void
    {
        $this->connection(['folder_id' => 'vieja']);

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('drive.show'))->assertOk();
        $this->put(route('panel.backoffice.users.update', $this->user), ['role' => 'user', 'featured_quota' => 0, 'reason' => 'Inactividad'])->assertSessionHas('success');

        $this->assertSame([self::TOKEN], $this->drive->revoked);
        $this->assertSame([], $this->drive->deleted);
        $this->assertSame(0, DriveConnection::count());

        $this->actingAs($this->user->fresh());
        foreach (['show', 'connect', 'picker'] as $name) {
            $this->get(route("drive.{$name}"))->assertRedirect(route('forms.request'));
        }
        $this->post(route('drive.backup'))->assertRedirect(route('forms.request'));
    }

    public function test_desconectar_revoca_el_permiso_y_conserva_la_copia(): void
    {
        $this->connection(['folder_id' => 'vieja']);
        $this->delete(route('drive.destroy'))->assertSessionHas('success');

        $this->assertSame([self::TOKEN], $this->drive->revoked);
        $this->assertSame([], $this->drive->deleted);
        $this->assertSame(0, DriveConnection::count());
    }

    public function test_borrar_la_cuenta_revoca_el_permiso_aunque_google_falle(): void
    {
        $this->connection();
        User::factory()->admin()->create(); // hereda las páginas y citas que tuviera la cuenta
        $this->drive->failOn = ['revoke' => DriveError::Temporary];

        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

        $this->assertSame(0, DriveConnection::count());
        $this->assertNull(User::find($this->user->id));
    }

    // --- Copia ---

    public function test_la_copia_tiene_la_estructura_esperada(): void
    {
        $both = $this->makePost('Dos idiomas', ['es', 'en']);
        $draft = $this->makePost('Borrador', ['es'], ['publish_date' => null]);
        $future = $this->makePost('Programado', ['en'], ['publish_date' => now()->addWeek()->toDateString()]);
        $this->makePost('Ajeno', user: User::factory()->editor()->create());
        // Oculto: va con los borradores
        $withdrawn = $this->makePost('Retirado');
        $withdrawn->hide(\App\Enums\PostHiddenReason::Moderation);
        $this->makePost('Papelera')->delete();
        $both->addMedia(UploadedFile::fake()->image('foto.jpg'))->usingName('foto')->toMediaCollection('gallery');

        $this->connection(['folder_id' => 'vieja']);
        $this->post(route('drive.backup'))->assertSessionHas('success');

        $root = 'MizumeBlog - Copia de seguridad';
        $this->assertEqualsCanonicalizing([
            "{$root}/PDFs/dos-idiomas-{$both->id}-es.pdf",
            "{$root}/PDFs/dos-idiomas-en-{$both->id}-en.pdf",
            "{$root}/PDFs/Borradores/borrador-{$draft->id}-es.pdf",
            "{$root}/PDFs/Borradores/retirado-{$withdrawn->id}-es.pdf",
            "{$root}/PDFs/Borradores/programado-en-{$future->id}-en.pdf",
            "{$root}/Markdown/dos-idiomas-{$both->id}-es.md",
            "{$root}/Markdown/dos-idiomas-en-{$both->id}-en.md",
            "{$root}/Markdown/Borradores/borrador-{$draft->id}-es.md",
            "{$root}/Markdown/Borradores/retirado-{$withdrawn->id}-es.md",
            "{$root}/Markdown/Borradores/programado-en-{$future->id}-en.md",
        ], array_keys($this->drive->tree()));

        $markdown = $this->drive->tree()["{$root}/Markdown/dos-idiomas-{$both->id}-es.md"];
        $this->assertStringContainsString('# Texto es', $markdown);
        // Fuera de la web, media:clave no abre nada: URL absoluta
        $this->assertMatchesRegularExpression('#!\[foto\]\(https?://#', $markdown);
        $this->assertStringStartsWith('%PDF', $this->drive->tree()["{$root}/PDFs/dos-idiomas-{$both->id}-es.pdf"]);

        $connection = $this->user->driveConnection()->sole();
        $this->assertSame(DriveStatus::Connected, $connection->status);
        $this->assertNotNull($connection->last_backup_at);
        $this->assertNull($connection->pending_folder_id);
        $this->assertNotSame('vieja', $connection->folder_id);
        $this->assertSame(['vieja'], $this->drive->deleted);
    }

    public function test_sin_borradores_no_se_crea_su_carpeta(): void
    {
        $this->makePost('Uno');
        $this->connection();
        $this->post(route('drive.backup'));

        $this->assertNotContains('Borradores', array_column($this->drive->items, 'name'));
    }

    public function test_un_fallo_a_mitad_conserva_la_copia_antigua(): void
    {
        $this->makePost('Uno');
        $this->makePost('Dos');
        $this->connection(['folder_id' => 'vieja']);
        $this->drive->failOn = ['upload' => DriveError::Quota];
        $this->drive->uploadsBeforeFailing = 2;

        $this->runBackup();

        $connection = $this->user->driveConnection()->sole();
        $this->assertSame('vieja', $connection->folder_id);
        $this->assertNotContains('vieja', $this->drive->deleted);
        // La provisional ya no está
        $this->assertSame([], $this->drive->tree());
        $this->assertSame(DriveError::Quota, $connection->last_error);
        $this->assertSame(DriveStatus::Connected, $connection->status);
        $this->assertNull($connection->last_backup_at);
    }

    public function test_invalid_grant_pide_reconectar(): void
    {
        $this->makePost('Uno');
        $this->connection();
        $this->drive->failOn = ['createFolder' => DriveError::Auth];

        $this->runBackup();

        $this->assertSame(DriveStatus::Expired, $this->user->driveConnection()->sole()->status);
        $this->post(route('drive.backup'))->assertSessionHas('error');
        $this->get(route('drive.show'))->assertInertia(fn(Assert $page) => $page->where('connection.status', 'expired'));
    }

    public function test_una_sola_copia_a_la_vez_y_con_espera(): void
    {
        $this->makePost('Uno');
        $connection = $this->connection();
        Queue::fake();

        $this->post(route('drive.backup'))->assertSessionHas('success');
        $this->post(route('drive.backup'))->assertSessionHas('error');
        Queue::assertPushed(StartDriveBackup::class, 1);

        // Los jobs llevan ids, no el token
        $this->assertStringNotContainsString(self::TOKEN, serialize(new StartDriveBackup($connection->id)));

        // Se cayó el worker: pasado el plazo se puede empezar otra
        $this->travel(DriveConnection::STALE_MINUTES + 1)->minutes();
        $this->post(route('drive.backup'))->assertSessionHas('success');
        Queue::assertPushed(StartDriveBackup::class, 2);

        $connection->fresh()->update(['status' => DriveStatus::Connected, 'last_backup_at' => now()]);
        $this->post(route('drive.backup'))->assertSessionHas('error');
        Queue::assertPushed(StartDriveBackup::class, 2);
    }

    public function test_sin_posts_no_empieza(): void
    {
        $this->connection(['folder_id' => 'vieja']);
        $this->post(route('drive.backup'))->assertSessionHas('error');
        $this->assertSame([], $this->drive->deleted);
    }

    public function test_una_copia_dada_por_perdida_no_pisa_a_la_nueva(): void
    {
        $connection = $this->connection(['folder_id' => 'buena', 'pending_folder_id' => 'otra', 'status' => DriveStatus::Running, 'started_at' => now()]);

        (new FinishDriveBackup($connection->id, 'perdida', 'buena'))->handle($this->drive);

        $this->assertSame('buena', $connection->fresh()->folder_id);
        $this->assertSame([], $this->drive->deleted);
    }

    /** Con la cola `sync`, el job que falla vuelve a lanzar su error en la petición: en producción no pasa */
    private function runBackup(): void
    {
        try {
            $this->withoutExceptionHandling()->post(route('drive.backup'));
        } catch (DriveException) {
        }

        $this->withExceptionHandling();
    }

    // --- Imágenes ---

    public function test_traer_una_imagen_de_drive(): void
    {
        $this->postJson(route('drive.image'), ['file_id' => 'file_1'])->assertConflict();

        $this->connection();
        $png = UploadedFile::fake()->image('x.png')->getContent();
        $this->drive->files['file_1'] = ['name' => 'Mi gato.png', 'mime' => 'image/png', 'contents' => $png];

        $response = $this->postJson(route('drive.image'), ['file_id' => 'file_1'])->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($png, $response->getContent());
    }

    public function test_no_se_fia_del_tipo_que_dice_drive(): void
    {
        $this->connection();

        $this->drive->files = [
            'falsa'  => ['name' => 'a.png', 'mime' => 'image/png', 'contents' => '<?php echo 1;'],
            'svg'    => ['name' => 'a.svg', 'mime' => 'image/svg+xml', 'contents' => '<svg xmlns="http://www.w3.org/2000/svg"/>'],
            'grande' => ['name' => 'a.png', 'mime' => 'image/png', 'contents' => 'x', 'size' => 6 * 1024 * 1024],
        ];

        foreach (['falsa', 'svg', 'grande', 'no-existe', '../x'] as $id) {
            $this->postJson(route('drive.image'), ['file_id' => $id])->assertUnprocessable()->assertJsonValidationErrors('file_id');
        }

        // Las que ya se sabe que no valen, ni se descargan
        $this->assertSame(['falsa'], $this->drive->downloaded);
    }

    public function test_el_selector_recibe_un_token_temporal_y_nunca_el_permanente(): void
    {
        $this->getJson(route('drive.picker'))->assertConflict();

        $connection = $this->connection();
        $response = $this->getJson(route('drive.picker'))->assertOk()->assertJsonPath('token', 'temporal');
        $this->assertStringNotContainsString(self::TOKEN, $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->drive->failOn = ['accessToken' => DriveError::Auth];
        $this->getJson(route('drive.picker'))->assertConflict();
        $this->assertTrue($connection->fresh()->isExpired());
    }
}

/** Google Drive en memoria */
class FakeDriveClient extends DriveClient
{
    /** @var array<string, array{name: string, parent: ?string, contents: ?string}> */
    public array $items = [];
    public array $deleted = [];
    public array $revoked = [];
    public array $downloaded = [];
    public array $files = [];
    public bool $granted = true;
    /** @var array<string, DriveError> */
    public array $failOn = [];
    public int $uploadsBeforeFailing = 0;

    private function maybeFail(string $method): void
    {
        if (isset($this->failOn[$method])) {
            throw new DriveException($this->failOn[$method]);
        }
    }

    public function authUrl(string $state): string
    {
        return "https://accounts.google.com/?state={$state}";
    }

    public function exchange(string $code): array
    {
        return ['refresh_token' => 'refresh-secreto', 'granted' => $this->granted];
    }

    public function revoke(string $refreshToken): void
    {
        $this->maybeFail('revoke');
        $this->revoked[] = $refreshToken;
    }

    public function accessToken(DriveConnection $connection): string
    {
        $this->maybeFail('accessToken');

        return 'temporal';
    }

    public function createFolder(DriveConnection $connection, string $name, ?string $parent = null): string
    {
        $this->maybeFail('createFolder');

        return $this->add($name, $parent, null);
    }

    public function upload(DriveConnection $connection, string $parent, string $name, string $contents, string $mime): void
    {
        if ($this->uploadsBeforeFailing-- <= 0) {
            $this->maybeFail('upload');
        }

        $this->add($name, $parent, $contents);
    }

    public function rename(DriveConnection $connection, string $id, string $name): void
    {
        $this->items[$id]['name'] = $name;
    }

    public function delete(DriveConnection $connection, string $id): void
    {
        $this->deleted[] = $id;
        unset($this->items[$id]);
    }

    public function metadata(DriveConnection $connection, string $id): array
    {
        $file = $this->files[$id] ?? throw new DriveException(DriveError::NotFound, 404);

        return ['name' => $file['name'], 'mime' => $file['mime'], 'size' => $file['size'] ?? strlen($file['contents'])];
    }

    public function download(DriveConnection $connection, string $id): string
    {
        $this->downloaded[] = $id;

        return $this->files[$id]['contents'];
    }

    private function add(string $name, ?string $parent, ?string $contents): string
    {
        $id = 'id' . (count($this->items) + 1 + count($this->deleted));
        $this->items[$id] = compact('name', 'parent', 'contents');

        return $id;
    }

    /** @return array<string, string> ruta completa → contenido. Lo que cuelga de una carpeta borrada no sale */
    public function tree(): array
    {
        $tree = [];

        foreach ($this->items as $item) {
            if ($item['contents'] === null) {
                continue;
            }

            $path = $item['name'];
            for ($parent = $item['parent']; $parent !== null; $parent = $this->items[$parent]['parent']) {
                if (! isset($this->items[$parent])) {
                    continue 2;
                }
                $path = $this->items[$parent]['name'] . "/{$path}";
            }

            $tree[$path] = $item['contents'];
        }

        return $tree;
    }
}
