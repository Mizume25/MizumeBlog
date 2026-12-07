<?php

namespace App\Enums;

enum ConsentContext: string
{
    case PostCreate         = 'post_create';
    case EntityContribution = 'entity_contribution';
}

