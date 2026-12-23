<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('general_targets', function (Blueprint $table) {
            $table->foreignId('brand_id')
                ->nullable()
                ->after('distribution_company_id')
                ->constrained('brands')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('general_targets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
        });
    }
};
