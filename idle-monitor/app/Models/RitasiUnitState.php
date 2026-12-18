<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RitasiUnitState extends Model
{
    use HasFactory;

    protected $table = 'ritasi_unit_states';

    protected $fillable = [
        'shift_date',
        'shift_number',
        'device_id',
        'hd_code',
        'phase',
        'phase_started_at',
        'last_gps_at',
        'last_lat',
        'last_lng',
        'last_speed_kmh',
        'last_direction',
        'front_name',
        'loading_lat',
        'loading_lng',
        'disposal_name',
        'disposal_lat',
        'disposal_lng',
        'hauling_dist_m',
        'state_json',
    ];

    protected $casts = [
        'shift_date'       => 'date',
        'shift_number'     => 'integer',
        'phase_started_at' => 'datetime',
        'last_gps_at'      => 'datetime',
        'last_lat'         => 'float',
        'last_lng'         => 'float',
        'last_speed_kmh'   => 'float',
        'last_direction'   => 'integer',
        'loading_lat'      => 'float',
        'loading_lng'      => 'float',
        'disposal_lat'     => 'float',
        'disposal_lng'     => 'float',
        'hauling_dist_m'   => 'float',
        'state_json'       => 'array',
    ];
}
