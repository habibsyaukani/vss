<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Device extends Model
{
    use HasFactory;

    protected $fillable = ['group_id', 'device_id', 'device_name', 'group_name', 'plate_no', 'imei', 'sim_number', 'status', 'last_sync_at', 'unit_code', 'location', 'lokasi', 'series'];

    protected static function booted(): void
    {
        static::saved(fn () => static::clearRelatedCaches());
        static::deleted(fn () => static::clearRelatedCaches());
    }

    /**
     * Bersihkan cache master device & fleet agar perubahan di Device Management
     * langsung terbaca oleh sidebar, Speed Performance, dan modal Input PC.
     */
    public static function clearRelatedCaches(): void
    {
        Cache::forget('fleet_devices_match_index_v2');
        Cache::forget('frontend_device_sidebar');
        Cache::forget('devices_map_by_id_dict');
        $nextVersion = ((int) Cache::get('fleet_perf_cache_version', 1)) + 1;
        Cache::forever('fleet_perf_cache_version', $nextVersion);
    }

    public function group()
    {
        return $this->belongsTo(DeviceGroup::class, 'group_id');
    }

    public function idleAlarms()
    {
        return $this->hasMany(IdleAlarm::class, 'device_id', 'device_id');
    }

    public function alarmRaws()
    {
        return $this->hasMany(AlarmRaw::class, 'device_id', 'device_id');
    }
}
