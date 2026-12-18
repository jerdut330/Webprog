<?php

namespace App\Enums;

enum ItemReportReason: string
{
    case Spam = 'spam';
    case Unsafe = 'unsafe';
    case Misleading = 'misleading';
    case Other = 'other';

    public function label(): string
    {
        return __(match ($this) {
            self::Spam => 'Spam',
            self::Unsafe => 'Unsafe material',
            self::Misleading => 'Misleading listing',
            self::Other => 'Other',
        });
    }
}
