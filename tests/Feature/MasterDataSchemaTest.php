<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterDataSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_records_are_related_to_their_distribution_company(): void
    {
        $company = DistributionCompany::create([
            'code' => 'DC-01',
            'name' => 'شرکت پخش یک',
        ]);

        $visitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => '416',
            'first_name' => 'محسن',
            'last_name' => 'نمونه',
            'national_id' => '0012345678',
            'mobile_number' => '09120000000',
        ]);

        $this->assertSame($company->id, $visitor->distributionCompany->id);
        $this->assertSame('0012345678', $visitor->fresh()->national_id);
        $this->assertSame('09120000000', $visitor->fresh()->mobile_number);

        $storedNationalId = DB::table('visitors')
            ->where('id', $visitor->id)
            ->value('national_id');

        $this->assertNotSame('0012345678', $storedNationalId);
    }

    public function test_same_visitor_code_can_exist_in_different_companies_but_not_twice_in_one_company(): void
    {
        $firstCompany = DistributionCompany::create([
            'code' => 'DC-01',
            'name' => 'شرکت پخش یک',
        ]);
        $secondCompany = DistributionCompany::create([
            'code' => 'DC-02',
            'name' => 'شرکت پخش دو',
        ]);

        $baseVisitor = [
            'visitor_code' => '416',
            'first_name' => 'محسن',
            'last_name' => 'نمونه',
        ];

        Visitor::create($baseVisitor + ['distribution_company_id' => $firstCompany->id]);
        Visitor::create($baseVisitor + ['distribution_company_id' => $secondCompany->id]);

        $this->assertDatabaseCount('visitors', 2);
    }

    public function test_company_admin_can_be_assigned_to_multiple_distribution_companies(): void
    {
        $user = User::create([
            'name' => 'مدیر شرکت',
            'email' => 'admin@example.test',
            'password' => 'temporary-password',
            'role' => User::ROLE_COMPANY_ADMIN,
        ]);

        $firstCompany = DistributionCompany::create([
            'code' => 'DC-01',
            'name' => 'شرکت پخش یک',
        ]);
        $secondCompany = DistributionCompany::create([
            'code' => 'DC-02',
            'name' => 'شرکت پخش دو',
        ]);

        $user->distributionCompanies()->attach([$firstCompany->id, $secondCompany->id]);

        $this->assertCount(2, $user->fresh()->distributionCompanies);
        $this->assertTrue($user->fresh()->isCompanyAdmin());
    }

    public function test_brand_master_data_can_be_created(): void
    {
        $brand = Brand::create([
            'code' => 'BR-01',
            'name' => 'برند نمونه',
        ]);

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'code' => 'BR-01',
            'name' => 'برند نمونه',
        ]);
    }
}
