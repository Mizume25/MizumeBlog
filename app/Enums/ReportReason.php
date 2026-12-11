<?php

namespace App\Enums;

/**
 * Motivo de un reporte: incumplir las normas de la comunidad.
 * Que el contenido sea de otra persona NO es un reporte: es una reclamación (Claim).
 */
enum ReportReason: string
{
    case Spoiler = 'spoiler';
    case Offensive = 'offensive';
    case Spam = 'spam';
    case Misinformation = 'misinformation';
    case Other = 'other';
}
