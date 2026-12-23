<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('general_targets', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('target_type');
            $table->date('end_date')->nullable()->after('start_date');
            $table->decimal('reward_amount', 14, 2)->default(0)->after('end_date');
            $table->index(['status', 'start_date', 'end_date'], 'general_targets_status_period_idx');
        });
    }

    public function down(): void
    {
        Schema::table('general_targets', function (Blueprint $table) {
            $table->dropIndex('general_targets_status_period_idx');
            $table->dropColumn(['start_date', 'end_date', 'reward_amount']);
        });
    }
};