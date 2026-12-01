<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah tabel master settingan fleet harian tanpa menyentuh tabel eksisting.
     */
    public function up(): void
    {
        if (!Schema::hasTable('fleet_settings')) {
            Schema::create('fleet_settings', function (Blueprint $table) {
                $table->id();
                $table->date('fleet_date');
                $table->string('shift', 32)->default('shift1');
                $table->string('pc_code', 64);
                $table->string('posisi', 120)->nullable();
                $table->string('status', 20)->default('RFU');
                $table->decimal('target_good', 5, 1)->nullable();
                $table->decimal('target_warn', 5, 1)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['fleet_date', 'shift', 'pc_code'], 'fleet_settings_date_shift_pc_unique');
                $table->index(['fleet_date', 'shift', 'status'], 'fleet_settings_date_shift_status_idx');
            });
        }

        if (!Schema::hasTable('fleet_setting_units')) {
            Schema::create('fleet_setting_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fleet_setting_id')
                    ->constrained('fleet_settings')
                    ->cascadeOnDelete();
                $table->string('hd_code', 64);
                $table->string('device_id', 100)->nullable();
                $table->timestamps();

                $table->unique(['fleet_setting_id', 'hd_code'], 'fleet_unit_unique');
                $table->index('device_id', 'fleet_unit_device_id_idx');
                $table->index('hd_code', 'fleet_unit_hd_code_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fleet_setting_units');
        Schema::dropIfExists('fleet_settings');
    }
};
