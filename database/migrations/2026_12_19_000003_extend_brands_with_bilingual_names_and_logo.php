<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->string('persian_name', 150)->nullable()->after('name');
            $table->string('english_name', 150)->nullable()->after('persian_name');
            $table->string('logo_path', 255)->nullable()->after('english_name');
            $table->text('description')->nullable()->after('logo_path');
            $table->string('website_url', 255)->nullable()->after('description');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('website_url');
        });

        DB::table('brands')->whereNull('persian_name')->update(['persian_name' => DB::raw('name')]);
        DB::table('brands')->whereNull('english_name')->update(['english_name' => DB::raw('name')]);
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn(['persian_name', 'english_name', 'logo_path', 'description', 'website_url', 'sort_order']);
        });
    }
};
