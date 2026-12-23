<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'مدیر کل',
            'email' => 'product-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
    }

    private function company(string $code): DistributionCompany
    {
        return DistributionCompany::create([
            'code' => $code,
            'name' => 'شرکت ' . $code,
            'is_active' => true,
        ]);
    }

    private function brand(): Brand
    {
        return Brand::create([
            'code' => 'BRAND-A',
            'name' => 'Brand A',
            'persian_name' => 'برند الف',
            'english_name' => 'Brand A',
            'is_active' => true,
        ]);
    }

    public function test_same_product_code_is_allowed_for_different_distribution_companies(): void
    {
        $first = $this->company('PROD-A');
        $second = $this->company('PROD-B');
        $brand = $this->brand();

        $this->actingAs($this->admin())->post(route('products.store'), [
            'distribution_company_id' => $first->id,
            'brand_id' => $brand->id,
            'code' => '1001',
            'name' => 'محصول اول',
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $this->post(route('products.store'), [
            'distribution_company_id' => $second->id,
            'brand_id' => $brand->id,
            'code' => '1001',
            'name' => 'محصول دوم',
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $this->assertDatabaseCount('products', 2);
    }

    public function test_duplicate_product_code_is_rejected_within_same_company(): void
    {
        $company = $this->company('PROD-C');
        $brand = $this->brand();

        Product::create([
            'distribution_company_id' => $company->id,
            'brand_id' => $brand->id,
            'code' => '2001',
            'name' => 'محصول موجود',
        ]);

        $this->actingAs($this->admin())->from(route('products.index'))
            ->post(route('products.store'), [
                'distribution_company_id' => $company->id,
                'brand_id' => $brand->id,
                'code' => '2001',
                'name' => 'محصول تکراری',
            ])->assertSessionHasErrors('code');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_company_admin_can_only_list_and_create_products_for_linked_companies(): void
    {
        $allowed = $this->company('PROD-D');
        $blocked = $this->company('PROD-E');
        $brand = $this->brand();
        $user = User::create([
            'name' => 'مدیر شرکت',
            'email' => 'product-company@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);
        $user->distributionCompanies()->attach($allowed->id);

        Product::create([
            'distribution_company_id' => $blocked->id,
            'brand_id' => $brand->id,
            'code' => '3001',
            'name' => 'محصول خارج از دسترسی',
        ]);

        $this->actingAs($user)->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('محصول خارج از دسترسی');

        $this->actingAs($user)->post(route('products.store'), [
            'distribution_company_id' => $blocked->id,
            'brand_id' => $brand->id,
            'code' => '3002',
            'name' => 'محصول غیرمجاز',
        ])->assertSessionHasErrors('distribution_company_id');
    }

    public function test_target_product_must_belong_to_selected_distribution_company(): void
    {
        $first = $this->company('PROD-F');
        $second = $this->company('PROD-G');
        $brand = $this->brand();
        $product = Product::create([
            'distribution_company_id' => $first->id,
            'brand_id' => $brand->id,
            'code' => '4001',
            'name' => 'محصول شرکت اول',
        ]);

        $this->actingAs($this->admin())->from(route('product-targets.index'))
            ->post(route('product-targets.store'), [
                'distribution_company_id' => $second->id,
                'product_id' => $product->id,
                'title' => 'تارگت آزمایشی',
                'target_quantity' => 100,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
            ])->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('product_targets', 0);
    }
}
