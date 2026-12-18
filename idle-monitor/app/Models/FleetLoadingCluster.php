<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FleetLoadingCluster extends Model
{
    use HasFactory;

    protected $table = 'fleet_loading_clusters';

    protected $fillable = [
        'shift_date',
        'shift_number',
        'cluster_key',
        'cluster_type',
        'mcc_area',
        'exca_code',
        'label_name',
        'center_lat',
        'center_lng',
        'radius_m',
        'target_disposal',
        'dist_km',
        'sample_count',
        'detected_at',
    ];

    protected $casts = [
        'shift_date'   => 'date',
        'shift_number' => 'integer',
        'center_lat'   => 'float',
        'center_lng'   => 'float',
        'radius_m'     => 'integer',
        'dist_km'      => 'float',
        'sample_count' => 'integer',
        'detected_at'  => 'datetime',
    ];
}
