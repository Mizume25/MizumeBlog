<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExternalSource;
use App\Http\Requests\Store\ImportAniListWork;
use App\Services\External\Api\AniList;
use App\Services\External\ApiImportService;
use App\Services\External\Mappers\AniListMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Crear anime, manga, novelas ligeras y películas desde AniList. Los pasos comunes están en ExternalWorkController */
class AniListApiController extends ExternalWorkController
{
    public function __construct(ApiImportService $importer, private AniList $service)
    {
        parent::__construct($importer);
    }

    protected static function source(): ExternalSource
    {
        return ExternalSource::AniList;
    }

    protected static function enabled(): bool
    {
        return AniList::enabled();
    }

    /** Sus portadas se enlazan, nunca se copian (ExternalSource::linksCovers) */
    protected static function coverHosts(): array
    {
        return [];
    }

    public function search(Request $request): JsonResponse
    {
        $this->ensureAvailable();

        $search = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']])['search'];

        try {
            $found = $this->service->search($search, adult: AniList::allowsAdult($request->user()));
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        return $this->results(collect($found)->map(AniListMapper::searchResult(...)), AniList::MEDIUMS);
    }

    public function show(Request $request, int $media): JsonResponse
    {
        $this->ensureAvailable();

        try {
            $found = $this->service->fetch($media, AniList::allowsAdult($request->user()));
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        return $this->preview($found ? AniListMapper::toImported($found) : null);
    }

    public function store(ImportAniListWork $request): RedirectResponse
    {
        return $this->import($request);
    }
}
