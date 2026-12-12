<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreQuote;
use App\Http\Requests\Update\UpdateQuote;
use App\Models\Quote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Citas (backoffice → Administración). Se listan, crean, editan y borran en un diálogo:
 * la lista llega como prop opcional de BackofficeController::admin y cada acción vuelve con back().
 */
class QuoteController extends Controller
{
    public function store(StoreQuote $request): RedirectResponse
    {
        $quote = new Quote($request->quoteData());
        $quote->user()->associate(Auth::user());
        $quote->save();

        return back()->with('success', __('entities.quotes.created', ['author' => $quote->source_author]));
    }

    public function update(UpdateQuote $request, Quote $quote): RedirectResponse
    {
        // replaceTranslations: si se vacía un idioma, desaparece (fill solo añadiría)
        $data = $request->quoteData();
        $quote->replaceTranslations('quote', $data['quote']);
        $quote->fill(collect($data)->except('quote')->all())->save();

        return back()->with('success', __('entities.quotes.updated', ['author' => $quote->source_author]));
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        $quote->delete();

        return back()->with('success', __('entities.quotes.deleted', ['author' => $quote->source_author]));
    }
}
