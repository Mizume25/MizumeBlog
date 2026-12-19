<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\CommentsRequest;
use App\Http\Requests\Update\UpdateComment;
use App\Models\Comment;
use App\Models\Post;
use App\Services\StrikeService;
use App\Enums\ViolationType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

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

        $this->rejectProfanity($request->body, Post::find($request->post_id));

        Comment::create([
            'description' => $request->body,
            'post_id' => $request->post_id,
            'parent_id' => $request->parent_id,
            'user_id'   => Auth::id(),
        ]);

        return back()->with('success', __('comments.created'));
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
        $body = $request->validated('body');

        $this->rejectProfanity($body, $comment->post);

        $comment->update(['description' => $body]);

        return back()->with('success', __('comments.updated'));
    }

    /**
     * Censura (Blasp): un texto con palabras malsonantes no se guarda. El aviso dice cuáles son y sale bajo
     * el campo, con el texto intacto para corregirlo. Cuenta como falta leve (StrikeService, sin guardar el
     * texto) y el aviso dice cuántas lleva. Los administradores no reciben faltas.
     *
     * @throws ValidationException
     */
    private function rejectProfanity(string $body, ?Post $post): void
    {
        $words = Comment::profanity($body);

        if ($words === []) {
            return;
        }

        $strikes = app(StrikeService::class);
        $user = Auth::user();
        $log = $strikes->record($user, ViolationType::CommentProfanity, $post, count($words));

        $message = __('comments.profanity', ['words' => implode(', ', $words)]);

        throw ValidationException::withMessages([
            'body' => $log ? "{$message} " . $strikes->notice($user, $log) : $message,
        ]);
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
