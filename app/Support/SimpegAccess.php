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

        return $user->can('view_any_karyawan');
    }
}
