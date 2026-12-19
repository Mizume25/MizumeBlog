<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostType;
use App\Http\Controllers\Concerns\SharesBackofficeContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Update\ResolveReport;
use App\Enums\ReportReason;
use App\Enums\ViolationType;
use App\Models\Media;
use App\Models\Post;
use App\Models\Report;
use App\Services\StrikeService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reportes del backoffice (solo administradores): ver uno y cerrarlo.
 *
 * Igual que las claims: no se editan ni se reabren, y cerrarlos no toca el post ni las imágenes.
 * Si el reporte es fundado, el administrador corrige o retira el contenido desde el taller.
 */
class ReportController extends Controller
{
    use SharesBackofficeContext;

    public function show(Request $request, Report $report): Response
    {
        $admin = $request->user();

        $report->load([
            'user:id,uuid,name,email',
            'resolver:id,uuid,name',
            'posts' => fn(BelongsToMany $q) => $q->withTrashed()->where('posts.type', PostType::Article)
                ->with(['user:id,uuid,name', 'work', 'author']),
            'media',
        ]);

        return Inertia::render('panel/backoffice/reports/show', [
            'report' => [
                'id'               => $report->id,
                'reason'           => $report->reason,
                'status'           => $report->status,
                'message'          => $report->message,
                'created_at'       => $report->created_at?->format('Y-m-d H:i'),
                'reviewable'       => $report->isReviewable(),
                'resolved_at'      => $report->resolved_at?->format('Y-m-d H:i'),
                'resolution_notes' => $report->resolution_notes,
                'user'             => $report->user?->only(['id', 'uuid', 'name', 'email']),
                'resolver'         => $report->resolver?->only(['id', 'uuid', 'name']),
                'posts'            => $report->posts->map(fn(Post $post) => [
                    'id'           => $post->id,
                    'title'        => $post->title,
                    'article_type' => $post->article_type,
                    'subject'      => $post->work?->title ?? $post->author?->display_name,
                    'owner'        => $post->user?->only(['id', 'uuid', 'name']),
                    'published'    => $post->isPublished(),
                    'deleted'      => $post->trashed(),
                    'url'          => $post->trashed() ? null : $post->showUrl($admin),
                ])->values(),
                'media'            => $report->media->map(fn(Media $media) => [
                    'id'              => $media->id,
                    'name'            => $media->name,
                    'collection_name' => $media->collection_name,
                    'original_url'    => $media->original_url,
                    'preview_url'     => $media->preview_url,
                    'credit'          => $media->credit,
                ])->values(),
                'removed_media'    => Media::removedFrom('reports_media', 'report_id', $report->id),
            ],
            'notesMax' => ResolveReport::NOTES_MAX,
            ...$this->context(),
        ]);
    }

    public function resolve(ResolveReport $request, Report $report, StrikeService $strikes): RedirectResponse
    {
        return $this->close($request, $report, true, $strikes);
    }

    public function reject(ResolveReport $request, Report $report, StrikeService $strikes): RedirectResponse
    {
        return $this->close($request, $report, false, $strikes);
    }

    /** Bloquea la fila: si dos administradores lo cierran a la vez, el segundo recibe un aviso */
    private function close(ResolveReport $request, Report $report, bool $founded, StrikeService $strikes): RedirectResponse
    {
        $notes = $request->validated('notes');

        $closed = DB::transaction(function () use ($report, $request, $notes, $founded) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isReviewable()) {
                return false;
            }

            $founded
                ? $locked->resolve($request->user(), $notes)
                : $locked->reject($request->user(), $notes);

            return true;
        });

        if (! $closed) {
            return back()->with('error', __('entities.reports.not_reviewable'));
        }

        // Reporte fundado: falta al dueño de cada post (también los de la papelera), una por post
        if ($founded) {
            $type = match ($report->reason) {
                ReportReason::Spam      => ViolationType::Spam,
                ReportReason::Offensive => ViolationType::OffensiveContent,
                default                 => ViolationType::ReportMinor,
            };

            foreach ($report->posts()->withTrashed()->with('user')->get() as $post) {
                $post->user && $strikes->record($post->user, $type, $post);
            }
        }

        return back()->with('success', __($founded ? 'entities.reports.resolved' : 'entities.reports.rejected'));
    }
}
