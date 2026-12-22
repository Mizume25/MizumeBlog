<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Work;
use Inertia\Inertia;

class HomeController extends Controller
{
    /**
     * Home: obras activadas por el admin (home_at), en su orden (home_order).
     *
     * Se destacan OBRAS, no posts: cada obra enlaza a su índice works/{slug},
     * donde se ven primero sus posts destacados. La portada sale de cover_url.
     */
    public function home()
    {
        return Inertia::render('main', [
            // Nunca obras para adultos, para nadie (también las filtra la rotación y la curación)
            'works' => Work::onHome()->forEveryone()->with(['tags', 'authors' => fn($q) => $q->withRestriction(auth()->user())])->get(),
            // Textos legales que han cambiado hace poco
            'legalNotices' => Post::announced()->latest('announced_at')->get(['id', 'title', 'code'])
                ->map(fn(Post $post) => ['code' => $post->code, 'title' => $post->title]),
        ]);
    }

    

}
