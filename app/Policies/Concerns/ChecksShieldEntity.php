<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksShieldEntity
{
    abstract protected function shieldEntity(): string;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_'.$this->shieldEntity());
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $user->can('view_'.$this->shieldEntity());
    }

    public function create(User $user): bool
    {
        return $user->can('create_'.$this->shieldEntity());
    }

    public function update(User $user, mixed $model = null): bool
    {
        return $user->can('update_'.$this->shieldEntity());
    }

    public function delete(User $user, mixed $model = null): bool
    {
        return $user->can('delete_'.$this->shieldEntity());
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_'.$this->shieldEntity());
    }

    public function forceDelete(User $user, mixed $model = null): bool
    {
        return $user->can('force_delete_'.$this->shieldEntity());
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_'.$this->shieldEntity());
    }

    public function restore(User $user, mixed $model = null): bool
    {
        return $user->can('restore_'.$this->shieldEntity());
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_'.$this->shieldEntity());
    }

    public function replicate(User $user, mixed $model = null): bool
    {
        return $user->can('replicate_'.$this->shieldEntity());
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_'.$this->shieldEntity());
    }
}
