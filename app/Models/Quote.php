<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cita: texto libre, NO ligada a works (puede ser de cualquier obra, esté o no en el catálogo).
 * quote es traducible ({es, en}); obra y autor se escriben a mano.
 */
class Quote extends Model
{
    use HasLocalizedTranslations;

    public const QUOTE_MIN = 5;
    public const QUOTE_MAX = 1000;
    public const SOURCE_MIN = 2;
    public const SOURCE_MAX = 150;

    protected $fillable = [
        'quote',
        'source_title',
        'source_author',
    ];

    public array $translatable = ['quote'];

    /** Usuario que la añadió */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Una cita al azar, o null si no hay ninguna */
    public static function random(): ?self
    {
        return static::query()->inRandomOrder()->first();
    }
}
