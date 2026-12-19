<?php

namespace Tests\Feature;

use App\Models\DistributionCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistributionCompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    private function systemAdmin(): User
    {
        return User::create([
            'name' => 'مدیر کل',
            'email' => 'system-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_system_admin_can_create_distribution_company(): void
    {
        $this->actingAs($this->systemAdmin())
            ->post(route('distribution-companies.store'), [
                'code' => 'NORTH-01',
                'name' => 'شرکت پخش شمال',
            ])
            ->assertRedirect(route('distribution-companies.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('distribution_companies', [
            'code' => 'NORTH-01',
            'name' => 'شرکت پخش شمال',
            'is_active' => true,
        ]);
    }

    public function test_company_admin_cannot_manage_distribution_companies(): void
    {
        $user = User::create([
            'name' => 'مدیر شرکت',
            'email' => 'company-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('distribution-companies.index'))
            ->assertForbidden();
    }

    public function test_distribution_company_can_be_deactivated_without_deleting_it(): void
    {
        $company = DistributionCompany::create([
            'code' => 'NORTH-02',
            'name' => 'شرکت پخش دوم',
        ]);

        $this->actingAs($this->systemAdmin())
            ->post(route('distribution-companies.toggle-status', $company))
            ->assertRedirect(route('distribution-companies.index'));

        $this->assertDatabaseHas('distribution_companies', [
            'id' => $company->id,
            'is_active' => false,
            'deleted_at' => null,
        ]);
    }

    public function test_duplicate_company_code_is_rejected(): void
    {
        DistributionCompany::create([
            'code' => 'DUPLICATE',
            'name' => 'شرکت اول',
        ]);

        $this->actingAs($this->systemAdmin())
            ->from(route('distribution-companies.index'))
            ->post(route('distribution-companies.store'), [
                'code' => 'DUPLICATE',
                'name' => 'شرکت دوم',
            ])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('distribution_companies', 1);
    }
}
