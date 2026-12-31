<?php

namespace App\Enums;

enum JenisMutasiKredit: string
{
    case BonusDaftar = 'bonus_daftar';
    case TopupQris = 'topup_qris';
    case PakaiTryout = 'pakai_tryout';
    case RewardStreak = 'reward_streak';
    case Referral = 'referral';
}
