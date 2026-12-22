<?php

namespace App\Http\Middleware;

use App\Enums\PostType;
use App\Models\EntityRevision;
use App\Models\Post;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }



    private function getLegalityPosts(): array
    {
        
        return Cache::remember(
            Post::legalityCacheKey(),
            3600,
            fn () => Post::where('type', PostType::Legality)->get(['id', 'title', 'code'])->toArray()
        );
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name'  => config('app.name'),
            // Cita al azar de la barra lateral (null si no hay). Closure: solo se consulta si la página la pide
            'quote' => function () {
                $quote = Quote::random();

                return $quote ? [
                    'quote'  => $quote->quote,          // ya traducido al idioma actual (SetLocale va antes)
                    'title'  => $quote->source_title,
                    'author' => $quote->source_author,
                ] : null;
            },
            'auth'  => [
                'user' => $request->user()?->only([
                    'id',
                    'name',
                    'email',
                    'role',
                    'avatar',
                    'uuid',
                ]),
            ],
            // Si puede ver las obras para adultos y, si no, por qué: aviso fijo de las listas (allowed, guest, missing, minor, disabled)
            'adultAccess' => fn() => User::adultAccessOf($request->user())->value,
            // Tickets sin revisar, para el menú del administrador; null para los demás. En caché (EntityRevision)
            'pendingTickets' => fn() => $request->user()?->isAdmin() ? EntityRevision::pendingCount() : null,
            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'error' => fn() => $request->session()->get('error'),
                'warning' => fn() => $request->session()->get('warning'),
            ],
            'terms' => fn () => $this->getLegalityPosts(),
        ];
    }
}
