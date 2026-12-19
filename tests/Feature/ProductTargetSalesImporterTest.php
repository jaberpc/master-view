<?php

namespace Tests\\Feature;

use App\\Models\\Brand;
use App\\Models\\DistributionCompany;
use App\\Models\\Product;
use App\\Models\\ProductTarget;
use App\\Models\\User;
use App\\Models\\Visitor;
use App\\Services\\ProductTargetSalesImporter;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Validation\\ValidationException;
use Tests\\TestCase;

class ProductTargetSalesImporterTest extends TestCase
{
    use RefreshDatabase;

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
            'end_date' => '2026-11-30',
        ]);
        $firstVisitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => '370',
            'first_name' => 'هادی',
            'last_name' => 'رستمی',
        ]);
        $secondVisitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => '371',
            'first_name' => 'علی',
            'last_name' => 'نمونه',
        ]);

        return [$target, $firstVisitor, $secondVisitor, User::factory()->create()];
    }

    public function test_valid_upload_replaces_the_previous_sales_snapshot(): void
    {
        [$target, $firstVisitor, $secondVisitor, $user] = $this->fixture();
        $importer = app(ProductTargetSalesImporter::class);

        $first = $importer->replace($target, $user, 'first.xlsx', hash('sha256', 'first'), [
            ['product_code' => 'AVE_17000102', 'visitor_code' => '370', 'quantity' => 5],
            ['product_code' => 'AVE_17000102', 'visitor_code' => '371', 'quantity' => 3],
        ]);

        $second = $importer->replace($target, $user, 'second.xlsx', hash('sha256', 'second'), [
            ['product_code' => 'AVE_17000102', 'visitor_code' => '370', 'quantity' => 7],
        ]);

        $this->assertDatabaseHas('product_target_imports', [
            'id' => $first->id,
            'status' => 'replaced',
        ]);
        $this->assertDatabaseHas('product_target_imports', [
            'id' => $second->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('product_target_sales', [
            'product_target_import_id' => $second->id,
            'visitor_id' => $firstVisitor->id,
            'quantity' => 7,
        ]);
        $this->assertDatabaseMissing('product_target_sales', [
            'product_target_import_id' => $first->id,
            'visitor_id' => $secondVisitor->id,
        ]);
        $this->assertDatabaseCount('product_target_sales', 1);
    }

    public function test_product_mismatch_rejects_upload_and_preserves_previous_sales(): void
    {
        [$target, $firstVisitor, , $user] = $this->fixture();
        $importer = app(ProductTargetSalesImporter::class);

        $existing = $importer->replace($target, $user, 'valid.xlsx', hash('sha256', 'valid'), [
            ['product_code' => 'AVE_17000102', 'visitor_code' => '370', 'quantity' => 5],
        ]);

        try {
            $importer->replace($target, $user, 'wrong-product.xlsx', hash('sha256', 'wrong'), [
                ['product_code' => 'WRONG-CODE', 'visitor_code' => '370', 'quantity' => 9],
            ]);
            $this->fail('Expected product mismatch validation exception.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('product_target_sales', [
                'product_target_import_id' => $existing->id,
                'visitor_id' => $firstVisitor->id,
                'quantity' => 5,
            ]);
            $this->assertDatabaseHas('product_target_imports', [
                'id' => $existing->id,
                'status' => 'completed',
            ]);
        }
    }

    public function test_unknown_visitor_rejects_upload_and_preserves_previous_sales(): void
    {
        [$target, $firstVisitor, , $user] = $this->fixture();
        $importer = app(ProductTargetSalesImporter::class);

        $existing = $importer->replace($target, $user, 'valid.xlsx', hash('sha256', 'valid'), [
            ['product_code' => 'AVE_17000102', 'visitor_code' => '370', 'quantity' => 5],
        ]);

        try {
            $importer->replace($target, $user, 'unknown-visitor.xlsx', hash('sha256', 'unknown'), [
                ['product_code' => 'AVE_17000102', 'visitor_code' => '999', 'quantity' => 2],
            ]);
            $this->fail('Expected unknown visitor validation exception.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('product_target_sales', [
                'product_target_import_id' => $existing->id,
                'visitor_id' => $firstVisitor->id,
                'quantity' => 5,
            ]);
        }
    }
}
