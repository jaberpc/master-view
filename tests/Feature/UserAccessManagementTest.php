<?php

namespace Tests\Feature;

use App\Models\DistributionCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccessManagementTest extends TestCase
{
    use RefreshDatabase;

    private function systemAdmin(): User
    {
        return User::create([
            'name' => 'مدیر سیستم',
            'email' => 'root@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
    }

    private function company(string $code): DistributionCompany
    {
        return DistributionCompany::create(['code' => $code, 'name' => 'شرکت ' . $code, 'is_active' => true]);
    }

    public function test_system_admin_can_open_user_access_page_and_sees_sidebar_menu(): void
    {
        $this->actingAs($this->systemAdmin())
            ->get(route('user-access.index'))
            ->assertOk()
            ->assertSee('کاربران و دسترسی‌ها')
            ->assertSee(route('user-access.index'));
    }

    public function test_company_admin_cannot_open_or_mutate_user_access_management(): void
    {
        $company = $this->company('ACCESS-DENY');
        $user = User::create([
            'name' => 'کارشناس',
            'email' => 'staff@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);
        $user->distributionCompanies()->attach($company->id);

        $this->actingAs($user)->get(route('user-access.index'))->assertForbidden();
        $this->actingAs($user)->post(route('user-access.store'), [])->assertForbidden();
    }

    public function test_system_admin_can_create_company_admin_scoped_to_multiple_companies(): void
    {
        $company = $this->company('ACCESS-CREATE');
        $secondCompany = $this->company('ACCESS-CREATE-2');

        $this->actingAs($this->systemAdmin())
            ->post(route('user-access.store'), [
                'name' => 'کارشناس شمال',
                'email' => 'north-admin@example.test',
                'password' => 'Strong-Password-123',
                'distribution_company_ids' => [$company->id, $secondCompany->id],
            ])
            ->assertRedirect(route('user-access.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'north-admin@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_COMPANY_ADMIN, $user->role);
        $this->assertTrue(Hash::check('Strong-Password-123', $user->password));
        $this->assertEqualsCanonicalizing([$company->id, $secondCompany->id], $user->distributionCompanies()->pluck('distribution_companies.id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_system_admin_can_update_company_admin_company_and_password(): void
    {
        $first = $this->company('ACCESS-FIRST');
        $second = $this->company('ACCESS-SECOND');
        $user = User::create([
            'name' => 'کارشناس اول',
            'email' => 'first-admin@example.test',
            'password' => 'Old-Password-123',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);
        $user->distributionCompanies()->attach($first->id);

        $this->actingAs($this->systemAdmin())
            ->put(route('user-access.update', $user), [
                'name' => 'کارشناس دوم',
                'email' => 'second-admin@example.test',
                'password' => 'New-Password-123',
                'distribution_company_ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('user-access.index'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('کارشناس دوم', $user->name);
        $this->assertSame('second-admin@example.test', $user->email);
        $this->assertTrue(Hash::check('New-Password-123', $user->password));
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $user->distributionCompanies()->pluck('distribution_companies.id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_system_admin_can_deactivate_company_admin_but_cannot_change_system_admin(): void
    {
        $company = $this->company('ACCESS-STATUS');
        $staff = User::create([
            'name' => 'کارشناس وضعیت',
            'email' => 'status-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);
        $staff->distributionCompanies()->attach($company->id);

        $this->actingAs($this->systemAdmin())
            ->post(route('user-access.toggle-status', $staff))
            ->assertRedirect(route('user-access.index'));

        $this->assertDatabaseHas('users', ['id' => $staff->id, 'is_active' => false]);

        $root = User::where('role', User::ROLE_SYSTEM_ADMIN)->firstOrFail();
        $this->actingAs(auth()->user())
            ->post(route('user-access.toggle-status', $root))
            ->assertNotFound();
    }
}
