<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mine_plan_layers')) {
            Schema::create('mine_plan_layers', function (Blueprint $table) {
                $table->id();
                $table->string('mcc_area', 32)->default('ALL')->index();
                $table->string('file_name', 255);
                $table->string('file_path', 500);
                $table->string('mime_type', 100)->nullable();
                $table->string('file_ext', 16)->nullable();
                $table->decimal('bounds_sw_lat', 10, 7)->default(1.012388);
                $table->decimal('bounds_sw_lng', 10, 7)->default(117.671560);
                $table->decimal('bounds_ne_lat', 10, 7)->default(1.064203);
                $table->decimal('bounds_ne_lng', 10, 7)->default(117.707667);
                $table->decimal('default_opacity', 3, 2)->default(0.90);
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('fleet_loading_clusters')) {
            Schema::create('fleet_loading_clusters', function (Blueprint $table) {
                $table->id();
                $table->date('shift_date');
                $table->unsignedTinyInteger('shift_number');
                $table->string('cluster_key', 128);
                $table->string('cluster_type', 16); // LOADING | DISPOSAL
                $table->string('mcc_area', 32)->nullable()->index();
                $table->string('exca_code', 64)->nullable();
                $table->string('label_name', 120);
                $table->decimal('center_lat', 10, 7);
                $table->decimal('center_lng', 10, 7);
                $table->unsignedSmallInteger('radius_m')->default(75);
                $table->string('target_disposal', 120)->nullable();
                $table->decimal('dist_km', 6, 2)->nullable();
                $table->unsignedInteger('sample_count')->default(0);
                $table->timestamp('detected_at')->nullable();
                $table->timestamps();

                $table->unique(['shift_date', 'shift_number', 'cluster_key'], 'fleet_clusters_date_shift_key_unique');
                $table->index(['shift_date', 'shift_number', 'cluster_type'], 'fleet_clusters_type_idx');
            });
        }

        if (!Schema::hasTable('ritasi_trips')) {
            Schema::create('ritasi_trips', function (Blueprint $table) {
                $table->id();
                $table->date('shift_date');
                $table->unsignedTinyInteger('shift_number');
                $table->string('device_id', 64);
                $table->string('hd_code', 64)->nullable();
                $table->string('trip_key', 100);
                $table->string('exca_code', 64)->nullable();
                $table->string('front_name', 120)->nullable();
                $table->string('disposal_name', 120)->nullable();
                $table->dateTime('loading_started_at');
                $table->dateTime('loading_ended_at');
                $table->dateTime('dumping_started_at')->nullable();
                $table->dateTime('dumping_at');
                $table->decimal('loading_lat', 10, 7);
                $table->decimal('loading_lng', 10, 7);
                $table->decimal('disposal_lat', 10, 7);
                $table->decimal('disposal_lng', 10, 7);
                $table->decimal('dist_km', 6, 2)->default(0);
                $table->decimal('cycle_time_min', 6, 2)->default(0);
                $table->decimal('avg_speed_kmh', 5, 2)->default(0);
                $table->unsignedSmallInteger('vessel_bcm')->default(42);
                $table->string('status', 16)->default('SAH'); // SAH | ANOMALI
                $table->timestamps();

                $table->unique(['shift_date', 'shift_number', 'device_id', 'trip_key'], 'ritasi_trips_unique');
                $table->index(['shift_date', 'shift_number', 'status'], 'ritasi_trips_shift_status_idx');
                $table->index(['device_id', 'shift_date', 'shift_number'], 'ritasi_trips_device_shift_idx');
                $table->index(['dumping_at'], 'ritasi_trips_dumping_at_idx');
            });
        }

        if (!Schema::hasTable('ritasi_unit_states')) {
            Schema::create('ritasi_unit_states', function (Blueprint $table) {
                $table->id();
                $table->date('shift_date');
                $table->unsignedTinyInteger('shift_number');
                $table->string('device_id', 64);
                $table->string('hd_code', 64)->nullable();
                $table->string('phase', 24)->default('IDLE'); // LOADING | HAULING | DUMPING | RETURNING | IDLE
                $table->dateTime('phase_started_at')->nullable();
                $table->dateTime('last_gps_at')->nullable();
                $table->decimal('last_lat', 10, 7)->nullable();
                $table->decimal('last_lng', 10, 7)->nullable();
                $table->decimal('last_speed_kmh', 5, 2)->default(0);
                $table->unsignedSmallInteger('last_direction')->default(0);
                $table->string('front_name', 120)->nullable();
                $table->decimal('loading_lat', 10, 7)->nullable();
                $table->decimal('loading_lng', 10, 7)->nullable();
                $table->string('disposal_name', 120)->nullable();
                $table->decimal('disposal_lat', 10, 7)->nullable();
                $table->decimal('disposal_lng', 10, 7)->nullable();
                $table->decimal('hauling_dist_m', 10, 2)->default(0);
                $table->json('state_json')->nullable();
                $table->timestamps();

                $table->unique(['shift_date', 'shift_number', 'device_id'], 'ritasi_unit_states_unique');
                $table->index(['shift_date', 'shift_number', 'phase'], 'ritasi_unit_states_phase_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ritasi_unit_states');
        Schema::dropIfExists('ritasi_trips');
        Schema::dropIfExists('fleet_loading_clusters');
        Schema::dropIfExists('mine_plan_layers');
    }
};
