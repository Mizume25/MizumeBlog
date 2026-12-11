<?php

namespace App\Http\Requests\Store;

use App\Models\Claim;
use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Enviar una reclamación sobre un post (Public\ClaimController::store). El post va en `post_id`.
 *
 * Abierta a invitados: quien reclama no necesita cuenta. Si tiene sesión, el email es el de su cuenta
 * (no se puede cambiar), así Claim::booted puede saltarse la verificación cuando ya está verificado.
 * Las imágenes reclamadas solo pueden ser de la galería de ese post.
 * Los límites deben coincidir con ClaimSchema (resources/js/types/schemas.ts).
 */
class StoreClaim extends FormRequest
{
    public const NAME_MIN = 2;
    public const NAME_MAX = 150;
    public const MESSAGE_MIN = 30;
    public const MESSAGE_MAX = 5000;
    public const PROOFS_MAX = 5;
    public const URL_MAX = 255;
    public const MEDIA_MAX = 50;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Solo artículos publicados; las imágenes se comprueban contra ese post
        $postId = (int) $this->input('post_id');

        return [
            'post_id'  => ['required', 'integer', Rule::exists('posts', 'id')->where(fn($q) => $q->whereIn('id', Post::claimable()->select('id')))],
            'name'     => ['required', 'string', 'min:' . self::NAME_MIN, 'max:' . self::NAME_MAX],
            'email'    => ['required', 'string', 'email:rfc', 'max:255'],
            'message'  => ['required', 'string', 'min:' . self::MESSAGE_MIN, 'max:' . self::MESSAGE_MAX],
            'proofs'   => ['required', 'array', 'min:1', 'max:' . self::PROOFS_MAX],
            'proofs.*' => ['required', 'string', 'url:http,https', 'max:' . self::URL_MAX, 'distinct'],
            'media'    => ['nullable', 'array', 'max:' . self::MEDIA_MAX],
            'media.*'  => [
                'integer',
                'distinct',
                Rule::exists('media', 'id')
                    ->where('model_type', (new Post)->getMorphClass())
                    ->where('model_id', $postId)
                    ->where('collection_name', 'gallery'),
            ],
        ];
    }

    /** Una sola reclamación abierta por email y post: evita duplicados mientras se revisa la primera */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['email', 'post_id'])) {
                    return;
                }

                $open = Claim::where('email', $this->input('email'))
                    ->open()
                    ->whereHas('posts', fn($q) => $q->whereKey($this->input('post_id')))
                    ->exists();

                if ($open) {
                    $validator->errors()->add('email', __('entities.claims.duplicate'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'post_id'  => __('entities.claims.fields.post'),
            'name'     => __('entities.claims.fields.name'),
            'email'    => __('entities.claims.fields.email'),
            'message'  => __('entities.claims.fields.message'),
            'proofs'   => __('entities.claims.fields.proofs'),
            'proofs.*' => __('entities.claims.fields.proof'),
            'media'    => __('entities.claims.fields.media'),
            'media.*'  => __('entities.claims.fields.media'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'    => trim((string) $this->name),
            'message' => trim((string) $this->message),
            // Con sesión el email es siempre el de la cuenta, aunque el cliente mande otro
            'email'   => $this->user()?->email ?? trim((string) $this->email),
            'proofs'  => collect((array) $this->proofs)->map(fn($url) => trim((string) $url))->filter()->values()->all(),
        ]);
    }
}
