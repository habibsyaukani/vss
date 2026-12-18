<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MinePlanLayer extends Model
{
    use HasFactory;

    protected $table = 'mine_plan_layers';

    protected $fillable = [
        'mcc_area',
        'file_name',
        'file_path',
        'rendered_path',
        'mime_type',
        'file_ext',
        'bounds_sw_lat',
        'bounds_sw_lng',
        'bounds_ne_lat',
        'bounds_ne_lng',
        'default_opacity',
        'is_active',
        'uploaded_by',
    ];

    protected $casts = [
        'bounds_sw_lat'   => 'float',
        'bounds_sw_lng'   => 'float',
        'bounds_ne_lat'   => 'float',
        'bounds_ne_lng'   => 'float',
        'default_opacity' => 'float',
        'is_active'       => 'boolean',
    ];
}

