<?php

namespace App\Enums;

enum LevelKesulitanSoal: string
{
    case Mudah = 'mudah';
    case Menengah = 'menengah';
    case Susah = 'susah';

    public function label(): string
    {
        return match ($this) {
            self::Mudah => 'Mudah',
            self::Menengah => 'Menengah',
            self::Susah => 'Susah (HOTS)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Mudah => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
            self::Menengah => 'bg-[#EEF3FB] text-[#1D4ED8] border border-[#C9D8EE]',
            self::Susah => 'bg-amber-50 text-[#8B5E15] border border-amber-300',
        };
    }
}
