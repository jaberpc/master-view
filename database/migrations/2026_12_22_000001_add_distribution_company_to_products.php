<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('distribution_company_id')
                ->nullable()
                ->after('id')
                ->constrained('distribution_companies')
                ->restrictOnDelete();
            $table->dropUnique('products_code_unique');
            $table->unique(
                ['distribution_company_id', 'code'],
                'products_company_code_unique'
            );
            $table->index(['distribution_company_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['distribution_company_id', 'is_active']);
            $table->dropUnique('products_company_code_unique');
            $table->dropForeign(['distribution_company_id']);
            $table->dropColumn('distribution_company_id');
            $table->unique('code', 'products_code_unique');
        });
    }
};
