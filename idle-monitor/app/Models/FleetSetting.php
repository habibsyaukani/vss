<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FleetSetting extends Model
{
    use HasFactory;

    protected $table = 'fleet_settings';

    public const MCC_AREAS = [
        'UTARA'      => 'MCC Utara',
        'SELATAN'    => 'MCC Selatan',
        'JO SELATAN' => 'MCC JO Selatan',
    ];

    protected $fillable = [
        'fleet_date',
        'shift',
        'mcc_area',
        'pc_code',
        'posisi',
        'status',
        'target_good',
        'target_warn',
        'notes',
        'created_by',
    ];

    public static function normalizeMccArea(?string $area): ?string
    {
        $val = preg_replace('/\s+/', ' ', strtoupper(trim((string) $area)));
        if ($val === '' || $val === 'ALL') {
            return null;
        }
        $val = preg_replace('/^MCC\s+/', '', $val);

        return match ($val) {
            'UTARA'                    => 'UTARA',
            'SELATAN'                  => 'SELATAN',
            'JOSELATAN', 'JO SELATAN'  => 'JO SELATAN',
            'UMUM'                     => 'UMUM',
            default                    => $val,
        };
    }

    public static function mccAreaLabel(?string $area): string
    {
        $norm = self::normalizeMccArea($area) ?? 'UMUM';
        if (isset(self::MCC_AREAS[$norm])) {
            return self::MCC_AREAS[$norm];
        }
        if ($norm === 'UMUM') {
            return 'Data Lama (Umum)';
        }
        return 'MCC ' . $norm;
    }

    public static function mccAreaOrder(?string $area): int
    {
        return match (self::normalizeMccArea($area)) {
            'UTARA'      => 1,
            'SELATAN'    => 2,
            'JO SELATAN' => 3,
            default      => 9,
        };
    }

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

