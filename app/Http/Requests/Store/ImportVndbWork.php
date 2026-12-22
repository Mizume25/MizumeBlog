<?php

namespace App\Http\Requests\Store;

use App\DTO\Imported\ImportedWork;
use App\Enums\ExternalSource;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Services\External\Api\Vndb;
use App\Services\External\Mappers\VndbMapper;

/** «Añadir» una novela visual de VNDB. Categoría y medio son fijos: allí solo hay novelas visuales */
class ImportVndbWork extends ImportExternalWork
{
    protected function source(): ExternalSource
    {
        return ExternalSource::Vndb;
    }

    protected function enabled(): bool
    {
        return Vndb::enabled();
    }

    protected function sourceRules(): array
    {
        return ['id' => ['bail', 'required', 'string', 'regex:/^' . Vndb::ID . '$/D']];
    }

    protected function fetch(): ?ImportedWork
    {
        $novel = app(Vndb::class)->fetch($this->string('id')->value(), Vndb::allowsAdult($this->user()));

        return $novel ? VndbMapper::toImported($novel) : null;
    }

    public function category(): WorkCategory
    {
        return WorkCategory::AnimeManga;
    }

    public function medium(): WorkMedium
    {
        return WorkMedium::NovelaVisual;
    }
}
