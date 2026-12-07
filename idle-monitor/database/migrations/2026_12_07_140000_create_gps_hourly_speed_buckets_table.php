<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('gps_hourly_speed_buckets')) {
            Schema::create('gps_hourly_speed_buckets', function (Blueprint $table) {
                $table->id();
                $table->string('device_id', 64);
                $table->date('record_date');
                $table->tinyInteger('record_hour')->unsigned()->comment('0-23');
                $table->tinyInteger('speed_bucket')->unsigned()->comment('FLOOR(speed) capped at 15 (15 = >= 15 km/h)');
                $table->decimal('max_speed', 5, 1)->default(0);
                $table->decimal('sum_speed', 12, 1)->default(0);
                $table->integer('total_records')->unsigned()->default(0);
                $table->timestamps();

                $table->unique(['device_id', 'record_date', 'record_hour', 'speed_bucket'], 'gps_hourly_bucket_unique');
                $table->index(['record_date', 'record_hour', 'speed_bucket'], 'idx_bucket_date_hour_speed');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_hourly_speed_buckets');
    }
};
