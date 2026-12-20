<?php

namespace App\Enums;

enum MediumState : string
{
    case Ongoing = "ongoing";
    case Onhiatus = "onhiatus";
    case Completed = "completed";
    case Cancelled = "cancelled";
}
