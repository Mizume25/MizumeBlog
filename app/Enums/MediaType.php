<?php

namespace App\Enums;

enum MediaType : string
{
    case Cover = "cover";
    case Profile = "profile";
    case Gallery = "gallery";
    /** Subida a la mediateca y aún sin usar: pasa a ser del primer post que la use (Media::moveToGallery) */
    case Library = "library";
}
