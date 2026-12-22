<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExternalSource;
use App\Enums\WorkMedium;
use App\Http\Requests\Store\ImportVndbWork;
use App\Services\External\Api\Vndb;
use App\Services\External\ApiImportService;
use App\Services\External\Mappers\VndbMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Crear novelas visuales desde VNDB. Los pasos comunes están en ExternalWorkController */
class VndbApiController extends ExternalWorkController
{
    public function __construct(ApiImportService $importer, private Vndb $service)
    {
        parent::__construct($importer);
    }

    protected static function source(): ExternalSource
    {
        return ExternalSource::Vndb;
    }

    protected static function enabled(): bool
    {
        return Vndb::enabled();
    }

    protected static function coverHosts(): array
    {
        return Vndb::COVER_HOSTS;
    }

    public function search(Request $request): JsonResponse
    {
        $this->ensureAvailable();

        $search = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']])['search'];

        try {
            $found = $this->service->search($search, Vndb::allowsAdult($request->user()));
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        return $this->results(collect($found)->map(VndbMapper::searchResult(...)), [WorkMedium::NovelaVisual]);
    }

    /** $novel: «v2002». La ruta no admite otra forma */
    public function show(Request $request, string $novel): JsonResponse
    {
        $this->ensureAvailable();

        try {
            $found = $this->service->fetch($novel, Vndb::allowsAdult($request->user()));
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        return $this->preview($found ? VndbMapper::toImported($found) : null);
    }

    public function store(ImportVndbWork $request): RedirectResponse
    {
        return $this->import($request);
    }
}
