<?php

namespace App\Enums;

enum StatusArsipSoal: string
{
    case Aktif = 'aktif';
    case Draft = 'draft';
    case Revisi = 'revisi';
    case Arsip = 'arsip';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Draft => 'Draft',
            self::Revisi => 'Perlu Revisi',
            self::Arsip => 'Arsip',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Aktif => 'bg-emerald-50 text-emerald-700',
            self::Draft => 'bg-slate-100 text-slate-700',
            self::Revisi => 'bg-amber-100 text-[#8B5E15]',
            self::Arsip => 'bg-rose-50 text-rose-700',
        };
    }
}
