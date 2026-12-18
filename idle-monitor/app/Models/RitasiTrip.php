<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RitasiTrip extends Model
{
    use HasFactory;

    protected $table = 'ritasi_trips';

    protected $fillable = [
        'shift_date',
        'shift_number',
        'device_id',
        'hd_code',
        'trip_key',
        'exca_code',
        'front_name',
        'disposal_name',
        'loading_started_at',
        'loading_ended_at',
        'dumping_started_at',
        'dumping_at',
        'loading_lat',
        'loading_lng',
        'disposal_lat',
        'disposal_lng',
        'dist_km',
        'cycle_time_min',
        'avg_speed_kmh',
        'vessel_bcm',
        'status',
    ];

    protected $casts = [
        'shift_date'         => 'date',
        'shift_number'       => 'integer',
        'loading_started_at' => 'datetime',
        'loading_ended_at'   => 'datetime',
        'dumping_started_at' => 'datetime',
        'dumping_at'         => 'datetime',
        'loading_lat'        => 'float',
        'loading_lng'        => 'float',
        'disposal_lat'       => 'float',
        'disposal_lng'       => 'float',
        'dist_km'            => 'float',
        'cycle_time_min'     => 'float',
        'avg_speed_kmh'      => 'float',
        'vessel_bcm'         => 'integer',
    ];
}
