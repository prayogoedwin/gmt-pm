<?php

namespace App\Support;

use App\Models\User;

class SimpegAccess
{
    public static function manages(?User $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user) {
            return false;
        }

        return $user->hasRole('super_admin') || $user->hasRole('hrd');
    }
}
