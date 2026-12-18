<?php

namespace App\DTO\HardCover;

enum HardCoverCategory: int
{
    case Book = 1;
    case Novella = 2;
    case ShortStory = 3;
    case GraphicNovel = 4;
    case FanFiction = 5;
    case ResearchPaper = 6;
    case Poetry = 7;
    case Collection = 8;
    case WebNovel = 9;
    case LightNovel = 10;
}
