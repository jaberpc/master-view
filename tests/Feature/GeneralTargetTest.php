<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\GeneralTarget;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeneralTargetTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'general-target-admin@example.test'], [
            'name' => 'مدیر کل',
            'password' => 'temporary-password',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_general_carton_target_in_awaiting_file_state(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-01', 'name' => 'شرکت تارگت']);
        $brand = Brand::create(['code' => 'GT-BR-01', 'name' => 'دکتربن']);
        $this->actingAs($this->admin())
            ->post(route('general-targets.store'), [
                'title' => 'تارگت زمستان',
                'distribution_company_id' => $company->id,
                'brand_id' => $brand->id,
                'target_type' => 'carton',
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'reward_amount' => 5000000,
            ])
            ->assertRedirect(route('general-targets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('general_targets', [
            'title' => 'تارگت زمستان',
            'distribution_company_id' => $company->id,
            'brand_id' => $brand->id,
            'target_type' => 'carton',
            'start_date' => '2026-12-01 00:00:00',
            'end_date' => '2026-12-31 00:00:00',
            'reward_amount' => 5000000,
            'status' => 'awaiting_file',
        ]);
        $this->assertDatabaseCount('general_target_visitors', 0);
    }

    public function test_carton_target_requires_an_active_brand(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-BRAND', 'name' => 'شرکت برند']);
        $this->actingAs($this->admin())->post(route('general-targets.store'), [
            'title' => 'تارگت بدون برند',
            'distribution_company_id' => $company->id,
            'target_type' => 'carton',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'reward_amount' => 5000000,
        ])->assertSessionHasErrors('brand_id');

        $this->assertDatabaseCount('general_targets', 0);
    }

    public function test_company_admin_cannot_create_target_for_unlinked_company(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-02', 'name' => 'شرکت غیرمجاز']);
        $admin = User::create([
            'name' => 'مدیر شرکت',
            'email' => 'general-target-company@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);
        $this->actingAs($admin)->post(route('general-targets.store'), [
            'title' => 'تارگت غیرمجاز',
            'distribution_company_id' => $company->id,
            'target_type' => 'carton',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'reward_amount' => 5000000,
        ])->assertSessionHasErrors('distribution_company_id');
        $this->assertDatabaseCount('general_targets', 0);
    }

    public function test_general_target_page_supports_search_and_status_filter(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-03', 'name' => 'شرکت جستجو']);
        GeneralTarget::create([
            'title' => 'تارگت قابل جستجو',
            'distribution_company_id' => $company->id,
            'target_type' => 'carton',
            'status' => 'awaiting_file',
        ]);
        $this->actingAs($this->admin())
            ->get(route('general-targets.index', ['q' => 'قابل جستجو', 'status' => 'awaiting_file']))
            ->assertOk()
            ->assertSee('تارگت قابل جستجو');
    }

    public function test_unfinalized_target_cannot_be_toggled_active_or_inactive(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-04', 'name' => 'شرکت وضعیت']);
        $target = GeneralTarget::create([
            'title' => 'تارگت در انتظار',
            'distribution_company_id' => $company->id,
            'target_type' => 'carton',
            'status' => 'awaiting_file',
        ]);
        $this->actingAs($this->admin())
            ->post(route('general-targets.toggle-status', $target))
            ->assertStatus(409);
        $this->assertDatabaseHas('general_targets', ['id' => $target->id, 'status' => 'awaiting_file']);
    }

    public function test_target_is_soft_deleted_and_system_admin_can_restore_it(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-05', 'name' => 'شرکت زباله‌دان']);
        $target = GeneralTarget::create([
            'title' => 'تارگت قابل بازیابی',
            'distribution_company_id' => $company->id,
            'target_type' => 'carton',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin())
            ->delete(route('general-targets.destroy', $target))
            ->assertRedirect();

        $this->assertSoftDeleted('general_targets', ['id' => $target->id]);

        $this->actingAs($this->admin())
            ->post(route('general-targets.restore', $target->id))
            ->assertRedirect();

        $this->assertDatabaseHas('general_targets', ['id' => $target->id, 'deleted_at' => null]);
    }

    public function test_system_admin_can_permanently_delete_a_target_from_trash(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-06', 'name' => 'شرکت حذف دائمی']);
        $target = GeneralTarget::create([
            'title' => 'تارگت حذف دائمی',
            'distribution_company_id' => $company->id,
            'target_type' => 'carton',
            'status' => 'inactive',
        ]);
        $target->delete();

        $this->actingAs($this->admin())
            ->delete(route('general-targets.force-destroy', $target->id))
            ->assertRedirect(route('general-targets.index', ['trash' => 1]));

        $this->assertDatabaseMissing('general_targets', ['id' => $target->id]);
    }

    public function test_admin_can_create_general_customer_coverage_target_with_required_brand(): void
    {
        $company = DistributionCompany::create(['code' => 'GT-COV-01', 'name' => 'شرکت پوشش']);
        $brand = Brand::create(['code' => 'GT-COV-BR', 'name' => 'برند پوشش']);

        $this->actingAs($this->admin())
            ->post(route('general-targets.store'), [
                'title' => 'تارگت پوشش مشتری',
                'distribution_company_id' => $company->id,
                'brand_id' => $brand->id,
                'target_type' => 'coverage',
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'reward_amount' => 2500000,
            ])
            ->assertRedirect(route('general-targets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('general_targets', [
            'title' => 'تارگت پوشش مشتری',
            'distribution_company_id' => $company->id,
            'brand_id' => $brand->id,
            'target_type' => 'coverage',
            'status' => 'awaiting_file',
        ]);
    }

}