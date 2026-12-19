<?php

namespace App\Models\Concerns;

use Blaspsoft\Blasp\Core\Result;

/**
 * Detecta palabras malsonantes con Blasp, en español e inglés a la vez.
 *
 * Sustituye al trait Blaspable de la librería, que solo admite un idioma y no permite
 * palabras permitidas por modelo. Palabras permitidas: config('blasp.comments.allow').
 *
 * - profanity(): para rechazar un texto antes de guardarlo (CommentsController).
 * - censor(): para tapar lo ya guardado (comando comments:censor).
 */
trait CensorsProfanity
{
    /** Sustituye a los asteriscos que no son una letra tapada mientras se comprueba el texto (uso privado de Unicode) */
    private const ASTERISK = "\u{E000}";

    /**
     * Palabras malsonantes del texto, tal como están escritas y sin repetir. Vacío = se puede publicar.
     *
     * @return string[]
     */
    public static function profanity(string $text): array
    {
        return self::checkProfanity($text)->words()
            ->map(fn($word) => trim(str_replace(self::ASTERISK, '*', $word->text)))
            ->unique(fn(string $word) => mb_strtolower($word))
            ->values()
            ->all();
    }

    /**
     * Texto censurado y número de palabras tapadas.
     *
     * @return array{0: string, 1: int}
     */
    public static function censor(string $text): array
    {
        $result = self::checkProfanity($text);

        return [str_replace(self::ASTERISK, '*', $result->clean()), $result->count()];
    }

    /**
     * Para la librería un * vale por cualquier letra: así detecta «m*erda», pero también marcaría
     * **negritas** y lo ya censurado. Solo se dejan los que van entre dos letras.
     */
    private static function checkProfanity(string $text): Result
    {
        $plain = preg_replace_callback(
            '/(?<![\pL*])\*+|\*+(?![\pL*])/u',
            fn(array $match) => str_repeat(self::ASTERISK, strlen($match[0])),
            $text
        ) ?? $text;

        return app('blasp')->newPendingCheck()
            ->in(...config('blasp.comments.languages'))
            ->allow(...config('blasp.comments.allow'))
            ->check($plain);
    }
}
