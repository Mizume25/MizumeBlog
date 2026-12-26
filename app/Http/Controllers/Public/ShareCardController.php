<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ShareCardService;
use App\Support\ShareCard;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Cards que piden las redes al compartir un enlace (og:image, App\Support\PageMeta) */
class ShareCardController extends Controller
{
    public function __construct(private ShareCardService $cards) {}

    public function site(string $locale): BinaryFileResponse
    {
        app()->setLocale($locale);

        return $this->send(ShareCard::site());
    }

    public function show(string $type, int $id, string $locale): BinaryFileResponse
    {
        app()->setLocale($locale);

        return $this->send(ShareCard::find($type, $id) ?? abort(404));
    }

    private function send(ShareCard $card): BinaryFileResponse
    {
        return response()->file($this->cards->path($card), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400']);
    }
}
