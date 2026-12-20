<?php

namespace App\DTO\WorkLink;

/** Enlace de una obra (works.links): Wikipedia o su página oficial. Siempre https */
final readonly class WorkLink
{
    /** Por obra */
    public const int MAX = 5;
    public const int LABEL_MAX = 60;
    public const int URL_MAX = 500;

    public function __construct(
        public string $label,
        public string $url,
    ) {}

    /** null si le falta algo o no es https: nunca se guarda ni se pinta un enlace «javascript:» */
    public static function from(mixed $link): ?self
    {
        if ($link instanceof self) {
            return $link;
        }

        $label = is_array($link) && is_string($link['label'] ?? null) ? trim($link['label']) : '';
        $url = is_array($link) && is_string($link['url'] ?? null) ? trim($link['url']) : '';

        return $label !== '' && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https' && filled(parse_url($url, PHP_URL_HOST))
            ? new self($label, $url)
            : null;
    }
}
