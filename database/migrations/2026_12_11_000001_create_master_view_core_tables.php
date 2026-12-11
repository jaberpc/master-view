<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribution_companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_company_id')
                ->constrained('distribution_companies')
                ->restrictOnDelete();
            $table->string('visitor_code', 50);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->text('national_id')->nullable();
            $table->text('mobile_number')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['distribution_company_id', 'visitor_code'],
                'visitors_company_code_unique'
            );
            $table->index(['last_name', 'first_name']);
        });

        Schema::create('distribution_company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_company_id')
                ->constrained('distribution_companies')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(
                ['distribution_company_id', 'user_id'],
                'distribution_company_user_unique'
            );
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('company_admin')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('visitor_id')
                ->nullable()
                ->unique()
                ->constrained('visitors')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['visitor_id']);
            $table->dropUnique(['visitor_id']);
            $table->dropColumn(['role', 'is_active', 'visitor_id']);
        });

        Schema::dropIfExists('distribution_company_user');
        Schema::dropIfExists('visitors');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('distribution_companies');
    }
};
