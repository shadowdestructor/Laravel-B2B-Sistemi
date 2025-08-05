<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_super_admin_can_create_company()
    {
        $superAdmin = User::whereHas('roles', function ($query) {
            $query->where('name', 'super_admin');
        })->first();

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/companies', [
                'name' => 'Test Company',
                'type' => 'supplier',
                'tax_number' => '1234567890',
                'email' => 'test@company.com',
                'admin_user' => [
                    'name' => 'Admin User',
                    'email' => 'admin@company.com',
                    'password' => 'password123'
                ]
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'company' => [
                    'id',
                    'name',
                    'type',
                    'tax_number',
                    'email',
                    'users'
                ]
            ]);

        $this->assertDatabaseHas('companies', [
            'name' => 'Test Company',
            'type' => 'supplier',
            'tax_number' => '1234567890'
        ]);
    }

    public function test_company_admin_cannot_create_company()
    {
        $companyAdmin = User::whereHas('roles', function ($query) {
            $query->where('name', 'company_admin');
        })->first();

        $response = $this->actingAs($companyAdmin, 'sanctum')
            ->postJson('/api/companies', [
                'name' => 'Test Company',
                'type' => 'supplier'
            ]);

        $response->assertStatus(403);
    }

    public function test_company_data_isolation()
    {
        $company1 = Company::factory()->create(['name' => 'Company 1']);
        $company2 = Company::factory()->create(['name' => 'Company 2']);

        $user1 = User::factory()->create(['company_id' => $company1->id]);
        $user2 = User::factory()->create(['company_id' => $company2->id]);

        // User 1 should only see Company 1
        $response = $this->actingAs($user1, 'sanctum')
            ->getJson('/api/companies/' . $company1->id);
        $response->assertStatus(200);

        // User 1 should not see Company 2
        $response = $this->actingAs($user1, 'sanctum')
            ->getJson('/api/companies/' . $company2->id);
        $response->assertStatus(403);
    }

    public function test_company_status_update()
    {
        $superAdmin = User::whereHas('roles', function ($query) {
            $query->where('name', 'super_admin');
        })->first();

        $company = Company::factory()->create(['status' => 'active']);

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->putJson('/api/companies/' . $company->id, [
                'status' => 'suspended'
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'status' => 'suspended'
        ]);
    }
}