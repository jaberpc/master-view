<?php

namespace Tests\Feature;

use App\Models\DistributionCompany;
use App\Models\Province;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProvinceManagementTest extends TestCase
{
    use RefreshDatabase;

    private function systemAdmin(): User
    {
        return User::create([
            'name' => 'مدیر کل',
            'email' => 'province-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_migration_seeds_all_31_provinces(): void
    {
        $this->assertDatabaseCount('provinces', 31);
        $this->assertDatabaseHas('provinces', [
            'name' => 'مازندران',
            'is_active' => true,
        ]);
    }

    public function test_system_admin_can_create_and_update_province(): void
    {
        $this->actingAs($this->systemAdmin())
            ->from(route('provinces.index'))
            ->post(route('provinces.store'), [
                'name' => 'استان آزمایشی',
                'sort_order' => 50,
            ])
            ->assertRedirect(route('provinces.index'))
            ->assertSessionHas('success');

        $province = Province::where('name', 'استان آزمایشی')->firstOrFail();

        $this->actingAs(auth()->user())
            ->put(route('provinces.update', $province), [
                'name' => 'استان آزمایشی ویرایش‌شده',
                'sort_order' => 51,
            ])
            ->assertRedirect(route('provinces.index'));

        $this->assertDatabaseHas('provinces', [
            'id' => $province->id,
            'name' => 'استان آزمایشی ویرایش‌شده',
            'sort_order' => 51,
        ]);
    }

    public function test_non_system_admin_cannot_manage_provinces(): void
    {
        $user = User::create([
            'name' => 'مدیر شرکت',
            'email' => 'province-company-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('provinces.index'))->assertForbidden();
    }

    public function test_province_can_be_deactivated_without_deleting_visitor_history(): void
    {
        $province = Province::where('name', 'مازندران')->firstOrFail();
        $company = DistributionCompany::create([
            'code' => 'PROVINCE-TEST',
            'name' => 'شرکت تست استان',
        ]);
        $visitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'province_id' => $province->id,
            'visitor_code' => 'V-001',
            'first_name' => 'علی',
            'last_name' => 'آزمایشی',
        ]);

        $this->actingAs($this->systemAdmin())
            ->from(route('provinces.index'))
            ->post(route('provinces.toggle-status', $province))
            ->assertRedirect(route('provinces.index'));

        $this->assertDatabaseHas('provinces', [
            'id' => $province->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('visitors', [
            'id' => $visitor->id,
            'province_id' => $province->id,
        ]);
    }

    public function test_duplicate_province_name_is_rejected(): void
    {
        $this->actingAs($this->systemAdmin())
            ->from(route('provinces.index'))
            ->post(route('provinces.store'), [
                'name' => 'مازندران',
                'sort_order' => 1,
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('provinces', 31);
    }
}
