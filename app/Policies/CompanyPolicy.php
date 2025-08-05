<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CompanyPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasPermissionTo('companies.view');
    }

    public function view(User $user, Company $company)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->company_id === $company->id && $user->hasPermissionTo('companies.view');
    }

    public function create(User $user)
    {
        return $user->hasPermissionTo('companies.create');
    }

    public function update(User $user, Company $company)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->company_id === $company->id && $user->hasPermissionTo('companies.update');
    }

    public function delete(User $user, Company $company)
    {
        return $user->hasRole('super_admin') && $user->hasPermissionTo('companies.delete');
    }
}