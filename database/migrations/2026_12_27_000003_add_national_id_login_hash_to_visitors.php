<?php

use App\\Models\\Visitor;
use App\\Services\\VisitorLoginIdentity;
use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitors', function (Blueprint $table) {
            $table->char('national_id_login_hash', 64)->nullable()->after('mobile_login_hash')->index();
        });

        Visitor::withTrashed()->whereNotNull('national_id')->chunkById(200, function ($visitors) {
            foreach ($visitors as $visitor) {
                $nationalId = VisitorLoginIdentity::digits((string) $visitor->national_id);
                if (preg_match('/^[0-9]{10}$/', $nationalId)) {
                    $visitor->forceFill([
                        'national_id_login_hash' => VisitorLoginIdentity::nationalIdHash($nationalId),
                    ])->save();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('visitors', function (Blueprint $table) {
            $table->dropIndex(['national_id_login_hash']);
            $table->dropColumn('national_id_login_hash');
        });
    }
};
