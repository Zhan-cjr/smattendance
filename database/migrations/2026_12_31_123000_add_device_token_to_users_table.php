<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'device_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('device_token', 100)->nullable()->after('mobile_theme_scheme');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'device_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('device_token');
            });
        }
    }
};
