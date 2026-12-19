<?php

namespace App\Enums;

/** Gravedad de una falta: cada una tiene su propio límite en config('strikes.limits') */
enum ViolationSeverity: string
{
    case Light = 'light';
    case Medium = 'medium';
    case Severe = 'severe';

    /** Faltas activas de esta gravedad que provocan el baneo */
    public function limit(): int
    {
        return (int) config("strikes.limits.{$this->value}");
    }

    /** Las leves dan un baneo temporal; las demás, permanente */
    public function isPermanentBan(): bool
    {
        return $this !== self::Light;
    }
}
