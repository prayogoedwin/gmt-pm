<?php

namespace App\Support;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class MobileAccess
{
    public static function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public static function isSuperAdmin(?User $user = null): bool
    {
        $user ??= self::user();

        return $user->hasRole('super_admin');
    }

    public static function projectsQuery(?User $user = null): Builder
    {
        $user ??= self::user();
        $query = Project::query()->newestFirst();

        if (! self::isSuperAdmin($user)) {
            $query->whereHas('members', function (Builder $members) use ($user) {
                $members->where('user_id', $user->id);
            });
        }

        return $query;
    }

    public static function canViewProject(Project $project, ?User $user = null): bool
    {
        $user ??= self::user();

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return $project->members()->where('user_id', $user->id)->exists();
    }
}
