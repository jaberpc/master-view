<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_targets', function (Blueprint $table) {
            $table->decimal('reward_amount', 14, 2)->default(0)->after('target_quantity');
        });

        Schema::create('product_target_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_target_id')->constrained('product_targets')->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained('visitors')->restrictOnDelete();
            $table->decimal('target_quantity', 14, 3);
            $table->timestamps();
            $table->unique(['product_target_id', 'visitor_id'], 'product_target_visitor_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_target_visitors');
        Schema::table('product_targets', function (Blueprint $table) {
            $table->dropColumn('reward_amount');
        });
    }
};
