<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Given = 'given';
    case Expired = 'expired';
}
