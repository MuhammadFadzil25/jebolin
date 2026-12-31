<?php

namespace App\Enums;

enum JalurUjianSlug: string
{
    case Cpns = 'cpns';
    case Bumn = 'bumn';
    case Pppk = 'pppk';
    case Kedinasan = 'kedinasan';
    case Utbk = 'utbk';

    public function label(): string
    {
        return match ($this) {
            self::Cpns => 'CPNS / SKD',
            self::Bumn => 'BUMN',
            self::Pppk => 'PPPK',
            self::Kedinasan => 'Kedinasan',
            self::Utbk => 'UTBK / PTN',
        };
    }
}
