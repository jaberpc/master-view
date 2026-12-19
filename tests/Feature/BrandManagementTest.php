<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BrandManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'مدیر کل',
            'email' => 'brand-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_system_admin_can_create_a_bilingual_brand_with_logo(): void
    {
        $this->actingAs($this->admin())
            ->post(route('brands.store'), [
                'code' => 'ACTION',
                'persian_name' => 'اکشن',
                'english_name' => 'Action',
                'logo' => UploadedFile::fake()->createWithContent('action.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lS8AAAAASUVORK5CYII=')),
                'description' => 'نمونه توضیحات',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('brands.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('brands', [
            'code' => 'ACTION',
            'name' => 'Action',
            'persian_name' => 'اکشن',
            'english_name' => 'Action',
            'is_active' => true,
        ]);

        $brand = Brand::where('code', 'ACTION')->firstOrFail();
        $this->assertStringStartsWith('brand-logos/', $brand->logo_path);
    }

    public function test_non_system_admin_cannot_manage_brands(): void
    {
        $user = User::create([
            'name' => 'مدیر شرکت',
            'email' => 'brand-company-admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('brands.index'))->assertForbidden();
    }

    public function test_logo_is_required_when_creating_a_brand(): void
    {
        $this->actingAs($this->admin())
            ->from(route('brands.index'))
            ->post(route('brands.store'), [
                'code' => 'NOLOGO',
                'persian_name' => 'بدون لوگو',
                'english_name' => 'No Logo',
            ])
            ->assertSessionHasErrors('logo');

        $this->assertDatabaseMissing('brands', ['code' => 'NOLOGO']);
    }

    public function test_brand_can_be_deactivated_without_deleting_it(): void
    {
        $brand = Brand::create([
            'code' => 'TEST-BRAND',
            'name' => 'Test Brand',
            'persian_name' => 'برند آزمایشی',
            'english_name' => 'Test Brand',
        ]);

        $this->actingAs($this->admin())
            ->post(route('brands.toggle-status', $brand))
            ->assertRedirect(route('brands.index'));

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'is_active' => false,
            'deleted_at' => null,
        ]);
    }
}
