<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FleetSettingUnit extends Model
{
    use HasFactory;

    protected $table = 'fleet_setting_units';

    protected $fillable = [
        'fleet_setting_id',
        'hd_code',
        'device_id',
    ];

    public function fleetSetting(): BelongsTo
    {
        return $this->belongsTo(FleetSetting::class, 'fleet_setting_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id', 'device_id');
    }
}
