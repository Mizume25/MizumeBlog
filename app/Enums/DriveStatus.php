<?php

namespace App\Enums;

enum DriveStatus: string
{
    case Connected = 'connected';
    /** Copia en marcha */
    case Running = 'running';
    /** El usuario retiró el permiso o caducó: hay que reconectar */
    case Expired = 'expired';
}
