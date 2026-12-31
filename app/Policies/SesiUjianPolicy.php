<?php

namespace App\Policies;

use App\Models\SesiUjian;
use App\Models\User;

class SesiUjianPolicy
{
    public function view(User $user, SesiUjian $sesi): bool
    {
        return $sesi->user_id === $user->id;
    }

    public function update(User $user, SesiUjian $sesi): bool
    {
        return $sesi->user_id === $user->id;
    }
}
