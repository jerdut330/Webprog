<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Given = 'given';
    case Expired = 'expired';

    public function label(): string
    {
        return __($this->name);
    }
}
