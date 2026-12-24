<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeofenceLog extends Model
{
    use HasFactory;

    protected $table = 'geofence_logs';

    protected $fillable = [
        'event_key',
        'device_id',
        'device_name',
        'fence_name',
        'event_type',
        'enter_time',
        'exit_time',
        'enter_t',
        'exit_t',
        'duration_seconds',
        'lat',
        'lon',
        'source',
        'raw_json',
    ];

    protected $casts = [
        'enter_t'          => 'integer',
        'exit_t'           => 'integer',
        'duration_seconds' => 'integer',
        'lat'              => 'float',
        'lon'              => 'float',
        'enter_time'       => 'datetime',
        'exit_time'        => 'datetime',
        'raw_json'         => 'array',
    ];
}
