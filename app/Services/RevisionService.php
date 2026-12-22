<?php

namespace App\Services;

use App\Enums\RevisionAction;
use App\Enums\RevisionSource;
use App\Enums\RevisionStatus;
use App\Jobs\AnalyzeRevision;
use App\Models\Contracts\Moderated;
use App\Models\EntityRevision;
use App\Enums\ViolationType;
use App\Models\Media;
use App\Models\User;
use App\Models\Work;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cambios en las fichas de la comunidad (Work, Author, Tag) y en sus imágenes.
 *
 * Los cambios se aplican SIEMPRE al momento, sea quien sea:
 * - editor        → la ficha queda pending (aviso «sin moderar») y deja un ticket pendiente
 * - administrador → la ficha queda verified y se cierran sus tickets pendientes
 *
 * Aceptar un ticket acepta todos los pendientes de la ficha: lo que se revisa es su estado actual.
 */
class RevisionService
{
    /** Importación por CSV en curso (inBatch): sus tickets comparten este valor */
    private ?string $batch = null;

    /**
     * Varias altas que se revisan como un solo ticket (importación por CSV): sus tickets comparten `batch`.
     * La lista del backoffice los enseña en una fila y se aceptan todos a la vez (approveBatch).
     */
    public function inBatch(string $batch, Closure $callback): mixed
    {
        $previous = $this->batch;
        $this->batch = $batch;

        try {
            return $callback();
        } finally {
            $this->batch = $previous;
        }
    }

    /** @return int Tickets aceptados ahora (0 si ya estaban todos resueltos) */
    public function approveBatch(string $batch, User $admin): int
    {
        return EntityRevision::query()->pending()->where('batch', $batch)->orderBy('id')->get()
            ->filter(fn(EntityRevision $revision) => $this->approve($revision, $admin))
            ->count();
    }

    /**
     * Ejecuta $changes y deja UN solo ticket con todo lo que ha cambiado (campos, relaciones e imagen).
     *
     * $changes recibe la ficha, ya bloqueada y recién leída. Debe hacer lo de la imagen al final:
     * los archivos no se deshacen si la transacción falla.
     *
     * @template T of Model&Moderated
     * @param T $entity Al crear, un modelo nuevo sin guardar
     * @param Closure(T): mixed $changes
     * @return T
     */
    public function record(Model&Moderated $entity, RevisionAction $action, Closure $changes): Model
    {
        return DB::transaction(function () use ($entity, $action, $changes) {
            $before = [];

            if ($entity->exists) {
                $this->lock($entity);
                $before = $entity->revisionState();
            }

            // Las imágenes no tienen papelera: su copia es lo único que quedará para enseñar el ticket
            $snapshot = $action === RevisionAction::Delete && $entity instanceof Media ? $entity->snapshot() : null;

            EntityRevision::withoutRecording(fn() => $changes($entity));

            if ($action === RevisionAction::Delete) {
                // Antes de cerrar los tickets: un administrador que descarta una ficha aún sin aprobar
                $creator = $this->unapprovedCreator($entity);
                $this->closeIfAdmin($entity);

                if ($creator) {
                    app(StrikeService::class)->record($creator, ViolationType::DiscardedEntry);
                }

                $this->ticket($entity, $action, $snapshot ? ['image' => ['old' => $snapshot, 'new' => null]] : []);

                return $entity;
            }

            $entity->refresh();
            $diff = EntityRevision::compare($before, $entity->revisionState());

            if ($diff === [] && $action === RevisionAction::Update) {
                // Guardar sin cambiar nada no genera ticket. Un administrador sí da la ficha por revisada
                if ($admin = $this->admin()) {
                    $this->verify($entity, $admin);
                }

                return $entity;
            }

            $this->updateStatus($entity, $diff);
            $this->ticket($entity, $action, $diff);

            return $entity;
        });
    }

    /**
     * Crea una obra importada de una API con sus autores y etiquetas nuevos, y deja UN solo ticket:
     * el de la obra, que ya lista sus autores y etiquetas.
     *
     * $create recibe la obra sin guardar, la rellena y devuelve las fichas que ha CREADO (no las reutilizadas).
     * Se ejecuta sin registro, así que esas fichas no tienen ticket propio: quedan «sin moderar» y
     * aceptar el ticket de la obra las verifica (importedWith). Un administrador las deja ya verificadas.
     *
     * @param Closure(Work): array<Model&Moderated> $create
     */
    public function import(Closure $create): Work
    {
        return DB::transaction(function () use ($create) {
            $created = [];

            $work = $this->record(new Work, RevisionAction::Create, function (Work $work) use ($create, &$created) {
                $created = $create($work);
            });

            if ($admin = $this->admin()) {
                foreach ($created as $entity) {
                    $this->verify($entity, $admin);
                }
            }

            return $work;
        });
    }

    /**
     * Guarda el ticket. Si quien edita ya tiene uno pendiente de esta ficha, se amplía ese
     * (con los valores `old` originales): crear y seguir editando es un solo ticket de creación.
     *
     * Lo usa también Revisionable para los cambios que no pasan por record().
     */
    public function ticket(Model $entity, RevisionAction $action, array $diff): EntityRevision
    {
        $user = auth()->user();
        $pending = $user !== null && ! $user->isAdmin();

        if ($pending && $action === RevisionAction::Update && ($open = $this->openTicketOf($user, $entity))) {
            $open->update(['changes' => EntityRevision::merge($open->diff(), $diff)]);
            AnalyzeRevision::dispatch($open->id)->afterCommit();

            return $open;
        }

        $revision = new EntityRevision([
            'action'      => $action,
            'changes'     => $diff,
            'status'      => $pending ? RevisionStatus::Pending : RevisionStatus::Approved,
            'source'      => match (true) {
                $user === null => RevisionSource::System,
                $pending       => RevisionSource::User,
                default        => RevisionSource::Moderator,
            },
            'user_id'     => $user?->id,
            'reviewed_by' => $pending ? null : $user?->id,
            'reviewed_at' => $pending ? null : now(),
            'batch'       => $this->batch,
        ]);

        $revision->forceFill([
            'revisable_type' => $entity->getMorphClass(),
            'revisable_id'   => $entity->getKey(),
        ])->save();

        if ($pending) {
            AnalyzeRevision::dispatch($revision->id)->afterCommit();
        }

        return $revision;
    }

    /** @return bool false si otro administrador ya lo había resuelto */
    public function approve(EntityRevision $revision, User $admin): bool
    {
        return DB::transaction(function () use ($revision, $admin) {
            // Primero la ficha y luego el ticket, como en record(): mismo orden, sin bloqueos cruzados
            $entity = $this->entityOf($revision);
            $locked = EntityRevision::whereKey($revision->id)->lockForUpdate()->first();

            if (! $locked?->isPending()) {
                return false;
            }

            // Aceptar un borrado no dice nada del contenido: la ficha de la papelera no se verifica
            $entity && ! $this->isTrashed($entity)
                ? $this->verify($entity, $admin)
                : $this->close($this->ticketsOf($revision->revisable_type, $revision->revisable_id), $admin);

            // Obra importada: su ticket es también el de los autores y etiquetas que se crearon con ella
            if ($entity instanceof Work && $revision->action === RevisionAction::Create) {
                $this->importedWith($entity)->each(fn(Model&Moderated $created) => $this->verify($created, $admin));
            }

            return true;
        });
    }

    /**
     * Saca de la papelera la ficha de un ticket de borrado (pendiente o ya aceptado, mientras no se purgue).
     * Si le quedan otros cambios sin revisar, sigue con el aviso; si no, queda verificada.
     *
     * @return bool false si no es un borrado o la ficha ya no está en la papelera
     */
    public function restore(EntityRevision $revision, User $admin): bool
    {
        if ($revision->action !== RevisionAction::Delete) {
            return false;
        }

        return DB::transaction(function () use ($revision, $admin) {
            $entity = $this->entityOf($revision);

            if (! $entity || ! $this->isTrashed($entity)) {
                return false;
            }

            EntityRevision::withoutRecording(fn() => $entity->restore());

            $pending = $this->ticketsOf($revision->revisable_type, $revision->revisable_id);
            $this->close((clone $pending)->where('action', RevisionAction::Delete), $admin);

            if ($pending->doesntExist()) {
                $this->verify($entity, $admin);
            }

            $this->ticket($entity, RevisionAction::Restore, [])->update(['reverts_id' => $revision->id]);

            return true;
        });
    }

    // --- Estado ---

    private function admin(): ?User
    {
        $user = auth()->user();

        return $user?->isAdmin() ? $user : null;
    }

    /** Admin: todo queda revisado. Editor: ficha pendiente y, si ha cambiado la imagen, la imagen también. */
    private function updateStatus(Model&Moderated $entity, array $diff): void
    {
        if ($admin = $this->admin()) {
            $this->verify($entity, $admin);
            return;
        }

        // Sin usuario (comandos): no se toca el estado
        if (auth()->guest()) {
            return;
        }

        EntityRevision::withoutRecording(function () use ($entity, $diff) {
            $entity->markAsPending();

            if (array_key_exists($entity->revisionImage() ?? '', $diff)) {
                $this->imageOf($entity)?->markAsPending();
            }
        });
    }

    /** Verifica la ficha y su imagen, y cierra los tickets pendientes de las dos. */
    private function verify(Model&Moderated $entity, User $admin): void
    {
        EntityRevision::withoutRecording(fn() => $entity->isVerified() || $entity->markAsVerified());
        $this->close($this->ticketsOf($entity->getMorphClass(), $entity->getKey()), $admin);

        if ($image = $this->imageOf($entity)) {
            $this->verify($image, $admin);
        }
    }

    /**
     * Quien creó una ficha cuyo ticket de creación sigue pendiente (nunca se aprobó), si la descarta un
     * administrador que no es ese mismo usuario. Las imágenes no cuentan.
     */
    private function unapprovedCreator(Model&Moderated $entity): ?User
    {
        if (! $this->admin() || $entity instanceof Media) {
            return null;
        }

        $creation = $this->ticketsOf($entity->getMorphClass(), $entity->getKey())
            ->where('action', RevisionAction::Create)
            ->whereNotNull('user_id')
            ->latest('id')
            ->first();

        return $creation && $creation->user_id !== auth()->id() ? $creation->user : null;
    }

    private function closeIfAdmin(Model&Moderated $entity): void
    {
        if ($admin = $this->admin()) {
            $this->close($this->ticketsOf($entity->getMorphClass(), $entity->getKey()), $admin);
        }
    }

    private function close(Builder $tickets, User $admin): void
    {
        $tickets->update([
            'status'      => RevisionStatus::Approved,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        // update() masivo: no lanza los eventos del modelo
        EntityRevision::forgetPendingCount();
    }

    // --- Consultas ---

    private function imageOf(Model&Moderated $entity): ?Media
    {
        $collection = $entity->revisionImage();

        return $collection === null ? null : $entity->media()->where('collection_name', $collection)->first();
    }

    /**
     * Autores y etiquetas creados en la misma importación que la obra: siguen «sin moderar» y no tienen
     * ningún ticket propio (import() los crea sin registro). Una ficha que alguien editó después ya tiene
     * el suyo, y se revisa allí.
     */
    private function importedWith(Work $work): Collection
    {
        $ticketless = fn(Builder $query) => $query->unverified()->whereDoesntHave('revisions');

        return $work->authors()->where($ticketless)->get()->toBase()
            ->concat($work->tags()->where($ticketless)->get());
    }

    private function ticketsOf(string $type, int $id): Builder
    {
        return EntityRevision::query()->pending()->where('revisable_type', $type)->where('revisable_id', $id);
    }

    /**
     * El ticket abierto que se amplía. El de una importación no: lo que el editor escriba después
     * (el español) es suyo y se revisa aparte, no junto al texto que llegó de la fuente.
     */
    private function openTicketOf(User $user, Model $entity): ?EntityRevision
    {
        $imported = method_exists($entity, 'externalReferences') && $entity->externalReferences()->exists();

        return $this->ticketsOf($entity->getMorphClass(), $entity->getKey())
            ->byUser($user)
            ->whereIn('action', $imported ? [RevisionAction::Update] : [RevisionAction::Create, RevisionAction::Update])
            ->latest('id')
            ->lockForUpdate()
            ->first();
    }

    private function entityOf(EntityRevision $revision): ?Model
    {
        $entity = $revision->revisable()->first();

        if ($entity) {
            $this->lock($entity);
        }

        return $entity;
    }

    /** Bloquea la fila y vuelve a leerla: dos ediciones a la vez se comparan con lo que hay de verdad. */
    private function lock(Model $entity): void
    {
        $entity->newQueryWithoutScopes()->whereKey($entity->getKey())->lockForUpdate()->value($entity->getKeyName());
        $entity->refresh();
    }

    private function isTrashed(Model $entity): bool
    {
        return method_exists($entity, 'trashed') && $entity->trashed();
    }
}
