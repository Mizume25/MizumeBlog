<?php

namespace App\Models\Concerns;

/**
 * Tapa con asteriscos las palabras malsonantes al guardar (Blasp), en español e inglés a la vez.
 *
 * Sustituye al trait Blaspable de la librería, que solo admite un idioma y no permite
 * palabras permitidas por modelo. Campos: propiedad $censored del modelo.
 * Palabras permitidas: config('blasp.comments.allow').
 *
 * El texto original se pierde a propósito: no se guarda en ningún sitio.
 */
trait CensorsProfanity
{
    /** Palabras tapadas en el último guardado */
    private int $censoredWords = 0;

    public static function bootCensorsProfanity(): void
    {
        static::saving(fn(self $model) => $model->censorDirtyAttributes());
    }

    public function censoredWords(): int
    {
        return $this->censoredWords;
    }

    /** Sustituye a los asteriscos que no son una letra tapada mientras se comprueba el texto (uso privado de Unicode) */
    private const ASTERISK = "\u{E000}";

    /**
     * Texto censurado y número de palabras tapadas.
     *
     * Para la librería un * vale por cualquier letra: así detecta «m*erda», pero también taparía
     * **negritas** y lo ya censurado al volver a guardarlo. Solo se dejan los que van entre dos letras.
     *
     * @return array{0: string, 1: int}
     */
    public static function censor(string $text): array
    {
        $plain = preg_replace_callback(
            '/(?<![\pL*])\*+|\*+(?![\pL*])/u',
            fn(array $match) => str_repeat(self::ASTERISK, strlen($match[0])),
            $text
        ) ?? $text;

        $result = app('blasp')->newPendingCheck()
            ->in(...config('blasp.comments.languages'))
            ->allow(...config('blasp.comments.allow'))
            ->check($plain);

        return [str_replace(self::ASTERISK, '*', $result->clean()), $result->count()];
    }

    private function censorDirtyAttributes(): void
    {
        $this->censoredWords = 0;

        foreach ($this->censored ?? [] as $attribute) {
            $text = $this->getAttribute($attribute);

            if (! $this->isDirty($attribute) || ! is_string($text)) {
                continue;
            }

            [$clean, $count] = self::censor($text);

            $this->setAttribute($attribute, $clean);
            $this->censoredWords += $count;
        }
    }
}
