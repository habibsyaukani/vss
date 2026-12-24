<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlarmEvent extends Model
{
    use HasFactory;

    protected $table = 'alarm_events';

    protected $fillable = [
        'device_id',
        't',
        'ec',
        'alarm_name',
        'event_time',
        'lat',
        'lon',
        'speed',
        'acc_state',
        'duration',
        'source',
        'raw_json',
    ];

    protected $casts = [
        't'          => 'integer',
        'lat'        => 'float',
        'lon'        => 'float',
        'speed'      => 'float',
        'acc_state'  => 'integer',
        'duration'   => 'integer',
        'event_time' => 'datetime',
        'raw_json'   => 'array',
    ];
}
