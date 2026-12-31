<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\TransaksiPembayaran;
use App\Models\User;

class TransaksiPembayaranPolicy
{
    public function view(User $user, TransaksiPembayaran $transaksi): bool
    {
        return $user->id === $transaksi->user_id || $user->isRole(RoleSlug::AdminIt);
    }

    public function confirm(User $user, TransaksiPembayaran $transaksi): bool
    {
        return $user->id === $transaksi->user_id;
    }

    public function approve(User $user): bool
    {
        return $user->isRole(RoleSlug::AdminIt);
    }
}
