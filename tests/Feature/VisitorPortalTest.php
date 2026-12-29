<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\GeneralTarget;
use App\Models\GeneralTargetImport;
use App\Models\GeneralTargetSale;
use App\Models\GeneralTargetVisitor;
use App\Models\DistributionCompany;
use App\Models\Product;
use App\Models\ProductTarget;
use App\Models\ProductTargetImport;
use App\Models\ProductTargetSale;
use App\Models\User;
use App\Models\Visitor;
use App\Services\VisitorLoginIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function visitorFixture(string $code = 'VIS-01'): array
    {
        $company = DistributionCompany::create(['code' => 'CO-'.$code, 'name' => 'شرکت '.$code]);
        $visitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => $code,
            'report_visitor_code' => $code,
            'first_name' => 'علی',
            'last_name' => 'رضایی',
            'mobile_number' => '09123456789',
            'mobile_login_hash' => VisitorLoginIdentity::hash('09123456789'),
            'is_active' => true,
        ]);
        $user = $visitor->user()->create([
            'name' => 'علی رضایی',
            'email' => null,
            'password' => '1234567890',
            'role' => User::ROLE_VISITOR,
            'is_active' => true,
        ]);
        $user->forceFill(['first_login_completed_at' => now(), 'mobile_verified_at' => now()])->save();

        return [$company, $visitor, $user];
    }

    public function test_visitor_dashboard_loads_and_admin_cannot_access_visitor_portal(): void
    {
        [, , $user] = $this->visitorFixture();
        $this->actingAs($user)->get(route('visitor.home'))->assertOk()->assertSee('تارگت‌های فعال');

        $admin = User::create([
            'name' => 'مدیر',
            'email' => 'portal-admin@example.test',
            'password' => 'secret',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
        $this->actingAs($admin)->get(route('visitor.home'))->assertForbidden();
    }

    public function test_visitor_target_detail_is_scoped_to_the_visitors_company(): void
    {
        [$company, , $user] = $this->visitorFixture('VIS-02');
        $brand = Brand::create(['code' => 'BR-PORTAL', 'name' => 'برند نمونه']);
        $product = Product::create(['brand_id' => $brand->id, 'code' => 'P-PORTAL', 'name' => 'محصول نمونه']);
        $target = ProductTarget::create([
            'distribution_company_id' => $company->id,
            'product_id' => $product->id,
            'title' => 'تارگت قابل مشاهده',
            'target_quantity' => 100,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('visitor.targets.show', $target))
            ->assertOk()
            ->assertSee('تارگت قابل مشاهده');

        $otherCompany = DistributionCompany::create(['code' => 'CO-OTHER', 'name' => 'شرکت دیگر']);
        $otherTarget = ProductTarget::create([
            'distribution_company_id' => $otherCompany->id,
            'product_id' => $product->id,
            'title' => 'تارگت محرمانه شرکت دیگر',
            'target_quantity' => 50,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('visitor.targets.show', $otherTarget))->assertNotFound();
    }

    public function test_visitor_reports_and_profile_pages_render(): void
    {
        [, , $user] = $this->visitorFixture('VIS-03');
        $this->actingAs($user)->get(route('visitor.profile'))->assertOk()->assertSee('پروفایل من');
        $this->actingAs($user)->get(route('visitor.reports'))->assertOk()->assertSee('گزارش‌های فروش');
        $this->actingAs($user)->get(route('visitor.notifications'))->assertOk()->assertSee('اعلان جدیدی ندارید');
    }

    public function test_dashboard_counts_only_active_allocated_general_targets_and_rewards_only_completed_targets(): void
    {
        [$company, $visitor, $user] = $this->visitorFixture('VIS-REWARD');
        $brand = Brand::create(['code' => 'BR-REWARD', 'name' => 'برند پاداش']);
        $product = Product::create(['brand_id' => $brand->id, 'code' => 'P-REWARD', 'name' => 'محصول پاداش']);

        $makeGeneralTarget = function (string $title, float $quantity, float $reward, string $status = 'active') use ($company, $visitor, $brand) {
            $target = GeneralTarget::create([
                'title' => $title,
                'distribution_company_id' => $company->id,
                'brand_id' => $brand->id,
                'target_type' => 'carton',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDays(5)->toDateString(),
                'reward_amount' => $reward,
                'status' => $status,
            ]);
            GeneralTargetVisitor::create([
                'general_target_id' => $target->id,
                'visitor_id' => $visitor->id,
                'target_cartons' => $quantity,
                'is_active' => true,
            ]);
            return $target;
        };

        $first = $makeGeneralTarget('تارگت اول', 100, 90000);
        $second = $makeGeneralTarget('تارگت دوم', 200, 150000);
        $makeGeneralTarget('تارگت غیرفعال', 10, 50000, 'inactive');
        $deleted = $makeGeneralTarget('تارگت حذف‌شده', 10, 70000);
        $deleted->delete();

        foreach ([$first, $second] as $index => $target) {
            $import = GeneralTargetImport::create([
                'general_target_id' => $target->id,
                'original_filename' => 'sales-'.$index.'.csv',
                'file_sha256' => hash('sha256', 'general-reward-sales-'.$index),
                'status' => 'completed',
                'row_count' => 1,
                'imported_at' => now(),
            ]);
            GeneralTargetSale::create([
                'general_target_import_id' => $import->id,
                'visitor_id' => $visitor->id,
                'quantity' => 100,
            ]);
        }

        $this->actingAs($user)->get(route('visitor.home'))
            ->assertOk()
            ->assertSee('تارگت اول')
            ->assertSee('تارگت دوم')
            ->assertDontSee('تارگت غیرفعال')
            ->assertDontSee('تارگت حذف‌شده')
            ->assertSee('90,000');

        // One of two active targets is achieved: only its reward is earned.
        $this->assertSame(2, GeneralTarget::query()->where('status', 'active')->count());

        foreach ([$first, $second] as $index => $target) {
            $secondImport = GeneralTargetImport::create([
                'general_target_id' => $target->id,
                'original_filename' => 'sales-second-'.$index.'.csv',
                'file_sha256' => hash('sha256', 'general-reward-sales-second-'.$index),
                'status' => 'completed',
                'row_count' => 1,
                'imported_at' => now(),
            ]);
            GeneralTargetSale::create([
                'general_target_import_id' => $secondImport->id,
                'visitor_id' => $visitor->id,
                'quantity' => 200,
            ]);
        }

        // The second upload is a replacement snapshot: 200 cartons per target, not 100 + 200.
        $this->actingAs($user)->get(route('visitor.home'))
            ->assertOk()
            ->assertSee('240,000');
    }

    public function test_visitor_reports_include_general_coverage_and_carton_targets_as_separate_metrics(): void
    {
        [$company, $visitor, $user] = $this->visitorFixture('VIS-GENERAL-REPORT');
        $brand = Brand::create(['code' => 'BR-GENERAL-REPORT', 'name' => 'برند گزارش']);
        foreach ([
            ['title' => 'گزارش پوشش مشتری', 'type' => 'coverage', 'target' => 80, 'actual' => 60],
            ['title' => 'گزارش فروش کارتن', 'type' => 'carton', 'target' => 120, 'actual' => 90],
        ] as $index => $fixture) {
            $target = GeneralTarget::create([
                'title' => $fixture['title'],
                'distribution_company_id' => $company->id,
                'brand_id' => $brand->id,
                'target_type' => $fixture['type'],
                'start_date' => now()->startOfMonth()->toDateString(),
                'end_date' => now()->endOfMonth()->toDateString(),
                'reward_amount' => 100000,
                'status' => 'active',
            ]);
            GeneralTargetVisitor::create([
                'general_target_id' => $target->id,
                'visitor_id' => $visitor->id,
                'target_cartons' => $fixture['target'],
                'is_active' => true,
            ]);
            $import = GeneralTargetImport::create([
                'general_target_id' => $target->id,
                'original_filename' => 'report-'.$index.'.csv',
                'file_sha256' => hash('sha256', 'general-report-'.$index),
                'status' => 'completed',
                'row_count' => 1,
                'imported_at' => now(),
            ]);
            GeneralTargetSale::create([
                'general_target_import_id' => $import->id,
                'visitor_id' => $visitor->id,
                'quantity' => $fixture['actual'],
            ]);
        }

        $this->actingAs($user)->get(route('visitor.reports'))
            ->assertOk()
            ->assertSee('گزارش پوشش مشتری')
            ->assertSee('گزارش فروش کارتن')
            ->assertSee('60')
            ->assertSee('90')
            ->assertSee('مشتری')
            ->assertSee('کارتن');
    }

}
