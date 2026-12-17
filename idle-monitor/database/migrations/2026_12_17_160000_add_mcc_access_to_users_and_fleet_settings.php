<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Expand users.role to VARCHAR(32) & add mcc_area
        if (Schema::hasTable('users')) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(32) NOT NULL DEFAULT 'fleet_manager'");

            if (!Schema::hasColumn('users', 'mcc_area')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('mcc_area', 32)->nullable()->after('role');
                    $table->index(['role', 'mcc_area'], 'users_role_mcc_area_idx');
                });
            }
        }

        // 2. Add mcc_area to fleet_settings & scope unique key per (fleet_date, shift, mcc_area, pc_code)
        if (Schema::hasTable('fleet_settings')) {
            if (!Schema::hasColumn('fleet_settings', 'mcc_area')) {
                Schema::table('fleet_settings', function (Blueprint $table) {
                    $table->string('mcc_area', 32)->notNull()->default('UMUM')->after('shift');
                });
            }

            $oldIdx = DB::select("SHOW INDEX FROM fleet_settings WHERE Key_name = 'fleet_settings_date_shift_pc_unique'");
            if (!empty($oldIdx)) {
                Schema::table('fleet_settings', function (Blueprint $table) {
                    $table->dropUnique('fleet_settings_date_shift_pc_unique');
                });
            }

            $newUnique = DB::select("SHOW INDEX FROM fleet_settings WHERE Key_name = 'fleet_settings_date_shift_area_pc_unique'");
            if (empty($newUnique)) {
                Schema::table('fleet_settings', function (Blueprint $table) {
                    $table->unique(['fleet_date', 'shift', 'mcc_area', 'pc_code'], 'fleet_settings_date_shift_area_pc_unique');
                });
            }

            $areaStatusIdx = DB::select("SHOW INDEX FROM fleet_settings WHERE Key_name = 'fleet_settings_date_shift_area_status_idx'");
            if (empty($areaStatusIdx)) {
                Schema::table('fleet_settings', function (Blueprint $table) {
                    $table->index(['fleet_date', 'shift', 'mcc_area', 'status'], 'fleet_settings_date_shift_area_status_idx');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fleet_settings')) {
            $areaStatusIdx = DB::select("SHOW INDEX FROM fleet_settings WHERE Key_name = 'fleet_settings_date_shift_area_status_idx'");
            if (!empty($areaStatusIdx)) {
                Schema::table('fleet_settings', function (Blueprint $table) {
                    $table->dropIndex('fleet_settings_date_shift_area_status_idx');
                });
            }

            $newUnique = DB::select("SHOW INDEX FROM fleet_settings WHERE Key_name = 'fleet_settings_date_shift_area_pc_unique'");
            if (!empty($newUnique)) {
                Schema::table('fleet_settings', function (Blueprint $table) {
                    $table->dropUnique('fleet_settings_date_shift_area_pc_unique');
                });
            }

            if (Schema::hasColumn('fleet_settings', 'mcc_area')) {
                Schema::table('fleet_settings', function (Blueprint $table) {
                    $table->dropColumn('mcc_area');
                });
            }
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'mcc_area')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_role_mcc_area_idx');
                $table->dropColumn('mcc_area');
            });
        }
    }
};
