<?php

namespace App\Policies;

use App\Models\AppVersion;
use App\Models\User;

class AppVersionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AppVersion $appVersion): bool
    {
        return $appVersion->is_published || $user->hasRole('super_admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function update(User $user, AppVersion $appVersion): bool
    {
        return $user->hasRole('super_admin');
    }

    public function delete(User $user, AppVersion $appVersion): bool
    {
        return $user->hasRole('super_admin');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('super_admin');
    }
}
