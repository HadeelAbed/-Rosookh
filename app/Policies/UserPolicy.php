<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view users');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        // Users can view themselves
        if ($user->id === $model->id) {
            return true;
        }

        // Admins can view all
        if ($user->hasRole('admin')) {
            return true;
        }

        // Parents can view their children
        if ($user->hasRole('parent')) {
            return $user->children()->where('child_id', $model->id)->wherePivot('status', 'active')->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create users');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        // Users can update themselves
        if ($user->id === $model->id) {
            return true;
        }

        // Admins can update all
        if ($user->hasRole('admin')) {
            return true;
        }

        // Parents can update their children's profiles
        if ($user->hasRole('parent')) {
            return $user->children()->where('child_id', $model->id)->wherePivot('status', 'active')->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->hasPermissionTo('delete users') && $user->id !== $model->id;
    }

    /**
     * Determine whether the user can manage roles.
     */
    public function manageRoles(User $user): bool
    {
        return $user->hasPermissionTo('manage roles');
    }
}
