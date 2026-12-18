<?php

namespace App\Http\Requests\Store;

use App\Enums\ClaimTarget;
use App\Models\Claim;
use App\Models\Post;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Enviar una reclamación (Public\ClaimController::store). Según `target`:
 * - post: el post va en `post_id` y, opcional, imágenes de su galería en `media`.
 * - work: la obra (y su portada) va en `work_id`.
 * - url: cualquier otra página de esta web, en `target_url`.
 * Siempre con la declaración de buena fe (`good_faith`, DSA art. 16).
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
            'target'     => ['required', Rule::enum(ClaimTarget::class)],
            'post_id'    => ['exclude_unless:target,post', 'required', 'integer', Rule::exists('posts', 'id')->where(fn($q) => $q->whereIn('id', Post::claimable()->select('id')))],
            'work_id'    => ['exclude_unless:target,work', 'required', 'integer', Rule::exists('works', 'id')->withoutTrashed()],
            'target_url' => ['exclude_unless:target,url', 'required', 'string', 'url:http,https', 'max:' . self::URL_MAX, $this->ownSite(...)],
            'good_faith' => ['accepted'],
            'name'     => ['required', 'string', 'min:' . self::NAME_MIN, 'max:' . self::NAME_MAX],
            'email'    => ['required', 'string', 'email:rfc', 'max:255'],
            'message'  => ['required', 'string', 'min:' . self::MESSAGE_MIN, 'max:' . self::MESSAGE_MAX],
            'proofs'   => ['required', 'array', 'min:1', 'max:' . self::PROOFS_MAX],
            'proofs.*' => ['required', 'string', 'url:http,https', 'max:' . self::URL_MAX, 'distinct'],
            'media'    => ['exclude_unless:target,post', 'nullable', 'array', 'max:' . self::MEDIA_MAX],
            'media.*'  => [
                'exclude_unless:target,post',
                'integer',
                'distinct',
                Rule::exists('media', 'id')
                    ->where('model_type', (new Post)->getMorphClass())
                    ->where('model_id', $postId)
                    ->where('collection_name', 'gallery'),
            ],
        ];
    }

    /** Solo páginas de esta web: lo que está fuera no lo podemos retirar */
    private function ownSite(string $attribute, mixed $value, Closure $fail): void
    {
        $host = fn(?string $url) => strtolower((string) parse_url((string) $url, PHP_URL_HOST));

        if ($host($value) === '' || $host($value) !== $host(config('app.url'))) {
            $fail(__('entities.claims.own_site', ['site' => $host(config('app.url'))]));
        }
    }

    /** Una sola reclamación abierta por email y por lo mismo: evita duplicados mientras se revisa la primera */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['email', 'target', 'post_id', 'work_id', 'target_url'])) {
                    return;
                }

                $open = Claim::where('email', $this->input('email'))
                    ->open()
                    ->where('target', $this->input('target'))
                    ->when($this->input('target') === ClaimTarget::Post->value, fn($q) => $q->whereHas('posts', fn($p) => $p->whereKey($this->input('post_id'))))
                    ->when($this->input('target') === ClaimTarget::Work->value, fn($q) => $q->where('work_id', $this->input('work_id')))
                    ->when($this->input('target') === ClaimTarget::Url->value, fn($q) => $q->where('target_url', $this->input('target_url')))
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
            'target'     => __('entities.claims.fields.target'),
            'post_id'    => __('entities.claims.fields.post'),
            'work_id'    => __('entities.claims.fields.work'),
            'target_url' => __('entities.claims.fields.target_url'),
            'good_faith' => __('entities.claims.fields.good_faith'),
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
            // Sin target: los enlaces y formularios anteriores eran siempre de un post
            'target'  => $this->input('target', ClaimTarget::Post->value),
            'target_url' => is_string($this->target_url) ? trim($this->target_url) : $this->target_url,
            'name'    => trim((string) $this->name),
            'message' => trim((string) $this->message),
            // Con sesión el email es siempre el de la cuenta, aunque el cliente mande otro
            'email'   => $this->user()?->email ?? trim((string) $this->email),
            'proofs'  => collect((array) $this->proofs)->map(fn($url) => trim((string) $url))->filter()->values()->all(),
        ]);
    }
}
