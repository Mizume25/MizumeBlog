<?php

namespace App\Http\Requests\Store;

use App\DTO\Imported\ImportedWork;
use App\Enums\ExternalSource;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Services\External\Api\AniList;
use App\Services\External\Mappers\AniListMapper;
use Illuminate\Validation\Rule;

/** «Añadir» una obra de AniList. La categoría es fija; el medio lo confirma el editor */
class ImportAniListWork extends ImportExternalWork
{
    protected function source(): ExternalSource
    {
        return ExternalSource::AniList;
    }

    protected function enabled(): bool
    {
        return AniList::enabled();
    }

    protected function sourceRules(): array
    {
        return [
            'id'     => ['bail', 'required', 'integer', 'between:1,' . AniList::MAX_ID],
            'medium' => ['bail', 'required', 'string', Rule::enum(WorkMedium::class)->only(AniList::MEDIUMS)],
        ];
    }

    protected function fetch(): ?ImportedWork
    {
        $media = app(AniList::class)->fetch($this->integer('id'), AniList::allowsAdult($this->user()));

        return $media ? AniListMapper::toImported($media) : null;
    }

    public function category(): WorkCategory
    {
        return WorkCategory::AnimeManga;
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
