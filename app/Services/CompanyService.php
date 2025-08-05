<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanyService
{
    public function createCompany(array $data): Company
    {
        $company = Company::create([
            'name' => $data['name'],
            'type' => $data['type'],
            'tax_number' => $data['tax_number'] ?? null,
            'address' => $data['address'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'status' => 'active',
            'settings' => $data['settings'] ?? []
        ]);

        // Create default admin user for the company
        if (isset($data['admin_user'])) {
            $this->createCompanyAdmin($company, $data['admin_user']);
        }

        return $company;
    }

    public function createCompanyAdmin(Company $company, array $userData): User
    {
        $user = User::create([
            'company_id' => $company->id,
            'name' => $userData['name'],
            'email' => $userData['email'],
            'password' => Hash::make($userData['password'] ?? Str::random(12)),
            'status' => 'active'
        ]);

        // Assign company admin role
        $user->assignRole('company_admin');

        return $user;
    }

    public function updateCompanyStatus(Company $company, string $status): bool
    {
        $validStatuses = ['active', 'inactive', 'suspended'];

        if (!in_array($status, $validStatuses)) {
            return false;
        }

        $company->update(['status' => $status]);

        // If company is deactivated, deactivate all users
        if ($status !== 'active') {
            $company->users()->update(['status' => 'inactive']);
        }

        return true;
    }

    public function getCompanyStats(Company $company): array
    {
        return [
            'total_users' => $company->users()->count(),
            'active_users' => $company->users()->active()->count(),
            'total_products' => $company->products()->count(),
            'active_products' => $company->products()->active()->count(),
            'total_orders' => $company->orders()->count(),
            'pending_orders' => $company->orders()->pending()->count(),
            'monthly_revenue' => $company->orders()
                ->approved()
                ->whereMonth('created_at', now()->month)
                ->sum('total_amount')
        ];
    }
}