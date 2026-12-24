<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom source pada gps_tracks_raw untuk membedakan howen_ws / howen_rest / tracksolid
        // (Tanpa index pada source karena kardinalitas rendah & membangun index pada tabel jutaan baris memakan ~1 jam)
        if (Schema::hasTable('gps_tracks_raw') && !Schema::hasColumn('gps_tracks_raw', 'source')) {
            Schema::table('gps_tracks_raw', function (Blueprint $table) {
                $table->string('source', 24)->nullable()->after('is_later');
            });
        }

        // 2. Tabel terpadu event alarm (Howen WS 80004, Howen REST, Tracksolid REST/Webhook)
        if (!Schema::hasTable('alarm_events')) {
            Schema::create('alarm_events', function (Blueprint $table) {
                $table->id();
                $table->string('device_id', 64);
                $table->unsignedBigInteger('t')->comment('Unix epoch seconds UTC');
                $table->string('ec', 64)->comment('Event/alarm code');
                $table->string('alarm_name', 128)->nullable();
                $table->dateTime('event_time')->nullable()->comment('WITA time');
                $table->decimal('lat', 10, 7)->nullable();
                $table->decimal('lon', 11, 7)->nullable();
                $table->decimal('speed', 8, 2)->nullable();
                $table->tinyInteger('acc_state')->nullable();
                $table->unsignedInteger('duration')->default(0)->comment('Duration seconds');
                $table->string('source', 24);
                $table->json('raw_json')->nullable();
                $table->timestamps();

                $table->unique(['device_id', 't', 'ec'], 'alarm_events_device_t_ec_unique');
                $table->index('t', 'alarm_events_t_idx');
                $table->index(['source', 't'], 'alarm_events_source_t_idx');
            });
        }

        // 3. Tabel terpadu geofence logs (Tracksolid fence.duration & Howen geofence alarms)
        if (!Schema::hasTable('geofence_logs')) {
            Schema::create('geofence_logs', function (Blueprint $table) {
                $table->id();
                $table->string('event_key', 64)->unique('geofence_logs_event_key_unique');
                $table->string('device_id', 64);
                $table->string('device_name', 128)->nullable();
                $table->string('fence_name', 120)->nullable();
                $table->string('event_type', 32)->default('DURATION');
                $table->dateTime('enter_time')->nullable()->comment('WITA time');
                $table->dateTime('exit_time')->nullable()->comment('WITA time');
                $table->unsignedBigInteger('enter_t')->nullable()->comment('Unix epoch seconds UTC');
                $table->unsignedBigInteger('exit_t')->nullable()->comment('Unix epoch seconds UTC');
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->decimal('lat', 10, 7)->nullable();
                $table->decimal('lon', 11, 7)->nullable();
                $table->string('source', 24);
                $table->json('raw_json')->nullable();
                $table->timestamps();

                $table->index(['device_id', 'enter_t'], 'geofence_logs_dev_enter_idx');
                $table->index('exit_t', 'geofence_logs_exit_idx');
                $table->index(['source', 'enter_t'], 'geofence_logs_source_enter_idx');
            });
        }

        // 4. Views read-only siap konsumsi G-FAST (SQL SECURITY INVOKER agar aman dengan user SELECT-only)
        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_gfast_gps AS
                SELECT
                    id AS raw_id,
                    device_id AS id,
                    UNIX_TIMESTAMP(gps_time) AS t,
                    gps_time AS gps_time_wita,
                    CAST(latitude AS DOUBLE) AS lat,
                    CAST(longitude AS DOUBLE) AS lon,
                    CAST(COALESCE(speed_decimal, speed, 0) AS DOUBLE) AS speed,
                    CAST(COALESCE(direction, 0) AS DOUBLE) AS heading,
                    acc_state,
                    satellites,
                    altitude,
                    COALESCE(
                        source,
                        CASE
                            WHEN guid LIKE 'ws\_%' THEN 'howen_ws'
                            WHEN LENGTH(device_id) >= 15 THEN 'tracksolid'
                            ELSE 'howen_rest'
                        END
                    ) AS source
                FROM gps_tracks_raw
                WHERE gps_time IS NOT NULL
                  AND latitude IS NOT NULL
                  AND longitude IS NOT NULL
            SQL);

            DB::statement(<<<'SQL'
                CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_gfast_master AS
                SELECT
                    device_id AS id,
                    COALESCE(NULLIF(unit_code, ''), device_name) AS name,
                    device_name,
                    series,
                    COALESCE(NULLIF(location, ''), lokasi) AS location,
                    group_name,
                    imei,
                    status,
                    CASE
                        WHEN LENGTH(device_id) >= 15 THEN 'tracksolid'
                        ELSE 'howen'
                    END AS provider
                FROM devices
                WHERE device_id IS NOT NULL
            SQL);

            DB::statement(<<<'SQL'
                CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_gfast_fleet_settings AS
                SELECT
                    fs.id AS fleet_setting_id,
                    fs.fleet_date,
                    fs.shift,
                    fs.mcc_area,
                    fs.pc_code,
                    fs.posisi,
                    fs.status AS fleet_status,
                    fsu.hd_code,
                    fsu.device_id,
                    d.series,
                    fs.updated_at
                FROM fleet_settings fs
                INNER JOIN fleet_setting_units fsu ON fsu.fleet_setting_id = fs.id
                LEFT JOIN devices d ON d.device_id = fsu.device_id
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('DROP VIEW IF EXISTS v_gfast_fleet_settings');
            DB::statement('DROP VIEW IF EXISTS v_gfast_master');
            DB::statement('DROP VIEW IF EXISTS v_gfast_gps');
        }

        Schema::dropIfExists('geofence_logs');
        Schema::dropIfExists('alarm_events');

        if (Schema::hasTable('gps_tracks_raw') && Schema::hasColumn('gps_tracks_raw', 'source')) {
            $hasIdx = DB::getDriverName() === 'mysql'
                ? !empty(DB::select("SHOW INDEX FROM gps_tracks_raw WHERE Key_name = 'idx_gps_tracks_raw_source'"))
                : true;
            Schema::table('gps_tracks_raw', function (Blueprint $table) use ($hasIdx) {
                if ($hasIdx) {
                    $table->dropIndex('idx_gps_tracks_raw_source');
                }
                $table->dropColumn('source');
            });
        }
    }
};

