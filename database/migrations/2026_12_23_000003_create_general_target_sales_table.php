<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('general_target_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('general_target_import_id')->constrained('general_target_imports')->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained('visitors')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->timestamps();
            $table->unique(['general_target_import_id', 'visitor_id'], 'general_target_sale_import_visitor_unique');
        });

        Schema::table('general_target_imports', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->string('void_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('general_target_imports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['voided_at', 'void_reason']);
        });
        Schema::dropIfExists('general_target_sales');
    }
};
