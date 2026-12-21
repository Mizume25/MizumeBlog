<?php

namespace Tests\Feature;

use App\Enums\EntityStatus;
use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\CsvWorkImportService;
use App\Services\RevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Varias obras desde un CSV (WorkImportController): vista previa → crear → imágenes */
class WorkCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['inertia.ssr.enabled' => false]);

        $this->editor = User::factory()->editor()->create();
        $this->actingAs($this->editor);
    }

    /** CSV en memoria. $bom y $delimiter como lo guardaría Excel */
    private function csv(array $rows, string $delimiter = ',', bool $bom = false): UploadedFile
    {
        $handle = fopen('php://temp', 'r+');
        if ($bom) {
            fwrite($handle, "\u{FEFF}");
        }
        foreach ($rows as $row) {
            fputcsv($handle, $row, $delimiter);
        }
        rewind($handle);

        return UploadedFile::fake()->createWithContent('obras.csv', stream_get_contents($handle));
    }

    /** Las de public/Plantilla.csv */
    private const array HEADER = ['Title', 'Category', 'Medium', 'Publish Date', 'Author', 'Tags', 'Synopsis'];

    private function preview(UploadedFile $file): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('panel.works.import.preview'), ['file' => $file], ['Accept' => 'application/json']);
    }

    public function test_la_vista_previa_lee_valida_y_no_escribe_nada(): void
    {
        $herbert = Author::factory()->create(['name' => 'Frank Herbert', 'last_name' => null, 'pseudonym' => null]);
        $scifi = Tag::factory()->create(['name' => ['es' => 'Ciencia ficción']]);
        $tickets = EntityRevision::count();

        $response = $this->preview($this->csv([
            self::HEADER,
            ['Dune', 'Literatura', 'libro', '01/08/1965', 'Frank Herbert', 'Ciencia ficción | Clásicos', ''],
            ['Neuromancer', 'literatura', 'novela', '1984-07-01', 'William Gibson | Frank Herbert', 'Cyberpunk', ''],
        ]))->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('rows.0.row', 2)
            ->assertJsonPath('rows.0.locale', 'es')
            ->assertJsonPath('rows.0.title', 'Dune')
            ->assertJsonPath('rows.0.category', 'literatura')
            ->assertJsonPath('rows.0.publish_date', '1965-08-01')
            ->assertJsonPath('rows.0.sinopsi', false)
            ->assertJsonPath('rows.0.authors.0.existing.id', $herbert->id)
            ->assertJsonPath('rows.0.tags.0.existing.id', $scifi->id)
            ->assertJsonPath('rows.0.tags.1.existing', null)
            ->assertJsonPath('new_authors', ['William Gibson'])
            ->assertJsonPath('new_tags', ['Clásicos', 'Cyberpunk']);

        $this->assertNotNull($response->json('token'));
        $this->assertSame(0, Work::count());
        $this->assertSame(1, Author::count());
        $this->assertSame($tickets, EntityRevision::count());
    }

    public function test_lee_el_csv_de_excel_en_espanol(): void
    {
        // Punto y coma, BOM y cabeceras en español
        $this->preview($this->csv([
            ['Título', 'Categoría', 'Medio', 'Fecha publicación', 'Autores', 'Etiquetas', 'Sinopsis'],
            ['Ataque a los titanes', 'Anime/Manga', 'Manga', '', 'Hajime Isayama', 'Acción', ''],
        ], ';', true))->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('rows.0.title', 'Ataque a los titanes')
            ->assertJsonPath('rows.0.category', 'animemanga')
            ->assertJsonPath('rows.0.medium', 'manga');
    }

    public function test_el_mismo_titulo_en_dos_medios_no_se_repite(): void
    {
        Work::factory()->create(['title' => ['es' => 'Umineko'], 'category' => 'animemanga', 'medium' => 'manga']);

        $this->preview($this->csv([
            self::HEADER,
            ['Umineko', 'animemanga', 'anime', '', 'Ryukishi07', 'Misterio', ''],
            ['Umineko', 'animemanga', 'novela visual', '', 'Ryukishi07', 'Misterio', ''],
        ]))->assertOk()->assertJsonPath('valid', true)->assertJsonPath('has_duplicates', false);

        $this->preview($this->csv([self::HEADER, ['Umineko', 'animemanga', 'manga', '', 'Ryukishi07', 'Misterio', '']]))
            ->assertJsonPath('valid', true)->assertJsonPath('has_duplicates', true);
    }

    public function test_el_medio_admite_poesia_y_poema(): void
    {
        $this->preview($this->csv([
            self::HEADER,
            ['Campos de Castilla', 'Literatura', 'Poesía', '', 'Antonio Machado', 'Clásicos', ''],
            ['Romancero gitano', 'Literatura', 'Poema', '', 'Federico García Lorca', 'Clásicos', ''],
        ]))->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('rows.0.medium', 'poema')
            ->assertJsonPath('rows.1.medium', 'poema');

        // El aviso usa el nombre que ve el editor, no el valor interno
        $this->preview($this->csv([self::HEADER, ['Campos', 'Anime/Manga', 'Poesía', '', 'Antonio Machado', 'Clásicos', '']]))
            ->assertJsonPath('valid', false)
            ->assertJsonPath('rows.0.errors.0', __('entities.csv.medium_category', ['medium' => 'Poesía', 'category' => 'animemanga']));
    }

    public function test_los_errores_salen_por_fila_y_no_hay_token(): void
    {
        $this->preview($this->csv([
            self::HEADER,
            ['', 'literatura', 'manga', 'ayer', '', '', 'corta'],
            ['Dune', 'literatura', 'libro', '', 'Frank Herbert', 'Clásicos', ''],
            ['dune', 'literatura', 'libro', '', 'Frank Herbert', 'Clásicos', ''],
        ]))->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('token', null)
            ->assertJsonCount(0, 'rows.1.errors')
            ->assertJsonPath('rows.2.errors.0', __('entities.csv.repeated', ['row' => 3]))
            ->assertJson(fn($json) => $json->where('rows.0.errors', fn($errors) => count($errors) >= 5)->etc());
    }

    public function test_archivos_que_no_valen(): void
    {
        $this->preview($this->csv([self::HEADER]))->assertJsonPath('error', __('entities.csv.empty'));
        $this->preview($this->csv([['Title', 'Tags'], ['Dune', 'x']]))->assertJsonPath('valid', false)
            ->assertJson(fn($json) => $json->where('error', fn($e) => str_contains($e, 'category'))->etc());
        $this->preview($this->csv([self::HEADER, ...array_fill(0, 51, ['Dune', 'literatura', 'libro', '', 'A B', 'C D', ''])]))
            ->assertJsonPath('error', __('entities.csv.too_many', ['max' => 50]));
        $this->preview(UploadedFile::fake()->create('obras.pdf', 10, 'application/pdf'))->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_crear_deja_un_ticket_por_obra_y_lleva_a_las_imagenes(): void
    {
        Author::factory()->create(['name' => 'Frank Herbert', 'last_name' => null, 'pseudonym' => null]);

        $token = $this->preview($this->csv([
            self::HEADER,
            ['Dune', 'literatura', 'libro', '', 'Frank Herbert', 'Clásicos', str_repeat('Un planeta desierto, especia y política. ', 3)],
            ['Neuromancer', 'literatura', 'novela', '', 'William Gibson', 'Cyberpunk | Clásicos', ''],
        ]))->json('token');

        $response = $this->post(route('panel.works.import'), ['token' => $token])->assertSessionHasNoErrors();

        $this->assertSame(2, Work::count());
        $gibson = Author::where('name', 'William Gibson')->sole();
        $response->assertRedirect(route('panel.works.images', ['works' => Work::pluck('id')->all(), 'authors' => [$gibson->id]]));

        // Web en español: todo en es, nada en en
        $dune = Work::whereTranslationIs('title', 'Dune')->sole();
        $this->assertSame(['es' => 'Dune'], $dune->getTranslations('title'));
        $this->assertSame(['es'], array_keys($dune->getTranslations('sinopsi')));
        $this->assertSame(2, Author::count());
        $this->assertSame(2, Tag::count());

        // Un ticket de creación por obra; aceptarlo verifica lo creado con ella
        $tickets = EntityRevision::where('revisable_type', 'work')->get();
        $this->assertCount(2, $tickets);
        $this->assertTrue($tickets->every(fn($t) => $t->action === RevisionAction::Create));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $ticket = EntityRevision::where('revisable_type', 'work')->where('revisable_id', Work::whereTranslationIs('title', 'Neuromancer')->value('id'))->sole();
        app(RevisionService::class)->approve($ticket, $admin);
        $this->assertSame(EntityStatus::Verified, $gibson->fresh()->status);

        // El token ya se usó
        $this->actingAs($this->editor)->post(route('panel.works.import'), ['token' => $token])->assertSessionHasErrors('token');
        $this->assertSame(2, Work::count());
    }

    public function test_con_la_web_en_ingles_los_textos_se_guardan_en_ingles(): void
    {
        $this->withUnencryptedCookie('lang', 'en');

        $token = $this->preview($this->csv([
            self::HEADER,
            ['Dune', 'literatura', 'libro', '', 'Frank Herbert', 'Classics', str_repeat('A desert planet, spice and politics. ', 3)],
        ]))->assertJsonPath('rows.0.locale', 'en')->json('token');

        $this->post(route('panel.works.import'), ['token' => $token])->assertSessionHasNoErrors();

        $dune = Work::sole();
        $this->assertSame(['en' => 'Dune'], $dune->getTranslations('title'));
        $this->assertSame(['en'], array_keys($dune->getTranslations('sinopsi')));
    }

    public function test_el_token_es_de_quien_lo_pidio_y_los_duplicados_se_confirman(): void
    {
        Work::factory()->create(['title' => ['es' => 'Dune'], 'category' => 'literatura', 'medium' => 'novela']);

        $token = $this->preview($this->csv([self::HEADER, ['Dune', 'literatura', 'libro', '', 'Frank Herbert', 'Clásicos', '']]))
            ->assertJsonPath('has_duplicates', true)
            ->json('token');

        $this->actingAs(User::factory()->editor()->create())->post(route('panel.works.import'), ['token' => $token])->assertSessionHasErrors('token');

        $this->actingAs($this->editor)->post(route('panel.works.import'), ['token' => $token])->assertSessionHasErrors('confirm_duplicate');
        $this->post(route('panel.works.import'), ['token' => $token, 'confirm_duplicate' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(2, Work::count());
    }

    public function test_guardar_varias_imagenes_a_la_vez(): void
    {
        $token = $this->preview($this->csv([
            self::HEADER,
            ['Dune', 'literatura', 'libro', '', 'Frank Herbert', 'Clásicos', ''],
            ['Hyperion', 'literatura', 'libro', '', 'Dan Simmons', 'Clásicos', ''],
        ]))->json('token');
        $this->post(route('panel.works.import'), ['token' => $token]);

        [$dune, $hyperion] = Work::orderBy('id')->get();
        $herbert = Author::where('name', 'Frank Herbert')->sole();

        $this->get(route('panel.works.images', ['works' => [$dune->id, $hyperion->id], 'authors' => [$herbert->id]]))
            ->assertInertia(fn(Assert $page) => $page->component('panel/workshop/entities/work/images')
                ->has('works', 2)->has('authors', 1));

        $this->post(route('panel.works.images.save'), [
            'covers'   => [$dune->id => UploadedFile::fake()->image('dune.jpg'), $hyperion->id => UploadedFile::fake()->image('hyperion.png')],
            'profiles' => [$herbert->id => UploadedFile::fake()->image('herbert.webp')],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertNotNull($dune->fresh()->getFirstMedia('cover'));
        $this->assertNotNull($hyperion->fresh()->getFirstMedia('cover'));
        $this->assertNotNull($herbert->fresh()->getFirstMedia('profile'));

        // La portada entra en el ticket de creación, que sigue abierto: no hay ticket nuevo de la obra
        $this->assertSame(1, EntityRevision::where('revisable_type', 'work')->where('revisable_id', $dune->id)->count());

        // Sin imágenes, o una que no lo es: error
        $this->post(route('panel.works.images.save'), [])->assertSessionHasErrors('images');
        $this->post(route('panel.works.images.save'), ['covers' => [$dune->id => UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml')]])
            ->assertSessionHasErrors("covers.{$dune->id}");
    }

    public function test_un_usuario_comun_no_importa(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('panel.works.import.preview'), ['file' => $this->csv([self::HEADER])])->assertRedirect();
    }

    public function test_la_plantilla_de_public_se_importa_tal_cual(): void
    {
        // La que se descarga en Crear obra, rellenada como lo haría un editor
        $header = trim(file_get_contents(public_path(CsvWorkImportService::TEMPLATE)));
        $this->assertSame('Title,Category,Medium,Publish Date,Author,Tags,Synopsis', ltrim($header, "\u{FEFF}"));

        $long = str_repeat('Un desierto, una especia y una familia noble. ', 2);
        $this->preview($this->csv([
            str_getcsv(ltrim($header, "\u{FEFF}")),
            ['Dune', 'Literatura', 'Libro', '01/08/1965', 'Frank Herbert | Brian Herbert', 'Ciencia ficción', $long],
        ]))
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('rows.0.title', 'Dune')
            ->assertJsonPath('rows.0.publish_date', '1965-08-01')
            ->assertJsonPath('rows.0.sinopsi', true)
            ->assertJsonPath('rows.0.authors.1.name', 'Brian Herbert');

        $this->actingAs($this->editor)->get(route('panel.works.create'))->assertOk()
            ->assertInertia(fn($page) => $page->where('csvTemplate', asset(CsvWorkImportService::TEMPLATE)));
    }
}
