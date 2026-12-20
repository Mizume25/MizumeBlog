<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExternalSource;
use App\Http\Requests\Store\ImportHardCoverWork;
use App\Services\External\Api\HardCover;
use App\Services\External\ApiImportService;
use App\Services\External\Mappers\HardCoverMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Crear libros desde Hardcover. Los pasos comunes están en ExternalWorkController */
class HardCoverApiController extends ExternalWorkController
{
    public function __construct(ApiImportService $importer, private HardCover $service)
    {
        parent::__construct($importer);
    }

    protected static function source(): ExternalSource
    {
        return ExternalSource::Hardcover;
    }

    protected static function enabled(): bool
    {
        return HardCover::enabled();
    }

    protected static function coverHosts(): array
    {
        return HardCover::COVER_HOSTS;
    }

    public function search(Request $request): JsonResponse
    {
        $this->ensureAvailable();

        $search = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']])['search'];

        try {
            $hits = $this->service->search($search)['hits'] ?? [];
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        return $this->results(
            collect($hits)->pluck('document')->filter(fn($document) => isset($document['id']))->map(HardCoverMapper::searchResult(...)),
            HardCover::MEDIUMS,
        );
    }

    public function show(int $book): JsonResponse
    {
        $this->ensureAvailable();

        try {
            $found = $this->service->fetch($book);
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        return $this->preview($found ? HardCoverMapper::toImported($found) : null);
    }

    public function store(ImportHardCoverWork $request): RedirectResponse
    {
        return $this->import($request);
    }
}
