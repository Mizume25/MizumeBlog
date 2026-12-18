<?php

namespace App\Services\External;

use RuntimeException;

/**
 * La API nos pide esperar (429), o lo decidimos nosotros: tope diario alcanzado o turno ocupado.
 * Mientras dure, nadie en la web vuelve a llamarla (ApiSource::waitTurn).
 */
class ApiRateLimitedException extends RuntimeException
{
    public function __construct(string $message, public readonly int $retryAfter)
    {
        parent::__construct($message);
    }
}
