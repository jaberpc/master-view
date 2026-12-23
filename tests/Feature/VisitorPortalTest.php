<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\Product;
use App\Models\ProductTarget;
use App\Models\ProductTargetImport;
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
}
