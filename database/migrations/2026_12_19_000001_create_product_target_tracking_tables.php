<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('code', 80)->unique();
            $table->string('name', 255);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_company_id')
                ->constrained('distribution_companies')->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('title', 180);
            $table->decimal('target_quantity', 14, 3);
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['distribution_company_id', 'product_id', 'start_date', 'end_date'],
                'product_targets_company_product_period_unique'
            );
            $table->index(['product_id', 'start_date', 'end_date']);
        });

        Schema::create('product_target_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_filename', 255);
            $table->char('file_sha256', 64);
            $table->string('status', 20)->default('completed')->index();
            $table->unsignedInteger('row_count')->default(0);
            $table->timestamp('imported_at')->nullable();
            $table->json('error_summary')->nullable();
            $table->timestamps();

            $table->unique(
                ['product_target_id', 'file_sha256'],
                'product_target_import_target_hash_unique'
            );
            $table->index(['product_target_id', 'status', 'imported_at'], 'product_target_import_current_idx');
        });

        Schema::create('product_target_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_target_import_id')
                ->constrained('product_target_imports')->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->timestamps();

            $table->unique(
                ['product_target_import_id', 'visitor_id'],
                'product_target_sales_import_visitor_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_target_sales');
        Schema::dropIfExists('product_target_imports');
        Schema::dropIfExists('product_targets');
        Schema::dropIfExists('products');
    }
};
