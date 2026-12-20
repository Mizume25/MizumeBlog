<?php

use App\Enums\AnimeMedium;
use App\Enums\BookMedium;
use App\Enums\LightNovelMedium;
use App\Enums\MangaMedium;
use App\Enums\MediumState;
use App\Enums\MovieMedium;
use App\Enums\VisualNovelMedium;
use App\Enums\WorkMedium;

class WorkDetails
{
    public static function for(WorkMedium $medium)
    {
        return match ($medium) {
            WorkMedium::Anime        => [AnimeMedium::class, MediumState::class],
            WorkMedium::NovelaLigera => [LightNovelMedium::class, MediumState::class],
            WorkMedium::Poema        => [BookMedium::class],
            WorkMedium::Pelicula => [MovieMedium::class],
            WorkMedium::Manga => [MangaMedium::class,  MediumState::class],
            WorkMedium::Novela => [BookMedium::class],
            WorkMedium::NovelaVisual => [VisualNovelMedium::class,  MediumState::class],
            WorkMedium::Libro => [BookMedium::class],
        };
    }
}
