<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('first_login_completed_at')->nullable()->after('last_login_at');
        });

        Schema::create('visitor_auth_settings', function (Blueprint $table) {
            $table->id();
            $table->string('default_password_hash')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('visitor_login_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_id')->constrained()->cascadeOnDelete();
            $table->char('code_hash', 64);
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
            $table->index(['visitor_id', 'consumed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_login_otps');
        Schema::dropIfExists('visitor_auth_settings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('first_login_completed_at');
        });
    }
};
