<?php

namespace App\Http\Requests\Store;

use App\Enums\ReportReason;
use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reportar un post (Public\ReportController::store): moderación de la comunidad.
 *
 * Solo usuarios verificados (auth + verified en la ruta), nunca sobre un post propio, y un solo
 * reporte abierto por usuario y post. Las imágenes, si se marcan, son de la galería de ese post.
 * Los límites deben coincidir con ReportSchema (resources/js/types/schemas.ts).
 */
class StoreReport extends FormRequest
{
    public const MESSAGE_MIN = 10;
    public const MESSAGE_MAX = 2000;
    public const MEDIA_MAX = 50;

    public function authorize(): bool
    {
        return ! $this->reportedPost()->isOwnedBy($this->user());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $post = $this->reportedPost();

        return [
            'reason'  => ['required', Rule::enum(ReportReason::class)],
            'message' => ['required', 'string', 'min:' . self::MESSAGE_MIN, 'max:' . self::MESSAGE_MAX],
            'media'   => ['nullable', 'array', 'max:' . self::MEDIA_MAX],
            'media.*' => [
                'integer',
                'distinct',
                Rule::exists('media', 'id')
                    ->where('model_type', $post->getMorphClass())
                    ->where('model_id', $post->id)
                    ->where('collection_name', 'gallery'),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->reportedPost()->reports()->pending()->where('reports.user_id', $this->user()->id)->exists()) {
                    $validator->errors()->add('reason', __('entities.reports.duplicate'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'reason'  => __('entities.reports.fields.reason'),
            'message' => __('entities.reports.fields.message'),
            'media'   => __('entities.reports.fields.media'),
            'media.*' => __('entities.reports.fields.media'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['message' => trim((string) $this->message)]);
    }

    private function reportedPost(): Post
    {
        return $this->route('post');
    }
}
