<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleType;
use App\Enums\PostHiddenReason;
use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;

/**
 * «Retirar» y «Volver a mostrar» un artículo de obra. Ruta solo para administradores (role:admin).
 * No usa la papelera: de ahí su autor podría restaurarlo. Un post retirado no se borra solo.
 */
class PostModerationController extends Controller
{
    public function withdraw(Post $post): RedirectResponse
    {
        $this->onlyWorkArticle($post);

        $post->hide(PostHiddenReason::Moderation);

        return back()->with('success', __('entities.posts.withdrawn', ['title' => $post->title]));
    }

    public function republish(Post $post): RedirectResponse
    {
        $this->onlyWorkArticle($post);

        if ($post->hidden_reason !== PostHiddenReason::Moderation) {
            return back()->with('error', __('entities.posts.not_withdrawn'));
        }

        // Levantar la retirada no muestra lo que su autor ya no tiene visible: cambia de motivo
        $remaining = $post->remainingHiddenReason($post->user);
        $post->unhide($remaining);

        return back()->with('success', $remaining
            ? __('entities.posts.republish_kept')
            : __('entities.posts.republished', ['title' => $post->title]));
    }

    private function onlyWorkArticle(Post $post): void
    {
        abort_unless($post->type === PostType::Article && $post->article_type === ArticleType::Work, 404);
    }

}
