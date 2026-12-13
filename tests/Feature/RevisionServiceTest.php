<?php

namespace Tests\Feature;

use App\Enums\EntityStatus;
use App\Enums\RevisionAction;
use App\Enums\RevisionSource;
use App\Enums\RevisionStatus;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\RevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** RevisionService: un ticket por cambio, aviso «sin moderar», aceptar y restaurar. */
class RevisionServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private User $admin;
    private RevisionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->editor = User::factory()->editor()->create();
        $this->admin = User::factory()->admin()->create();
        $this->service = app(RevisionService::class);
    }

    /** Obra verificada y sin tickets */
    private function work(array $attributes = []): Work
    {
        $work = Work::factory()->verified()->create($attributes);
        EntityRevision::query()->delete();

        return $work;
    }

    private function update(Work $work, array $attributes): Work
    {
        return $this->service->record($work, RevisionAction::Update, fn(Work $w) => $w->update($attributes));
    }

    public function test_un_editor_crea_y_queda_un_solo_ticket_pendiente_con_todo(): void
    {
        $author = Author::factory()->create();
        $tag = Tag::factory()->create();
        EntityRevision::query()->delete();

        $this->actingAs($this->editor);

        $work = $this->service->record(new Work, RevisionAction::Create, function (Work $work) use ($author, $tag) {
            $work->fill(Work::factory()->raw(['title' => ['es' => 'Obra', 'en' => 'Work']]))->save();
            $work->authors()->sync([$author->id]);
            $work->tags()->sync([$tag->id]);
            $work->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('cover');
        });

        $revision = EntityRevision::sole();

        $this->assertSame(EntityStatus::Pending, $work->status);
        $this->assertSame($this->editor->id, $work->created_by);
        $this->assertSame(RevisionAction::Create, $revision->action);
        $this->assertSame(RevisionStatus::Pending, $revision->status);
        $this->assertSame(RevisionSource::User, $revision->source);
        $this->assertSame(['old' => null, 'new' => 'Obra'], $revision->diff()['title.es']);
        $this->assertSame([$author->id], $revision->diff()['authors']['new']);
        $this->assertSame([$tag->id], $revision->diff()['tags']['new']);
        $this->assertSame('a', $revision->diff()['cover']['new']['name']);
        $this->assertArrayNotHasKey('status', $revision->diff());
        $this->assertArrayNotHasKey('slug', $revision->diff());

        // La portada nueva también está sin moderar
        $this->assertFalse($work->getFirstMedia('cover')->moderated);
    }

    public function test_un_editor_edita_una_ficha_verificada(): void
    {
        $work = $this->work(['abbreviation' => 'AAA']);

        $this->actingAs($this->editor);
        $this->update($work, ['abbreviation' => 'BBB']);

        $this->assertSame('BBB', $work->fresh()->abbreviation);
        $this->assertSame(EntityStatus::Pending, $work->fresh()->status);
        $this->assertNull($work->fresh()->verified_at);
        $this->assertSame(['abbreviation' => ['old' => 'AAA', 'new' => 'BBB']], EntityRevision::sole()->diff());
    }

    public function test_el_admin_verifica_al_guardar_y_cierra_los_pendientes(): void
    {
        $work = $this->work();
        $this->actingAs($this->editor);
        $this->update($work, ['abbreviation' => 'BBB']);

        $this->actingAs($this->admin);
        $this->update($work, ['abbreviation' => 'CCC']);

        $this->assertTrue($work->fresh()->isVerified());
        $this->assertSame(0, EntityRevision::pending()->count());
        $this->assertSame(2, EntityRevision::approved()->where('reviewed_by', $this->admin->id)->count());
    }

    public function test_guardar_sin_cambios_no_genera_nada(): void
    {
        $work = $this->work(['abbreviation' => 'AAA']);

        $this->actingAs($this->editor);
        $this->update($work, ['abbreviation' => 'AAA']);

        $this->assertSame(0, EntityRevision::count());
        $this->assertTrue($work->fresh()->isVerified());

        // Un admin que abre una ficha pendiente y la guarda igual la da por revisada
        $this->update($work, ['abbreviation' => 'BBB']);
        $this->actingAs($this->admin);
        $this->update($work, ['abbreviation' => 'BBB']);

        $this->assertTrue($work->fresh()->isVerified());
        $this->assertSame(RevisionStatus::Approved, EntityRevision::sole()->status);
    }

    public function test_varias_ediciones_del_mismo_usuario_son_un_ticket(): void
    {
        $work = $this->work(['abbreviation' => 'AAA', 'publish_date' => '2000-01-01']);

        $this->actingAs($this->editor);
        $this->update($work, ['abbreviation' => 'BBB', 'publish_date' => '2001-01-01']);
        $this->update($work, ['abbreviation' => 'CCC']);

        $this->assertSame(['old' => 'AAA', 'new' => 'CCC'], EntityRevision::sole()->diff()['abbreviation']);

        // Lo que vuelve a como estaba sale del ticket
        $this->update($work, ['abbreviation' => 'AAA']);
        $this->assertSame(['publish_date'], EntityRevision::sole()->changedFields());

        // Otro usuario: otro ticket
        $this->actingAs(User::factory()->editor()->create());
        $this->update($work, ['abbreviation' => 'DDD']);
        $this->assertSame(2, EntityRevision::pending()->count());
    }

    public function test_crear_y_editar_despues_sigue_siendo_un_ticket_de_creacion(): void
    {
        $this->actingAs($this->editor);

        $tag = $this->service->record(new Tag, RevisionAction::Create, fn(Tag $t) => $t->fill(['name' => ['es' => 'Uno']])->save());
        $this->service->record($tag, RevisionAction::Update, fn(Tag $t) => $t->update(['name' => ['es' => 'Dos']]));

        $revision = EntityRevision::sole();
        $this->assertSame(RevisionAction::Create, $revision->action);
        $this->assertSame(['old' => null, 'new' => 'Dos'], $revision->diff()['name.es']);
    }

    public function test_aceptar_quita_el_aviso_una_sola_vez_y_no_genera_otro_ticket(): void
    {
        $work = $this->work();
        $this->actingAs($this->editor);
        $this->update($work, ['abbreviation' => 'BBB']);
        $this->actingAs(User::factory()->editor()->create());
        $this->update($work, ['abbreviation' => 'CCC']);

        $revision = EntityRevision::oldest('id')->first();
        $this->actingAs($this->admin);

        // Acepta todos los pendientes de la ficha: se revisa su estado actual
        $this->assertTrue($this->service->approve($revision, $this->admin));
        $this->assertTrue($work->fresh()->isVerified());
        $this->assertSame(0, EntityRevision::pending()->count());
        $this->assertSame(2, EntityRevision::count());

        $this->assertFalse($this->service->approve($revision, $this->admin));
    }

    public function test_borrar_y_restaurar(): void
    {
        $work = $this->work();
        $this->actingAs($this->editor);
        $this->service->record($work, RevisionAction::Delete, fn(Work $w) => $w->delete());

        $revision = EntityRevision::sole();
        $this->assertSame(RevisionAction::Delete, $revision->action);
        $this->assertTrue($revision->isPending());
        $this->assertSoftDeleted($work);

        $this->actingAs($this->admin);
        $this->assertTrue($this->service->restore($revision, $this->admin));
        $this->assertNotSoftDeleted($work);
        $this->assertTrue($work->fresh()->isVerified());
        $this->assertSame(0, EntityRevision::pending()->count());
        $this->assertSame($revision->id, EntityRevision::where('action', RevisionAction::Restore)->sole()->reverts_id);

        $this->assertFalse($this->service->restore($revision, $this->admin));
    }

    public function test_restaurar_conserva_el_aviso_si_quedan_cambios_sin_revisar(): void
    {
        $work = $this->work();
        $this->actingAs($this->editor);
        $this->update($work, ['abbreviation' => 'BBB']);
        $this->service->record($work, RevisionAction::Delete, fn(Work $w) => $w->delete());

        $this->actingAs($this->admin);
        $this->service->restore(EntityRevision::where('action', RevisionAction::Delete)->sole(), $this->admin);

        $this->assertFalse($work->fresh()->isVerified());
        $this->assertSame(RevisionAction::Update, EntityRevision::pending()->sole()->action);
    }

    public function test_aceptar_un_borrado_deja_la_ficha_en_la_papelera(): void
    {
        $work = $this->work();
        $this->actingAs($this->editor);
        $this->service->record($work, RevisionAction::Delete, fn(Work $w) => $w->delete());

        $this->actingAs($this->admin);
        $this->assertTrue($this->service->approve(EntityRevision::sole(), $this->admin));
        $this->assertSoftDeleted($work);
        $this->assertSame(0, EntityRevision::pending()->count());
    }

    public function test_borrar_una_imagen_guarda_su_copia_y_cierra_sus_cambios_anteriores(): void
    {
        $work = $this->work();
        $media = $work->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('cover');

        $this->actingAs($this->editor);
        $this->service->record($media, RevisionAction::Update, fn(Media $m) => $m->setCredit('Artista')->save());
        $this->assertFalse($media->fresh()->moderated);

        $this->service->record($media, RevisionAction::Delete, fn(Media $m) => $m->delete());

        $revision = EntityRevision::sole();
        $this->assertSame('media', $revision->revisable_type);
        $this->assertNull($revision->revisable);
        $this->assertSame('a', $revision->diff()['image']['old']['name']);

        $this->assertTrue($this->service->approve($revision, $this->admin));
    }

    public function test_la_galeria_de_un_post_no_genera_tickets(): void
    {
        $this->actingAs($this->editor);
        $post = Post::factory()->create(['work_id' => $this->work()->id]);
        $image = $post->addMedia(UploadedFile::fake()->image('g.jpg'))->toMediaCollection('gallery');

        $this->assertTrue($image->moderated);
        $this->assertSame(0, EntityRevision::count());
    }

    public function test_guardar_el_modelo_directamente_tambien_deja_ticket(): void
    {
        $work = $this->work();

        $this->actingAs($this->editor);
        $work->update(['abbreviation' => 'ZZZ']);
        $this->assertTrue(EntityRevision::sole()->isPending());

        // Verificar o poner en la home no es un cambio de la ficha
        $work->markAsVerified();
        $work->showOnHome(1);
        $this->assertSame(1, EntityRevision::count());
    }

    public function test_avisos_para_el_administrador(): void
    {
        $work = $this->work(['sinopsi' => ['es' => str_repeat('texto largo ', 20), 'en' => 'Algo en inglés']]);

        $this->actingAs($this->editor);
        $this->service->record($work, RevisionAction::Update, function (Work $w) {
            $w->replaceTranslations('sinopsi', ['es' => 'Corta']);
            $w->save();
        });

        $flags = EntityRevision::sole()->flags;
        $this->assertSame(['sinopsi.es'], $flags['text_reduction']['fields']);
        $this->assertSame(['sinopsi.en'], $flags['field_cleared']['fields']);
        $this->assertArrayNotHasKey('burst', $flags);
    }

    public function test_purga_a_las_24_horas_y_nunca_los_pendientes(): void
    {
        $work = $this->work();
        $this->actingAs($this->admin);
        $this->update($work, ['abbreviation' => 'AAA']);
        $this->actingAs($this->editor);
        $this->update($work, ['abbreviation' => 'BBB']);

        $this->travel(23)->hours();
        $this->artisan('model:prune', ['--model' => [EntityRevision::class]]);
        $this->assertSame(2, EntityRevision::count());

        $this->travel(2)->hours();
        $this->artisan('model:prune', ['--model' => [EntityRevision::class]]);
        $this->assertTrue(EntityRevision::sole()->isPending());
    }
}
