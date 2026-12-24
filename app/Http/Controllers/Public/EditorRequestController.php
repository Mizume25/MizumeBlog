<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreEditorRequest;
use App\Models\EditorRequest;
use App\Notifications\EditorRequestReceivedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitar ser editor. Aquí llega quien intenta entrar al taller sin permiso (RoleMiddleware).
 * Se resuelve en el backoffice (Admin\EditorRequestController).
 */
class EditorRequestController extends Controller
{
    public function create(Request $request): Response
    {
        ['state' => $state, 'request' => $last] = EditorRequest::stateFor($request->user());

        return Inertia::render('forms/request-role', [
            'state'    => $state,
            'sent_at'  => $last?->created_at->format('Y-m-d'),
            'retry_at' => $last?->retryAt()?->format('Y-m-d'),
            'reply'    => $state === 'waiting' ? $last->reply : null,
            // Si lo era y ya no: por qué. Aquí acaba al intentar entrar al taller
            'editorLeft' => $request->user()?->editorLeft(),
            'limits'   => ['min' => EditorRequest::MESSAGE_MIN, 'max' => EditorRequest::MESSAGE_MAX],
        ]);
    }

    public function store(StoreEditorRequest $request): RedirectResponse
    {
        $editorRequest = EditorRequest::create([
            'user_id' => $request->user()->id,
            'message' => $request->validated('message'),
            'locale'  => app()->getLocale(),
        ]);

        // A la administración, en español: el idioma por defecto del sitio
        Notification::route('mail', config('mail.claims'))
            ->notify((new EditorRequestReceivedNotification($editorRequest))->locale('es'));

        return back()->with('success', __('entities.editor_requests.sent'));
    }
}
