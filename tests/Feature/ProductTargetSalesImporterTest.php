<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\Product;
use App\Models\ProductTarget;
use App\Models\User;
use App\Models\Visitor;
use App\Services\ProductTargetSalesImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductTargetSalesImporterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-02 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function fixture(): array
    {
        $company = DistributionCompany::create([
            'code' => 'DC-01',
            'name' => 'شرکت پخش نمونه',
        ]);
        $brand = Brand::create(['code' => 'BR-01', 'name' => 'اکشن']);
        $product = Product::create([
            'brand_id' => $brand->id,
            'code' => 'AVE_17000102',
            'name' => 'آدامس جغدی اکشن',
        ]);
        $target = ProductTarget::create([
            'distribution_company_id' => $company->id,
            'product_id' => $product->id,
            'title' => 'تارگت آدامس جغدی',
            'target_quantity' => 100,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-05',
        ]);
        $firstVisitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => 'SYS-370',
            'report_visitor_code' => '453-نیما اصغری_r',
            'first_name' => 'هادی',
            'last_name' => 'رستمی',
        ]);
        $secondVisitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => 'SYS-371',
            'report_visitor_code' => '371',
            'first_name' => 'علی',
            'last_name' => 'نمونه',
        ]);

        return [$target, $firstVisitor, $secondVisitor, User::factory()->create()];
    }

    public function test_latest_upload_replaces_previous_visitor_sales_snapshot(): void
    {
        [$target, $firstVisitor, $secondVisitor, $user] = $this->fixture();
        $importer = app(ProductTargetSalesImporter::class);

        $first = $importer->append($target, $user, 'first.xlsx', hash('sha256', 'first'), [
            ['product_code' => 'AVE_17000102', 'visitor_code' => '453-نيما اصغری_R', 'quantity' => 5],
            ['product_code' => 'AVE_17000102', 'visitor_code' => '371', 'quantity' => 2],
        ]);

        Carbon::setTestNow('2026-11-03 10:00:00');
        $second = $importer->append($target, $user, 'second.xlsx', hash('sha256', 'second'), [
            ['product_code' => 'AVE_17000102', 'visitor_code' => '453-نیما اصغری_r', 'quantity' => 3],
            ['product_code' => 'AVE_17000102', 'visitor_code' => '371', 'quantity' => 4],
        ]);

        $this->assertDatabaseHas('product_target_imports', ['id' => $first->id, 'status' => 'superseded']);
        $this->assertDatabaseHas('product_target_imports', ['id' => $second->id, 'status' => 'completed']);
        $this->assertSame(3.0, (float) $firstVisitor->productTargetSales()->sum('quantity'));
        $this->assertSame(4.0, (float) $secondVisitor->productTargetSales()->sum('quantity'));
        $this->assertDatabaseCount('product_target_sales', 4);
    }

    public function test_same_file_cannot_be_imported_twice_for_the_same_target(): void
    {
        [$target, $firstVisitor, , $user] = $this->fixture();
        $importer = app(ProductTargetSalesImporter::class);
        $hash = hash('sha256', 'same-file');
        $rows = [['product_code' => 'AVE_17000102', 'visitor_code' => '453-نيما اصغری_r', 'quantity' => 5]];

        $importer->append($target, $user, 'daily.xlsx', $hash, $rows);

        try {
            $importer->append($target, $user, 'daily-copy.xlsx', $hash, $rows);
            $this->fail('Expected duplicate file validation exception.');
        } catch (ValidationException) {
            $this->assertSame(5.0, (float) $firstVisitor->productTargetSales()->sum('quantity'));
            $this->assertDatabaseCount('product_target_imports', 1);
        }
    }

    public function test_upload_outside_target_period_is_rejected(): void
    {
        [$target, , , $user] = $this->fixture();
        Carbon::setTestNow('2026-11-06 09:00:00');

        try {
            app(ProductTargetSalesImporter::class)->append(
                $target,
                $user,
                'late.xlsx',
                hash('sha256', 'late'),
                [['product_code' => 'AVE_17000102', 'visitor_code' => '370', 'quantity' => 5]]
            );
            $this->fail('Expected expired target validation exception.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('product_target_imports', 0);
            $this->assertDatabaseCount('product_target_sales', 0);
        }
    }

    public function test_product_mismatch_rejects_upload_without_partial_data(): void
    {
        [$target, , , $user] = $this->fixture();

        try {
            app(ProductTargetSalesImporter::class)->append($target, $user, 'wrong-product.xlsx', hash('sha256', 'wrong'), [
                ['product_code' => 'WRONG-CODE', 'visitor_code' => '370', 'quantity' => 9],
            ]);
            $this->fail('Expected product mismatch validation exception.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('product_target_imports', 0);
            $this->assertDatabaseCount('product_target_sales', 0);
        }
    }

    public function test_unknown_visitor_rejects_upload_without_partial_data(): void
    {
        [$target, , , $user] = $this->fixture();

        try {
            app(ProductTargetSalesImporter::class)->append($target, $user, 'unknown-visitor.xlsx', hash('sha256', 'unknown'), [
                ['product_code' => 'AVE_17000102', 'visitor_code' => '999', 'quantity' => 2],
            ]);
            $this->fail('Expected unknown visitor validation exception.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('product_target_imports', 0);
            $this->assertDatabaseCount('product_target_sales', 0);
        }
    }
}
