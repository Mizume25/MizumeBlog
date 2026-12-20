<?php

namespace App\Http\Requests\Store;

use App\DTO\Imported\ImportedWork;
use App\Enums\ExternalSource;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Services\External\Api\HardCover;
use App\Services\External\Mappers\HardCoverMapper;
use Illuminate\Validation\Rule;

/** «Añadir» un libro de Hardcover. Categoría y medio los confirma el editor */
class ImportHardCoverWork extends ImportExternalWork
{
    protected function source(): ExternalSource
    {
        return ExternalSource::Hardcover;
    }

    protected function enabled(): bool
    {
        return HardCover::enabled();
    }

    protected function sourceRules(): array
    {
        return [
            'id'       => ['required', 'integer', 'min:1'],
            'category' => ['required', Rule::enum(WorkCategory::class)],
            'medium'   => ['required', Rule::enum(WorkMedium::class)],
        ];
    }

    protected function fetch(): ?ImportedWork
    {
        $book = app(HardCover::class)->fetch($this->integer('id'));

        return $book ? HardCoverMapper::toImported($book) : null;
    }

    public function category(): WorkCategory
    {
        return WorkCategory::from($this->validated('category'));
    }

    public function medium(): WorkMedium
    {
        return WorkMedium::from($this->validated('medium'));
    }

    protected function comparableMedium(): ?WorkMedium
    {
        return $this->enum('medium', WorkMedium::class);
    }
}
