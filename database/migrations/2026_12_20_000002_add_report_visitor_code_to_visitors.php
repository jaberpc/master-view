<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitors', function (Blueprint $table) {
            $table->string('report_visitor_code', 50)->nullable()->after('visitor_code');
            $table->unique(
                ['distribution_company_id', 'report_visitor_code'],
                'visitors_company_report_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('visitors', function (Blueprint $table) {
            $table->dropUnique('visitors_company_report_code_unique');
            $table->dropColumn('report_visitor_code');
        });
    }
};
