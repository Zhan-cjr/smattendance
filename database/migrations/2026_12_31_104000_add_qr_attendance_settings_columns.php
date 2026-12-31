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
        if (!Schema::hasColumn('karyawan', 'absen_qrcode_only')) {
            Schema::table('karyawan', function (Blueprint $table) {
                $table->boolean('absen_qrcode_only')->default(false)->after('lock_location');
            });
        }

        if (!Schema::hasColumn('pengaturan_umum', 'qr_attendance_mode')) {
            Schema::table('pengaturan_umum', function (Blueprint $table) {
                $table->enum('qr_attendance_mode', ['dynamic', 'static'])->default('dynamic')->after('mobile_theme_scheme');
            });
        }

        if (!Schema::hasColumn('pengaturan_umum', 'qr_dynamic_interval')) {
            Schema::table('pengaturan_umum', function (Blueprint $table) {
                $table->unsignedInteger('qr_dynamic_interval')->default(60)->after('qr_attendance_mode');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('karyawan', 'absen_qrcode_only')) {
            Schema::table('karyawan', function (Blueprint $table) {
                $table->dropColumn('absen_qrcode_only');
            });
        }

        if (Schema::hasColumn('pengaturan_umum', 'qr_dynamic_interval')) {
            Schema::table('pengaturan_umum', function (Blueprint $table) {
                $table->dropColumn('qr_dynamic_interval');
            });
        }

        if (Schema::hasColumn('pengaturan_umum', 'qr_attendance_mode')) {
            Schema::table('pengaturan_umum', function (Blueprint $table) {
                $table->dropColumn('qr_attendance_mode');
            });
        }
    }
};
