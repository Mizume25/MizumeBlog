<?php

namespace App\Http\Controllers\Admin;

use App\DTO\WorkDetails\WorkDetails;
use App\Enums\RevisionAction;
use App\Enums\ViolationType;
use App\Http\Controllers\Concerns\SharesBackofficeContext;
use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Media;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Work;
use App\Services\RevisionService;
use App\Services\StrikeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tickets del backoffice (solo administradores): ver uno, aceptarlo y, si es un borrado, restaurar la ficha.
 *
 * El cambio ya está aplicado: aceptar solo dice «lo he mirado». Para corregirlo se edita la ficha,
 * y al guardar un administrador sus tickets pendientes se cierran solos.
 */
class EntityRevisionController extends Controller
{
    use SharesBackofficeContext;

    /** Campos del diff que guardan ids */
    private const RELATIONS = ['authors' => Author::class, 'tags' => Tag::class, 'works' => Work::class];

    public function show(EntityRevision $revision): Response
    {
        $revision->load(['user:id,uuid,name,email', 'reviewer:id,uuid,name', 'revisable']);
        $entity = $revision->revisable;

        return Inertia::render('panel/backoffice/tickets/show', [
            'ticket' => [
                'id'          => $revision->id,
                'type'        => $revision->revisable_type,
                'name'        => $revision->entityName(),
                'action'      => $revision->action,
                'status'      => $revision->status,
                'source'      => $revision->source,
                'flags'       => $revision->flags,
                'user'        => $revision->user?->only(['id', 'uuid', 'name', 'email']),
                'reviewer'    => $revision->reviewer?->only(['id', 'uuid', 'name']),
                'created_at'  => $revision->created_at?->format('Y-m-d H:i'),
                'reviewed_at' => $revision->reviewed_at?->format('Y-m-d H:i'),
                'changes'     => collect($revision->diff())->map(fn(array $change, string $field) => [
                    'field' => $field,
                    'old'   => $this->readable($field, $change['old']),
                    'new'   => $this->readable($field, $change['new']),
                ])->values(),
                'deleted'     => $revision->entityIsGone(),
                'restorable'  => $revision->action === RevisionAction::Delete && $entity !== null && $revision->entityIsGone(),
                // El ticket de creación de una obra con referencia externa es su importación
                'imported_from' => $revision->action === RevisionAction::Create && $entity instanceof Work
                    ? $entity->externalReference?->source->label()
                    : null,
                'image_url'   => match (true) {
                    $entity instanceof Media => $entity->original_url,
                    default                  => $entity?->cover_url ?? $entity?->profile_url,
                },
                'edit_url'    => $revision->entityIsGone() ? null : $this->editUrl($entity),
                // Parte de una importación por CSV: se vuelve a ella
                'batch'       => $revision->batch,
            ],
            // Aceptar uno los cierra todos: se avisa de cuántos más hay
            'others' => EntityRevision::query()->pending()->whereKeyNot($revision->id)
                ->where('revisable_type', $revision->revisable_type)
                ->where('revisable_id', $revision->revisable_id)
                ->count(),
            'recent' => $revision->user_id === null ? [] : EntityRevision::query()
                ->where('user_id', $revision->user_id)
                ->whereKeyNot($revision->id)
                ->with('revisable')
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn(EntityRevision $recent) => [
                    'id'         => $recent->id,
                    'type'       => $recent->revisable_type,
                    'name'       => $recent->entityName(),
                    'action'     => $recent->action,
                    'status'     => $recent->status,
                    'created_at' => $recent->created_at?->format('Y-m-d H:i'),
                ]),
            ...$this->context(),
        ]);
    }

    /**
     * Importación por CSV: un solo ticket con una obra por fila. Se acepta entera (approveBatch)
     * o se abre cada obra en su ficha.
     */
    public function batch(string $batch): Response
    {
        $tickets = EntityRevision::query()->where('batch', $batch)
            ->with(['user:id,uuid,name,email', 'revisable'])
            ->orderBy('id')
            ->get();

        abort_if($tickets->isEmpty(), 404);

        $first = $tickets->first();

        return Inertia::render('panel/backoffice/tickets/batch', [
            'batch' => [
                'id'         => $batch,
                ...EntityRevision::batchSummaries([$batch])->get($batch),
                'user'       => $first->user?->only(['id', 'uuid', 'name', 'email']),
                'created_at' => $first->created_at?->format('Y-m-d H:i'),
            ],
            'tickets' => $tickets->map(fn(EntityRevision $revision) => [
                'id'         => $revision->id,
                'type'       => $revision->revisable_type,
                'name'       => $revision->entityName(),
                'action'     => $revision->action,
                'status'     => $revision->status,
                'source'     => $revision->source,
                'fields'     => $revision->changedFields(),
                'flagged'    => $revision->isFlagged(),
                'user'       => $revision->user?->only(['name', 'email']),
                'created_at' => $revision->created_at?->format('Y-m-d H:i'),
                'batch'      => null,
            ]),
            ...$this->context(),
        ]);
    }

    public function approveBatch(Request $request, string $batch, RevisionService $revisions): RedirectResponse
    {
        $count = $revisions->approveBatch($batch, $request->user());

        return $count > 0
            ? back()->with('success', trans_choice('entities.tickets.batch_approved', $count, ['count' => $count]))
            : back()->with('error', __('entities.tickets.not_pending'));
    }

    public function approve(Request $request, EntityRevision $revision, RevisionService $revisions): RedirectResponse
    {
        return $revisions->approve($revision, $request->user())
            ? back()->with('success', __('entities.tickets.approved', ['name' => $revision->entityName()]))
            : back()->with('error', __('entities.tickets.not_pending'));
    }

    public function restore(Request $request, EntityRevision $revision, RevisionService $revisions, StrikeService $strikes): RedirectResponse
    {
        if (! $revisions->restore($revision, $request->user())) {
            return back()->with('error', __('entities.tickets.not_restorable'));
        }

        // Quien borró lo que había que restaurar: vandalismo
        if ($revision->user) {
            $strikes->record($revision->user, ViolationType::Vandalism);
        }

        return back()->with('success', __('entities.tickets.restored', ['name' => $revision->entityName()]));
    }

    /** Valor del diff listo para leer: ids → nombres, imagen → su nombre */
    private function readable(string $field, mixed $value): string|array|null
    {
        if ($value === null) {
            return null;
        }

        // Listas JSON (works.synonyms): «Shingeki no Kyojin · SnK», no el JSON
        if ($field === 'synonyms') {
            return implode(' · ', is_string($value) ? (json_decode($value, true) ?: []) : (array) $value);
        }

        // works.details: «Temporadas: 4 · Estado: Terminada»
        if ($field === 'details') {
            $names = __('entities.works.fields');

            return collect(is_string($value) ? json_decode($value, true) : $value)
                ->map(fn($detail, string $key) => Str::ucfirst($names["details.{$key}"] ?? $key) . ': '
                    . ($key === WorkDetails::STATE ? __("entities.works.states.{$detail}") : $detail))
                ->implode(' · ');
        }

        // works.links: «Wikipedia (https://…)». Texto, no un enlace: el administrador ve adónde lleva
        if ($field === 'links') {
            return collect(is_string($value) ? json_decode($value, true) : $value)
                ->map(fn($link) => "{$link['label']} ({$link['url']})")
                ->implode(' · ');
        }

        // La serie de una obra, o el universo de una serie
        if (in_array($field, ['series_id', 'parent_id'], true)) {
            return Series::withTrashed()->find($value)?->name ?? "#{$value}";
        }

        if (isset(self::RELATIONS[$field])) {
            $ids = Arr::wrap($value);
            $found = self::RELATIONS[$field]::withTrashed()->findMany($ids)->keyBy('id');

            return array_map(fn($id) => $found->get($id)?->revisionName() ?? "#{$id}", $ids);
        }

        if (is_array($value)) {
            return implode(' · ', array_filter([$value['name'] ?? null, $value['credit']['artist'] ?? null]));
        }

        return (string) $value;
    }

    private function editUrl(Work|Author|Tag|Series|Media $entity): string
    {
        return match (true) {
            $entity instanceof Work   => route('panel.works.edit', $entity),
            $entity instanceof Author => route('panel.authors.edit', $entity),
            $entity instanceof Media  => route('panel.media.edit', $entity),
            $entity instanceof Series => route('panel.series.edit', $entity),
            // Las etiquetas se editan en su lista
            default                   => route('panel.tags.manage', ['search' => $entity->name]),
        };
    }
}
