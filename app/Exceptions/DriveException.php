<?php

namespace App\Exceptions;

use App\Enums\DriveError;
use RuntimeException;

/**
 * Error de Google Drive, ya clasificado. No arrastra la excepción original: su petición lleva el token
 * y acabaría en los logs o en failed_jobs.
 */
class DriveException extends RuntimeException
{
    public function __construct(public readonly DriveError $error, int $status = 0)
    {
        parent::__construct("Google Drive: {$error->value}" . ($status ? " ({$status})" : ''));
    }

    public function isTemporary(): bool
    {
        return $this->error === DriveError::Temporary;
    }
}
