<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Withdrawn = 'withdrawn';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return __($this->name);
    }
}
