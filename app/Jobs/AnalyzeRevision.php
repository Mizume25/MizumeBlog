<?php

namespace App\Jobs;

use App\Models\EntityRevision;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rellena `flags` de un ticket pendiente, para que el administrador mire antes lo sospechoso.
 * Solo avisa: el cambio ya está aplicado y ningún aviso lo deshace.
 *
 * Único hasta empezar (y no hasta terminar): si el ticket se amplía mientras se analiza, se repite.
 */
class AnalyzeRevision implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /** Porcentaje de texto perdido a partir del cual se avisa */
    private const TEXT_LOSS = 0.3;
    /** Textos más cortos no cuentan: corregir una errata ya sería un 30 % */
    private const TEXT_MIN = 50;
    /** Ráfaga: tantos tickets del mismo usuario en estos minutos */
    private const BURST_TICKETS = 8;
    private const BURST_MINUTES = 30;

    public int $tries = 3;
    public int $uniqueFor = 600;

    public function __construct(public int $revisionId) {}

    public function uniqueId(): string
    {
        return (string) $this->revisionId;
    }

    public function handle(): void
    {
        $revision = EntityRevision::with('user')->find($this->revisionId);

        // Resuelto mientras esperaba en la cola
        if (! $revision?->isPending()) {
            return;
        }

        $flags = [...$this->textFlags($revision->diff()), ...$this->burst($revision)];

        $revision->update(['flags' => $flags ?: null]);
    }

    /** Campos vaciados y textos que pierden más del 30 % */
    private function textFlags(array $diff): array
    {
        $flags = [];

        foreach ($diff as $field => ['old' => $old, 'new' => $new]) {
            if (blank($old)) {
                continue;
            }

            if (blank($new)) {
                $flags['field_cleared']['fields'][] = $field;
                continue;
            }

            if (! is_string($old) || ! is_string($new)) {
                continue;
            }

            [$before, $after] = [mb_strlen($old), mb_strlen($new)];

            if ($before >= self::TEXT_MIN && $after < $before * (1 - self::TEXT_LOSS)) {
                $flags['text_reduction']['fields'][] = $field;
            }
        }

        return $flags;
    }

    private function burst(EntityRevision $revision): array
    {
        if (! $revision->user) {
            return [];
        }

        $count = EntityRevision::recentBy($revision->user, self::BURST_MINUTES)->count();

        return $count >= self::BURST_TICKETS ? ['burst' => ['count' => $count, 'minutes' => self::BURST_MINUTES]] : [];
    }
}
