<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasPermissionTo('users.view');
    }

    public function view(User $user, User $model)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->company_id === $model->company_id && $user->hasPermissionTo('users.view');
    }

    public function create(User $user)
    {
        return $user->hasPermissionTo('users.create');
    }

    public function update(User $user, User $model)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Users can update their own profile or company admins can update company users
        return ($user->id === $model->id) ||
            ($user->company_id === $model->company_id && $user->hasAnyRole(['company_admin']) && $user->hasPermissionTo('users.update'));
    }

    public function delete(User $user, User $model)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Can't delete yourself, but company admins can delete company users
        return $user->id !== $model->id &&
            $user->company_id === $model->company_id &&
            $user->hasAnyRole(['company_admin']) &&
            $user->hasPermissionTo('users.delete');
    }
}