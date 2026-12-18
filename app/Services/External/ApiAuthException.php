<?php

namespace App\Services\External;

use RuntimeException;

/**
 * La API rechaza nuestra clave (401) o le falta un permiso (403): caducada, anulada o mal configurada.
 * No se arregla reintentando: hay que crear otra en el servicio y ponerla en .env.
 */
class ApiAuthException extends RuntimeException {}
