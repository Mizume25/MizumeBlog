<?php

namespace App\Enums;

/** Qué hizo el usuario (violation_logs.action). La gravedad sale del tipo. */
enum ViolationType: string
{
    // Leves
    case CommentProfanity = 'comment_profanity';
    case RateLimit = 'rate_limit';
    case ReportMinor = 'report_minor';
    case DiscardedEntry = 'discarded_entry';
    /** No corregir en plazo lo pedido tras un reporte (ReportService) */
    case ReportIgnored = 'report_ignored';

    // Medias
    case ApiAbuse = 'api_abuse';
    case Spam = 'spam';
    case Copyright = 'copyright';
    case Vandalism = 'vandalism';
    case UnauthorizedAccess = 'unauthorized_access';

    // Severas
    case OffensiveContent = 'offensive_content';

    public function severity(): ViolationSeverity
    {
        return match ($this) {
            self::CommentProfanity, self::RateLimit, self::ReportMinor, self::DiscardedEntry, self::ReportIgnored => ViolationSeverity::Light,
            self::ApiAbuse, self::Spam, self::Copyright, self::Vandalism, self::UnauthorizedAccess => ViolationSeverity::Medium,
            self::OffensiveContent => ViolationSeverity::Severe,
        };
    }

    /** Decisión de un administrador sobre un post: sin cooldown, pero una sola falta por post */
    public function isPostModeration(): bool
    {
        return in_array($this, [self::ReportMinor, self::Spam, self::OffensiveContent, self::Copyright], true);
    }
}
