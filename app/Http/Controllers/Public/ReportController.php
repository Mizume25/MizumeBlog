<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\AdultContentRestricted;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreReport;
use App\Models\Post;
use App\Models\Report;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Reportes de moderación: se envían desde la pestaña de reportes del post (works/show/reports)
 * y se resuelven en el backoffice (Admin\ReportController). Solo se crean: no se editan.
 */
class ReportController extends Controller
{
    public function store(StoreReport $request, Work $work, Post $post): RedirectResponse
    {
        AdultContentRestricted::unless($work->is_adult, $request->user());

        abort_unless($post->work_id === $work->id && $post->isPublished(), 404);

        $data = $request->validated();

        DB::transaction(function () use ($request, $post, $data) {
            $report = new Report(['reason' => $data['reason'], 'message' => $data['message']]);
            $report->user_id = $request->user()->id;
            $report->save();

            $report->posts()->attach($post->id);
            $report->media()->attach($data['media'] ?? []);
        });

        return back()->with('success', __('entities.reports.sent'));
    }
}
