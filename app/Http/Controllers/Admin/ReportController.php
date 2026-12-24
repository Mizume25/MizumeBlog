<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostType;
use App\Http\Controllers\Concerns\SharesBackofficeContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Update\ResolveReport;
use App\Enums\ReportOutcome;
use App\Models\Media;
use App\Models\Post;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reportes del backoffice (solo administradores): ver uno y cerrarlo.
 *
 * Igual que las claims: no se editan ni se reabren. Al darlo por resuelto se elige el resultado (ReportService):
 * «retirado» oculta el post; las imágenes no se tocan.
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
                'outcome'          => $report->outcome,
                'author_message'   => $report->author_message,
                'author_due_at'    => $report->author_due_at?->format('Y-m-d'),
                'author_done_at'   => $report->author_done_at?->format('Y-m-d'),
                'overdue'          => $report->isOverdue(),
                'user'             => $report->user?->only(['id', 'uuid', 'name', 'email']),
                'resolver'         => $report->resolver?->only(['id', 'uuid', 'name']),
                'posts'            => $report->posts->map(fn(Post $post) => [
                    'id'           => $post->id,
                    'title'        => $post->title,
                    'article_type' => $post->article_type,
                    'subject'      => $post->work?->title ?? $post->author?->display_name,
                    'owner'        => $post->user?->only(['id', 'uuid', 'name']),
                    'published'    => $post->isPublished(),
                    // «Retirar» / «Volver a mostrar» (panel.backoffice.posts.*)
                    'hidden_reason' => $post->hidden_reason,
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
            'authorMessageMax' => ResolveReport::AUTHOR_MESSAGE_MAX,
            ...$this->context(),
        ]);
    }

    public function resolve(ResolveReport $request, Report $report, ReportService $reports): RedirectResponse
    {
        return $this->close($request, $report, true, $reports);
    }

    public function reject(ResolveReport $request, Report $report, ReportService $reports): RedirectResponse
    {
        return $this->close($request, $report, false, $reports);
    }

    private function close(ResolveReport $request, Report $report, bool $founded, ReportService $reports): RedirectResponse
    {
        $outcome = $request->validated('outcome');

        $closed = $reports->close(
            $report,
            $request->user(),
            $founded,
            $request->validated('notes'),
            $outcome ? ReportOutcome::from($outcome) : null,
            $request->validated('author_message'),
        );

        if (! $closed) {
            return back()->with('error', __('entities.reports.not_reviewable'));
        }

        return back()->with('success', __($founded ? 'entities.reports.resolved' : 'entities.reports.rejected'));
    }
}
