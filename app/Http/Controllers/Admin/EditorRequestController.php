<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Update\ResolveEditorRequest;
use App\Models\EditorRequest;
use App\Notifications\EditorRequestResolvedNotification;
use Illuminate\Http\RedirectResponse;

/** Aceptar o rechazar una solicitud de editor. La lista es la pestaña backoffice.requests (BackofficeController). */
class EditorRequestController extends Controller
{
    public function resolve(ResolveEditorRequest $request, EditorRequest $editorRequest): RedirectResponse
    {
        $accept = $request->boolean('accept');

        if (! $editorRequest->resolve($request->user(), $accept, $request->validated('reply'))) {
            return back()->with('error', __('entities.editor_requests.not_pending'));
        }

        $editorRequest->user->notify((new EditorRequestResolvedNotification($editorRequest))->locale($editorRequest->locale));

        return back()->with('success', __('entities.editor_requests.' . ($accept ? 'accepted' : 'rejected'), ['name' => $editorRequest->user->name]));
    }
}
