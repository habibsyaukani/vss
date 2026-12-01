<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FleetSetting extends Model
{
    use HasFactory;

    protected $table = 'fleet_settings';

    protected $fillable = [
        'fleet_date',
        'shift',
        'pc_code',
        'posisi',
        'status',
        'target_good',
        'target_warn',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'fleet_date'  => 'date:Y-m-d',
        'target_good' => 'float',
        'target_warn' => 'float',
    ];

    public function units(): HasMany
    {
        return $this->hasMany(FleetSettingUnit::class, 'fleet_setting_id')->orderBy('id');
    }
}
