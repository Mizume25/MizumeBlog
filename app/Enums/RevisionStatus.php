<?php

namespace App\Enums;

/** pending = sin revisar · approved = revisado · rejected = sin uso (filas antiguas). El cambio ya está aplicado siempre. */
enum RevisionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
