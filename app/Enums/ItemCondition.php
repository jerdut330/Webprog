<?php

namespace App\Enums;

enum ItemCondition: string
{
    case New = 'new';
    case LikeNew = 'like_new';
    case Used = 'used';
    case Scraps = 'scraps';

    public function label(): string
    {
        return __(ucfirst(str_replace('_', ' ', $this->value)));
    }
}
