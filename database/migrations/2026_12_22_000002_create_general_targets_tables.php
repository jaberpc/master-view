<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('general_targets', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->foreignId('distribution_company_id')->constrained('distribution_companies')->restrictOnDelete();
            $table->string('target_type', 30)->default('carton');
            $table->string('status', 30)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['distribution_company_id', 'status']);
        });

        Schema::create('general_target_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('general_target_id')->constrained('general_targets')->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained('visitors')->restrictOnDelete();
            $table->decimal('target_cartons', 14, 3);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['general_target_id', 'visitor_id'], 'general_target_visitor_unique');
        });

        Schema::create('general_target_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('general_target_id')->constrained('general_targets')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_filename', 255);
            $table->char('file_sha256', 64);
            $table->unsignedInteger('row_count')->default(0);
            $table->string('status', 20)->default('completed');
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
            $table->unique(['general_target_id', 'file_sha256'], 'general_target_import_hash_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('general_target_imports');
        Schema::dropIfExists('general_target_visitors');
        Schema::dropIfExists('general_targets');
    }
};