<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Fecha de nacimiento real (AAAA-MM-DD) de alguien con la edad mínima para tener cuenta. */
class BirthDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValidDate($value)) {
            $fail(__('auth.birth_date_invalid'));
        } elseif (self::isTooYoung($value)) {
            $fail(self::tooYoungMessage());
        }
    }

    /** Fecha válida, pero sin la edad mínima. NoOverflow: quien nació un 29 de febrero cumple el 1 de marzo, no antes. */
    public static function isTooYoung(mixed $value): bool
    {
        return self::isValidDate($value)
            && $value > today()->subYearsNoOverflow(config('content.minimum_age'))->toDateString();
    }

    public static function tooYoungMessage(): string
    {
        return __('auth.minimum_age', ['age' => config('content.minimum_age')]);
    }

    private static function isValidDate(mixed $value): bool
    {
        // checkdate: rechaza días que no existen, como el 31 de febrero
        return is_string($value)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $date)
            && checkdate((int) $date[2], (int) $date[3], (int) $date[1])
            && $value >= '1900-01-01'
            && $value <= today()->toDateString();
    }
}
