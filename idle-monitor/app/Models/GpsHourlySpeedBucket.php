<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GpsHourlySpeedBucket extends Model
{
    protected $table = 'gps_hourly_speed_buckets';

    protected $fillable = [
        'device_id',
        'record_date',
        'record_hour',
        'speed_bucket',
        'max_speed',
        'sum_speed',
        'total_records',
    ];

    protected $casts = [
        'record_date'   => 'date',
        'record_hour'   => 'integer',
        'speed_bucket'  => 'integer',
        'max_speed'     => 'float',
        'sum_speed'     => 'float',
        'total_records' => 'integer',
    ];
}
