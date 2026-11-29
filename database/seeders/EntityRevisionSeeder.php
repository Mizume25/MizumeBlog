<?php

namespace Database\Seeders;

use App\Enums\RevisionAction;
use App\Enums\RevisionSource;
use App\Enums\RevisionStatus;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Propuestas de cambio de prueba para maquetar la cola de moderación (entity_revisions).
 *
 * Una revisión por work, con el diff construido a partir de sus valores actuales (old = lo que hay en la BD).
 * Los escenarios se reparten en orden entre los works y mezclan los tres estados:
 *   pending  → en la cola, sin revisor
 *   approved → revisada por un admin/editor
 *   rejected → revisada, con review_note
 *
 * Solo inserta en entity_revisions: NO aplica los cambios a los works (es material de maquetación).
 *
 * php artisan db:seed --class=EntityRevisionSeeder
 */
class EntityRevisionSeeder extends Seeder
{
    public function run(): void
    {
        $proposers = User::where('role', 'user')->pluck('id');
        $reviewers = User::whereIn('role', ['admin', 'editor'])->pluck('id');

        if ($proposers->isEmpty() || $reviewers->isEmpty()) {
            $this->command?->warn('Faltan usuarios con rol user o admin/editor: no se crean revisiones.');
            return;
        }

        $scenarios = $this->scenarios();

        Work::with('authors:id', 'tags:id')->orderBy('id')->get()
            ->each(function (Work $work, int $i) use ($scenarios, $proposers, $reviewers) {
                $scenario = $scenarios[$i % count($scenarios)];
                [$changes, $flags] = $scenario['build']($work);

                $status = $scenario['status'];
                $reviewed = $status !== RevisionStatus::Pending;
                // Escalonadas en el tiempo: la cola se ordena de la más antigua a la más reciente
                $createdAt = now()->subDays(10 - $i)->subHours(random_int(0, 12));

                $revision = new EntityRevision();
                $revision->revisable()->associate($work);
                $revision->forceFill([
                    'action'      => RevisionAction::Update,
                    'changes'     => $changes,
                    'reason'      => $scenario['reason'],
                    'status'      => $status,
                    'source'      => RevisionSource::User,
                    'flags'       => $flags ?: null,
                    'user_id'     => $proposers->random(),
                    'reviewed_by' => $reviewed ? $reviewers->random() : null,
                    'reviewed_at' => $reviewed ? $createdAt->copy()->addHours(random_int(2, 30)) : null,
                    'review_note' => $scenario['note'] ?? null,
                    'created_at'  => $createdAt,
                    'updated_at'  => $createdAt,
                ])->save();
            });
    }

    /**
     * Escenarios de propuesta: cada uno devuelve [changes, flags] a partir del work.
     *
     * @return array<int, array{status: RevisionStatus, reason: string, note?: string, build: \Closure}>
     */
    private function scenarios(): array
    {
        return [
            // Ampliar la sinopsis: caso limpio, sin alertas
            [
                'status' => RevisionStatus::Pending,
                'reason' => 'La sinopsis estaba incompleta: añado el planteamiento del segundo arco.',
                'build'  => fn(Work $w) => [[
                    'sinopsi.es' => $this->diff($es = $w->getTranslation('sinopsi', 'es', false), $es . ' ' . fake()->paragraph(3)),
                ], []],
            ],
            // Cambiar la abreviatura
            [
                'status' => RevisionStatus::Pending,
                'reason' => 'La abreviatura oficial en inglés es otra.',
                'build'  => fn(Work $w) => [[
                    'abbreviation' => $this->diff($w->abbreviation, Str::upper(Str::random(4))),
                ], []],
            ],
            // Recortar la sinopsis más de un 30 %: alerta de reducción de texto
            [
                'status' => RevisionStatus::Pending,
                'reason' => 'Resumo la sinopsis, era demasiado larga.',
                'build'  => function (Work $w) {
                    $old = (string) $w->getTranslation('sinopsi', 'es', false);
                    $new = Str::limit($old, (int) (mb_strlen($old) * 0.4), '.');

                    return [
                        ['sinopsi.es' => $this->diff($old, $new)],
                        ['text_reduction' => ['field' => 'sinopsi.es', 'old_length' => mb_strlen($old), 'new_length' => mb_strlen($new)]],
                    ];
                },
            ],
            // Quitar un autor: cambio estructural, siempre revisión humana
            [
                'status' => RevisionStatus::Pending,
                'reason' => 'Este autor solo hizo la ilustración de portada, no es autor de la obra.',
                'build'  => function (Work $w) {
                    $old = $w->authors->pluck('id')->sort()->values()->all();
                    $new = count($old) > 1 ? array_slice($old, 1) : $old;

                    return [
                        ['authors' => $this->diff($old, $new)],
                        ['structural' => ['field' => 'authors']],
                    ];
                },
            ],
            // Añadir una tag: aprobada por un moderador
            [
                'status' => RevisionStatus::Approved,
                'reason' => 'Falta una etiqueta del género principal.',
                'build'  => function (Work $w) {
                    $old = $w->tags->pluck('id')->sort()->values()->all();
                    $extra = Tag::whereNotIn('id', $old)->inRandomOrder()->value('id');
                    $new = collect($old)->push($extra)->filter()->sort()->values()->all();

                    return [['tags' => $this->diff($old, $new)], []];
                },
            ],
            // Opinión en la sinopsis: desvío de neutralidad, rechazada
            [
                'status' => RevisionStatus::Rejected,
                'reason' => 'Mejoro la sinopsis en inglés.',
                'note'   => 'La sinopsis debe ser neutra; las opiniones van en un post.',
                'build'  => fn(Work $w) => [
                    ['sinopsi.en' => $this->diff($en = $w->getTranslation('sinopsi', 'en', false), $en . ' I loved it, best work ever!')],
                    ['neutrality' => ['field' => 'sinopsi.en', 'matches' => ['I loved it', 'best']]],
                ],
            ],
            // Corregir el título en inglés: estructural, pero aprobada
            [
                'status' => RevisionStatus::Approved,
                'reason' => 'El título oficial de la edición en inglés es distinto.',
                'note'   => 'Comprobado con la edición oficial.',
                'build'  => fn(Work $w) => [
                    ['title.en' => $this->diff($w->getTranslation('title', 'en', false), Str::title(fake()->words(3, true)))],
                    ['structural' => ['field' => 'title.en']],
                ],
            ],
            // Vaciar la abreviatura: campo vaciado, rechazada
            [
                'status' => RevisionStatus::Rejected,
                'reason' => 'La abreviatura no se usa.',
                'note'   => 'La abreviatura sí es de uso común; se mantiene.',
                'build'  => fn(Work $w) => [
                    ['abbreviation' => $this->diff($w->abbreviation, null)],
                    ['field_cleared' => ['field' => 'abbreviation']],
                ],
            ],
            // Añadir un autor
            [
                'status' => RevisionStatus::Pending,
                'reason' => 'Falta el coautor, aparece en los créditos del primer volumen.',
                'build'  => function (Work $w) {
                    $old = $w->authors->pluck('id')->sort()->values()->all();
                    $extra = Author::whereNotIn('id', $old)->inRandomOrder()->value('id');
                    $new = collect($old)->push($extra)->filter()->sort()->values()->all();

                    return [['authors' => $this->diff($old, $new)], []];
                },
            ],
            // Traducir la sinopsis al inglés (o mejorarla si ya existe)
            [
                'status' => RevisionStatus::Approved,
                'reason' => 'Añado la sinopsis en inglés.',
                'build'  => fn(Work $w) => [[
                    'sinopsi.en' => $this->diff($w->getTranslation('sinopsi', 'en', false) ?: null, fake()->paragraph(4)),
                ], []],
            ],
        ];
    }

    private function diff(mixed $old, mixed $new): array
    {
        return ['old' => $old === '' ? null : $old, 'new' => $new];
    }
}
