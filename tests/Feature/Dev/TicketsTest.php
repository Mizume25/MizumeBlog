<?php

namespace Tests\Feature;

use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\RevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Backoffice → Tickets: lista, filtros, ficha, aceptar, restaurar y contador del menú. */
class TicketsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->editor = User::factory()->editor()->create(['name' => 'Editora Nube']);
    }

    /** Ficha verificada y sin tickets */
    private function work(string $title = 'Obra'): Work
    {
        $work = EntityRevision::withoutRecording(fn() => Work::factory()->verified()->create(['title' => ['es' => $title]]));

        return $work;
    }

    /** Ticket pendiente de una edición */
    private function ticket(?Work $work = null, ?User $user = null): EntityRevision
    {
        $this->actingAs($user ?? $this->editor);
        app(RevisionService::class)->record($work ?? $this->work(), RevisionAction::Update,
            fn(Work $w) => $w->update(['abbreviation' => 'T' . fake()->unique()->numberBetween(100, 99999)]));

        return EntityRevision::latest('id')->first();
    }

    /** @return int[] ids de la lista, en orden */
    private function ids(array $query = []): array
    {
        $ids = [];
        $this->actingAs($this->admin)->get(route('panel.backoffice.tickets', $query))->assertOk()
            ->assertInertia(function (Assert $page) use (&$ids) {
                $ids = array_column($page->toArray()['props']['paginated']['data'], 'id');
            });

        return $ids;
    }

    public function test_solo_entran_los_administradores(): void
    {
        $ticket = $this->ticket();

        foreach ([null, $this->editor] as $user) {
            $user ? $this->actingAs($user) : auth()->logout();
            $this->assertNotSame(200, $this->get(route('panel.backoffice.tickets'))->status());
            $this->assertNotSame(200, $this->get(route('panel.backoffice.tickets.show', $ticket))->status());
            $this->put(route('panel.backoffice.tickets.approve', $ticket));
            $this->put(route('panel.backoffice.tickets.restore', $ticket));
        }

        $this->assertTrue($ticket->fresh()->isPending());
    }

    public function test_sin_filtros_los_pendientes_mas_antiguos_primero(): void
    {
        $first = $this->ticket();
        $second = $this->ticket();
        $approved = $this->ticket();
        app(RevisionService::class)->approve($approved, $this->admin);

        $this->assertSame([$first->id, $second->id], $this->ids());
        $this->assertSame([$approved->id], $this->ids(['status' => 'approved']));
        $this->assertSame([$approved->id, $second->id, $first->id], $this->ids(['status' => 'all']));
    }

    public function test_filtros(): void
    {
        $work = $this->ticket($this->work('Planeta extraño'));
        $other = $this->ticket(user: User::factory()->editor()->create(['name' => 'Pedro', 'email' => 'pedro@example.com']));

        $this->actingAs($this->editor);
        $service = app(RevisionService::class);
        $tag = $service->record(new Tag, RevisionAction::Create, fn(Tag $t) => $t->fill(['name' => ['es' => 'Cósmico']])->save());
        $tagTicket = EntityRevision::latest('id')->first();

        $this->assertSame([$tagTicket->id], $this->ids(['type' => 'tag']));
        $this->assertSame([$tagTicket->id], $this->ids(['action' => 'create']));
        $this->assertSame([$work->id], $this->ids(['search' => 'Planeta']));
        $this->assertSame([$other->id], $this->ids(['search' => 'pedro@']));
        $this->assertSame([$work->id, $tagTicket->id], $this->ids(['search' => 'Nube']));
        $this->assertSame([], $this->ids(['search' => 'Nube', 'type' => 'author']));
        $this->assertSame([], $this->ids(['source' => 'system']));

        EntityRevision::withoutEvents(fn() => $work->update(['flags' => ['burst' => ['count' => 9, 'minutes' => 10]]]));
        $this->assertSame([$work->id], $this->ids(['flagged' => 1]));

        $today = now()->toDateString();
        $this->assertCount(3, $this->ids(['from' => $today, 'to' => $today]));
        $this->assertSame([], $this->ids(['from' => now()->addDay()->toDateString()]));

        $this->get(route('panel.backoffice.tickets', ['type' => 'post']))->assertSessionHasErrors('type');

        // Una ficha de la papelera se sigue encontrando
        EntityRevision::withoutRecording(fn() => $tag->delete());
        $this->assertSame([$tagTicket->id], $this->ids(['search' => 'Cósmico']));
    }

    public function test_paginacion_conserva_filtros_y_una_pagina_vacia_lleva_a_la_ultima(): void
    {
        $tickets = collect(range(1, 11))->map(fn() => $this->ticket());
        $query = ['type' => 'work', 'page' => 2];

        $this->assertSame([$tickets->last()->id], $this->ids($query));
        $this->get(route('panel.backoffice.tickets', ['type' => 'work']))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.next_page_url', fn(string $url) => str_contains($url, 'type=work')));

        $this->put(route('panel.backoffice.tickets.approve', $tickets->last()))->assertSessionHas('success');
        $this->get(route('panel.backoffice.tickets', $query))
            ->assertRedirect(route('panel.backoffice.tickets', ['type' => 'work', 'page' => 1]));
    }

    public function test_la_lista_no_hace_una_consulta_por_fila(): void
    {
        $count = function (): int {
            $this->ids(); // contador y legalidad, ya en caché
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->ids();

            return count(\DB::getQueryLog());
        };

        $this->ticket();
        $one = $count();
        foreach (range(1, 7) as $i) {
            $this->ticket();
        }

        $this->assertSame($one, $count());
    }

    public function test_ficha_con_los_ids_convertidos_en_nombres(): void
    {
        $work = $this->work();
        $author = EntityRevision::withoutRecording(fn() => Author::factory()->create(['pseudonym' => 'Isuna']));
        $this->ticket();

        app(RevisionService::class)->record($work, RevisionAction::Update, fn(Work $w) => $w->authors()->sync([$author->id]));
        $ticket = EntityRevision::latest('id')->first();

        $this->actingAs($this->admin)->get(route('panel.backoffice.tickets.show', $ticket))->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('panel/backoffice/tickets/show')
                ->where('ticket.changes', [['field' => 'authors', 'old' => null, 'new' => ['Isuna']]])
                ->where('ticket.edit_url', route('panel.works.edit', $work))
                ->where('ticket.restorable', false)
                ->where('others', 0)
                ->has('recent', 1));
    }

    public function test_aceptar_y_restaurar_un_borrado(): void
    {
        $work = $this->work();
        $this->actingAs($this->editor);
        app(RevisionService::class)->record($work, RevisionAction::Delete, fn(Work $w) => $w->delete());
        $ticket = EntityRevision::sole();

        $this->actingAs($this->admin);
        $this->get(route('panel.backoffice.tickets.show', $ticket))
            ->assertInertia(fn(Assert $page) => $page->where('ticket.restorable', true)->where('ticket.edit_url', null));

        $this->put(route('panel.backoffice.tickets.approve', $ticket))->assertSessionHas('success');
        $this->put(route('panel.backoffice.tickets.approve', $ticket))->assertSessionHas('error');

        // Aceptado por error: aún se puede restaurar
        $this->put(route('panel.backoffice.tickets.restore', $ticket))->assertSessionHas('success');
        $this->assertNotSoftDeleted($work);
        $this->put(route('panel.backoffice.tickets.restore', $ticket))->assertSessionHas('error');
    }

    public function test_el_ticket_de_una_imagen_borrada_conserva_su_nombre(): void
    {
        $media = $this->work()->addMedia(UploadedFile::fake()->image('portada.jpg'))->toMediaCollection('cover');
        $this->actingAs($this->editor);
        app(RevisionService::class)->record($media, RevisionAction::Delete, fn(Media $m) => $m->delete());
        $ticket = EntityRevision::sole();

        $this->assertSame([$ticket->id], $this->ids(['search' => 'portada']));
        $this->get(route('panel.backoffice.tickets.show', $ticket))->assertOk()
            ->assertInertia(fn(Assert $page) => $page->where('ticket.name', 'portada')->where('ticket.restorable', false)->where('ticket.deleted', true));
    }

    public function test_el_contador_del_menu_es_solo_para_administradores_y_esta_al_dia(): void
    {
        $count = fn(?User $user) => $this->actingAs($user)->get(route('works.index'))->inertiaProps('pendingTickets');

        $ticket = $this->ticket();
        $this->assertNull($count($this->editor));
        $this->assertSame(1, $count($this->admin));

        $this->ticket();
        $this->assertSame(2, $count($this->admin));

        $this->put(route('panel.backoffice.tickets.approve', $ticket));
        $this->assertSame(1, $count($this->admin));

        $this->get(route('panel.backoffice'))->assertInertia(fn(Assert $page) => $page->where('counts.tickets', 1)->where('counts.admin', 1));
    }
}
