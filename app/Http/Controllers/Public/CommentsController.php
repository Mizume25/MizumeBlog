<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\CommentsRequest;
use App\Http\Requests\Update\UpdateComment;
use App\Models\Comment;
use App\Models\ViolationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CommentsController extends Controller
{
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Creamos un Comentario
     * @param $request Request
     */
    public function store(CommentsRequest $request)
    {


        $request->validated();

        $comment = Comment::create([
            'description' => $request->body,
            'post_id' => $request->post_id,
            'parent_id' => $request->parent_id,
            'user_id'   => Auth::id(),
        ]);

        return $this->saved($comment, 'created');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Editar el texto de un comentario o respuesta propio
     */
    public function update(UpdateComment $request, Comment $comment)
    {
        $comment->update(['description' => $request->validated('body')]);

        return $this->saved($comment, 'updated');
    }

    /**
     * Respuesta tras guardar. Si se ha censurado algo: aviso al autor y queda registrado
     * en violation_logs (no se banea a nadie automáticamente).
     */
    private function saved(Comment $comment, string $message): RedirectResponse
    {
        $censored = $comment->censoredWords();

        if ($censored === 0) {
            return back()->with('success', __("comments.{$message}"));
        }

        ViolationLog::record(Auth::user(), ViolationLog::COMMENT_PROFANITY, $comment->post, $censored);

        // Sin `success`: FlashHandler muestra un solo aviso y ese tiene prioridad
        return back()->with('warning', __('comments.censored'));
    }

    /**
     * Borrar un comentario y sus respuestas: su autor o un administrador (CommentPolicy)
     */
    public function destroy(Comment $comment)
    {
        $this->authorize('delete', $comment);

        if ($comment->replies()->exists()) $comment->replies()->delete();


        $comment->delete();

        return back()->with('success', __('comments.deleted'));
    }


    /**
     * Borrar todos los comentarios relativos a un usuario dentro de un post
     * Siempre se limita a los comentarios propios (también para admin)
     */
    public function destroyByPost(string $post_id)
    {

        $ids = Comment::where('post_id', $post_id)
            ->where('user_id', Auth::id())
            ->pluck('id');

        Comment::whereIn('parent_id', $ids)->delete();

        Comment::whereIn('id', $ids)->delete();

        return back()->with('success', __('comments.deleted_by_post'));
    }

    /**
     * Borrar todos los comentarios realtivos a un usuario
     */
    public function deleteAll()
    {

        $comments = Comment::where('user_id', Auth::id())->pluck('id');

        Comment::whereIn('parent_id', $comments)->delete();

        Comment::whereIn('id', $comments)->delete();

        return back()->with('success', __('comments.deleted_all'));
    }
}
