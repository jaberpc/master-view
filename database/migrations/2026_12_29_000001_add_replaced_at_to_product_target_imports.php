<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_target_imports', function (Blueprint $table) {
            $table->timestamp('replaced_at')->nullable()->after('imported_at');
        });
    }

    public function down(): void
    {
        Schema::table('product_target_imports', function (Blueprint $table) {
            $table->dropColumn('replaced_at');
        });
    }
};
