<?php

namespace App\Policies;

use App\Models\BukuKesalahan;
use App\Models\User;

class BukuKesalahanPolicy
{
    public function view(User $user, BukuKesalahan $bukuKesalahan): bool
    {
        return $bukuKesalahan->user_id === $user->id;
    }

    public function update(User $user, BukuKesalahan $bukuKesalahan): bool
    {
        return $bukuKesalahan->user_id === $user->id;
    }
}
