<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Device;
use App\Models\FleetSetting;
use App\Models\GpsTrackRaw;
use App\Http\Controllers\Frontend\Traits\HasDeviceGroups;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use App\Services\ExcelExportService;
use App\Services\FleetSpeedPerformanceService;
use Illuminate\Http\Exceptions\HttpResponseException;

class SpeedPerformanceController extends Controller
{
    use HasDeviceGroups;

    public function __construct(
        private readonly FleetSpeedPerformanceService $fleetService
    ) {}

    /**
     * Show speed performance page
     */
    public function index()
    {
        // ✅ All device sidebar data is cached for 5 minutes (trait)
        $sidebar = $this->getDeviceSidebarData();
        $sidebar['fleetThresholds'] = $this->fleetService->getThresholds();

        $catalog = $this->fleetService->getPickerCatalog(
            collect($sidebar['locations'] ?? [])->all(),
            collect($sidebar['seriesList'] ?? [])->all()
        );

        $sidebar['fleetDevices'] = $catalog['devices'];
        $sidebar['fleetGroupOptions'] = $catalog['groups'];
        $sidebar['pickerLocations'] = $catalog['locations'];
        $sidebar['pickerSeriesList'] = $catalog['series'];

        $sidebar['posisiSuggestions'] = collect([
            'F1', 'F2', 'C1', 'C2', 'LOW WALL C2', 'S BOBOHO', 'E1 SUMP', 'JL JOS', '3 RODA',
        ])->merge($catalog['locations'])->unique()->values()->all();

        $user = auth()->user();
        $sidebar['canManageAllMcc'] = $user ? $user->canAccessAllMcc() : false;
        $sidebar['currentMccArea'] = $user ? $user->normalizedMccArea() : null;
        $sidebar['currentMccLabel'] = $user ? $user->mccAreaLabel() : null;
        $sidebar['mccAreaOptions'] = FleetSetting::MCC_AREAS;

        return view('frontend.speed-performance.index', $sidebar);
    }

    /**
     * Get Aggregated data for DataTables
     */
    public function getData(Request $request)
    {
        session()->save();

        $deviceMap = cache()->remember('devices_map_by_id_dict', 300, function() {
            return Device::all()->keyBy(function($item) {
                return (string) $item->device_id;
            });
        });

        $query = \App\Models\GpsHourlyStat::select(
                'device_id',
                'device_name',
                DB::raw('SUM(total_records) as total_gps_records'),
                DB::raw('CASE WHEN SUM(total_records) > 0 THEN SUM(sum_speed) / SUM(total_records) ELSE 0 END as avg_speed'),
                DB::raw('MAX(max_speed) as max_speed')
            )
            ->where('total_records', '>', 0)
            ->groupBy('device_id', 'device_name');

        // Filter by specific device IDs (from tree view)
        if ($request->device_ids && is_array($request->device_ids)) {
            $totalDevices = count($deviceMap);
            if (count($request->device_ids) < $totalDevices) {
                $cleanIds = array_map(function($id) { return ltrim((string)$id, '0'); }, $request->device_ids);
                $query->whereIn('device_id', $cleanIds);
            }
        }

        // Filter by location or series (in-memory lookup)
        if ($request->filled('location') || $request->filled('series')) {
            $filteredDevices = $deviceMap;
            if ($request->filled('location')) {
                $loc = trim(strtoupper($request->location));
                $filteredDevices = $filteredDevices->filter(function($d) use ($loc) {
                    $dLoc = strtoupper($d->location ?? '');
                    $dLok = strtoupper($d->lokasi ?? '');
                    return str_contains($dLoc, $loc) || str_contains($dLok, $loc);
                });
            }
            if ($request->filled('series')) {
                $series = trim(strtoupper($request->series));
                if ($series === 'VOLVO' || $series === 'DT VOLVO') {
                    $filteredDevices = $filteredDevices->filter(function($d) {
                        return stripos($d->series, 'FMX') !== false || stripos($d->series, 'VOLVO') !== false;
                    });
                } else {
                    $filteredDevices = $filteredDevices->filter(function($d) use ($series) {
                        return stripos($d->series, $series) !== false;
                    });
                }
            }
            $query->whereIn('device_id', $filteredDevices->pluck('device_id')->toArray());
        }

        // Date and Shift Filter
        $date = $request->input('date', date('Y-m-d'));
        $shift = $request->input('shift', 'shift1');

        if ($shift === 'shift1') {
            $query->where('record_date', $date)->whereBetween('record_hour', [7, 18]);
            $timeLabel = $date . "\n07:00 - 19:00\nSHIFT 1";
        } elseif ($shift === 'shift2') {
            $nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
            $query->where(function($q) use ($date, $nextDate) {
                $q->where(function($q1) use ($date) {
                    $q1->where('record_date', $date)->where('record_hour', '>=', 19);
                })->orWhere(function($q2) use ($nextDate) {
                    $q2->where('record_date', $nextDate)->where('record_hour', '<=', 6);
                });
            });
            $timeLabel = $date . "\n19:00 - 07:00\nSHIFT 2";
        } elseif ($shift === 'op_malam') {
            $query->where('record_date', $date)->whereBetween('record_hour', [19, 23]);
            $timeLabel = $date . "\n19:00 - 00:00\nOP. MALAM";
        } elseif ($shift === 'op_dini_hari') {
            $query->where('record_date', $date)->whereBetween('record_hour', [0, 6]);
            $timeLabel = $date . "\n00:00 - 07:00\nOP. DINI HARI";
        } elseif ($shift === 'op_pagi') {
            $query->where('record_date', $date)->whereBetween('record_hour', [7, 11]);
            $timeLabel = $date . "\n07:00 - 12:00\nOP. PAGI";
        } elseif ($shift === 'op_siang') {
            $query->where('record_date', $date)->whereBetween('record_hour', [12, 18]);
            $timeLabel = $date . "\n12:00 - 19:00\nOP. SIANG";
        } else {
            $query->where('record_date', $date);
            $timeLabel = $date . "\n00:00 - 23:59\nFULL DAY";
        }

        $summaryQuery = clone $query;
        $summary = $summaryQuery->get();
        $overallAvg = $summary->avg('avg_speed') ?? 0;
        $overallMax = $summary->max('max_speed') ?? 0;
        $totalGpsRecords = $summary->sum('total_gps_records') ?? 0;
        $totalMatchingDevices = $summary->count();

        return DataTables::of($query)
            ->addColumn('checkbox', function($row){
                return '<input type="checkbox" class="row-checkbox" value="' . $row->device_id . '">';
            })
            ->editColumn('device_name', function($row) use ($deviceMap) {
                $master = $deviceMap->get((string)$row->device_id);
                return $row->device_name ?: ($master ? $master->device_name : null);
            })
            ->addColumn('time_label', function() use ($timeLabel) {
                return $timeLabel;
            })
            ->editColumn('avg_speed', function($row) {
                return round($row->avg_speed, 1);
            })
            ->editColumn('max_speed', function($row) {
                return round($row->max_speed, 1);
            })
            ->rawColumns(['checkbox'])
            ->with([
                'summaryAvg' => round($overallAvg, 1),
                'summaryMax' => round($overallMax, 1),
                'totalRecords' => $totalGpsRecords,
                'totalDevices' => $totalMatchingDevices,
            ])
            ->make(true);
    }

    /**
     * Export to Excel (.xls)
     */
    public function export(Request $request)
    {
        $deviceMap = cache()->remember('devices_map_by_id_dict', 300, function() {
            return Device::all()->keyBy(function($item) {
                return (string) $item->device_id;
            });
        });

        $query = \App\Models\GpsHourlyStat::select(
                'device_id',
                'device_name',
                DB::raw('CASE WHEN SUM(total_records) > 0 THEN SUM(sum_speed) / SUM(total_records) ELSE 0 END as avg_speed'),
                DB::raw('MAX(max_speed) as max_speed')
            )
            ->where('total_records', '>', 0)
            ->groupBy('device_id', 'device_name');

        $isExportSelected = false;
        if ($request->filled('export_type') && $request->export_type === 'selected' && $request->filled('row_ids')) {
            $rowIds = explode(',', $request->row_ids);
            if (!empty($rowIds)) {
                $query->whereIn('device_id', $rowIds);
                $isExportSelected = true;
            }
        } else {
            if ($request->filled('device_ids')) {
                $deviceIds = explode(',', $request->device_ids);
                $totalDevices = count($deviceMap);
                if (count($deviceIds) < $totalDevices) {
                    $cleanIds = array_map(function($id) { return ltrim((string)$id, '0'); }, $deviceIds);
                    $query->whereIn('device_id', $cleanIds);
                }
            }
        }

        if ($request->filled('location') || $request->filled('series')) {
            $filteredDevices = $deviceMap;
            if ($request->filled('location')) {
                $loc = trim(strtoupper($request->location));
                $filteredDevices = $filteredDevices->filter(function($d) use ($loc) {
                    $dLoc = strtoupper($d->location ?? '');
                    $dLok = strtoupper($d->lokasi ?? '');
                    return str_contains($dLoc, $loc) || str_contains($dLok, $loc);
                });
            }
            if ($request->filled('series')) {
                $series = trim(strtoupper($request->series));
                if ($series === 'VOLVO' || $series === 'DT VOLVO') {
                    $filteredDevices = $filteredDevices->filter(function($d) {
                        return stripos($d->series, 'FMX') !== false || stripos($d->series, 'VOLVO') !== false;
                    });
                } else {
                    $filteredDevices = $filteredDevices->filter(function($d) use ($series) {
                        return stripos($d->series, $series) !== false;
                    });
                }
            }
            $query->whereIn('device_id', $filteredDevices->pluck('device_id')->toArray());
        }

        $date = $request->input('date', date('Y-m-d'));
        $shift = $request->input('shift', 'shift1');

        if ($shift === 'shift1') {
            $query->where('record_date', $date)->whereBetween('record_hour', [7, 18]);
            $timeLabel = "Shift 1 (07:00 - 19:00)";
        } elseif ($shift === 'shift2') {
            $nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
            $query->where(function($q) use ($date, $nextDate) {
                $q->where(function($q1) use ($date) {
                    $q1->where('record_date', $date)->where('record_hour', '>=', 19);
                })->orWhere(function($q2) use ($nextDate) {
                    $q2->where('record_date', $nextDate)->where('record_hour', '<=', 6);
                });
            });
            $timeLabel = "Shift 2 (19:00 - 07:00)";
        } elseif ($shift === 'op_malam') {
            $query->where('record_date', $date)->whereBetween('record_hour', [19, 23]);
            $timeLabel = "Operasional Malam (19:00 - 00:00)";
        } elseif ($shift === 'op_dini_hari') {
            $query->where('record_date', $date)->whereBetween('record_hour', [0, 6]);
            $timeLabel = "Operasional Dini Hari (00:00 - 07:00)";
        } elseif ($shift === 'op_pagi') {
            $query->where('record_date', $date)->whereBetween('record_hour', [7, 11]);
            $timeLabel = "Operasional Pagi (07:00 - 12:00)";
        } elseif ($shift === 'op_siang') {
            $query->where('record_date', $date)->whereBetween('record_hour', [12, 18]);
            $timeLabel = "Operasional Siang (12:00 - 19:00)";
        } else {
            $query->where('record_date', $date);
            $timeLabel = "Full Day (00:00 - 23:59)";
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['use_queue' => false]);
        }

        $metadata = [
            'Mode Export' => $isExportSelected ? 'Selected Rows' : 'All Filtered Rows',
            'Tanggal' => $date,
            'Shift / Periode' => $timeLabel,
            'Location' => $request->location ?? 'Semua',
            'Series' => $request->series ?? 'Semua',
        ];

        $headers = [
            ['label' => 'NO', 'align' => 'center'],
            ['label' => 'DEVICE ID', 'align' => 'center'],
            ['label' => 'DEVICE NAME', 'align' => 'left'],
            ['label' => 'PERIODE / WAKTU', 'align' => 'center'],
            ['label' => 'AVG SPEED (KM/H)', 'align' => 'right'],
            ['label' => 'MAX SPEED (KM/H)', 'align' => 'right'],
        ];

        return ExcelExportService::streamXls(
            'export-speed-performance-' . date('Y-m-d_H-i-s') . '.xls',
            'SPEED PERFORMANCE REPORT',
            $headers,
            function ($out) use ($query, $date, $timeLabel, $deviceMap) {
                $serial = 1;
                foreach ($query->cursor() as $row) {
                    $rowClass = ($serial % 2 === 0) ? 'row-even' : 'row-odd';
                    $avgSpd = round($row->avg_speed, 1);
                    $maxSpd = round($row->max_speed, 1);
                    $master = $deviceMap->get((string)$row->device_id);
                    $devName = $row->device_name ?: ($master ? $master->device_name : $row->device_id);

                    fwrite($out, '    <tr class="' . $rowClass . '">' . "\n");
                    fwrite($out, '      <td class="text-center">' . $serial++ . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . htmlspecialchars($row->device_id ?? '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-left">' . htmlspecialchars($devName) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . htmlspecialchars($date . ' ' . $timeLabel) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . number_format($avgSpd, 1) . ' Km/h</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . number_format($maxSpd, 1) . ' Km/h</td>' . "\n");
                    fwrite($out, '    </tr>' . "\n");
                }
            },
            $metadata
        );
    }

    /**
     * Ambil performa speed per PC / Fleet berbasis Settingan Fleet (tanpa mengubah mode per unit).
     */
    public function getFleetData(Request $request)
    {
        session()->save();

        $date = $request->input('date', date('Y-m-d'));
        $shift = $request->input('shift', 'shift1');

        $filters = [
            'status'       => $request->input('fleet_status'),
            'posisi'       => $request->input('posisi'),
            'location'     => $request->input('location'),
            'series'       => $request->input('series'),
            'device_ids'   => $this->resolveSidebarDeviceIds($request),
            'color'        => $request->input('color'),
            'color_window' => $request->input('color_window', 'shift'),
            'min_speed'    => $request->input('min_speed', FleetSpeedPerformanceService::DEFAULT_MIN_AVG_SPEED),
            'mcc_area'     => $this->resolveAuthorizedMccArea($request, false),
            'search'       => $request->input('search'),
        ];

        $result = $this->fleetService->getFleetPerformance($date, $shift, $filters);

        return response()->json([
            'success'    => true,
            'data'       => $result['rows'],
            'summary'    => $result['summary'],
            'meta'       => $result['meta'],
            'thresholds' => $result['thresholds'],
            'positions'  => $result['positions'],
        ]);
    }

    /**
     * Ambil daftar Settingan Fleet untuk modal manajemen (tidak tampil sebagai tabel mentah di dashboard).
     */
    public function listFleetSettings(Request $request)
    {
        session()->save();

        $date = $request->input('date', date('Y-m-d'));
        $shift = $request->input('shift', 'shift1');
        $area = $this->resolveAuthorizedMccArea($request, false);
        $target = $this->fleetService->resolveManagedShiftTarget($date, $shift, $area);
        $deviceIndex = $this->fleetService->getDeviceIndex();

        $query = FleetSetting::with('units')
            ->where('fleet_date', $target['date'])
            ->where('shift', $target['shift']);

        if ($area !== null) {
            $query->where('mcc_area', $area);
        }

        $settings = $query
            ->orderByRaw("FIELD(mcc_area, 'UTARA', 'SELATAN', 'JO SELATAN', 'UMUM')")
            ->orderBy('pc_code')
            ->get()
            ->map(function (FleetSetting $fleet) use ($deviceIndex) {
                $units = $fleet->units->map(function ($u) use ($deviceIndex) {
                    $matched = !empty($u->device_id)
                        ? ($deviceIndex['by_id'][(string) $u->device_id] ?? null)
                        : $this->fleetService->matchDevice($u->hd_code, $deviceIndex);

                    return [
                        'id'          => $u->id,
                        'hd_code'     => $u->hd_code,
                        'matched'     => (bool) $matched,
                        'device_id'   => $matched['device_id'] ?? $u->device_id,
                        'device_name' => $matched['device_name'] ?? null,
                    ];
                })->values();

                $normArea = FleetSetting::normalizeMccArea($fleet->mcc_area) ?? 'UMUM';

                return [
                    'id'             => $fleet->id,
                    'fleet_date'     => $fleet->fleet_date?->format('Y-m-d'),
                    'shift'          => $fleet->shift,
                    'mcc_area'       => $normArea,
                    'mcc_area_label' => FleetSetting::mccAreaLabel($normArea),
                    'mcc_area_order' => FleetSetting::mccAreaOrder($normArea),
                    'pc_code'        => $fleet->pc_code,
                    'posisi'         => $fleet->posisi,
                    'status'         => $fleet->status,
                    'target_good'    => $fleet->target_good,
                    'target_warn'    => $fleet->target_warn,
                    'notes'          => $fleet->notes,
                    'hd_codes_text'  => $units->pluck('hd_code')->implode(', '),
                    'units'          => $units,
                ];
            });

        $sidebarDefaults = $this->getDeviceSidebarData();
        $catalog = $this->fleetService->getPickerCatalog(
            collect($sidebarDefaults['locations'] ?? [])->all(),
            collect($sidebarDefaults['seriesList'] ?? [])->all()
        );

        return response()->json([
            'success'      => true,
            'target_date'  => $target['date'],
            'target_shift' => $target['shift'],
            'data'         => $settings,
            'catalog'      => $catalog,
        ]);
    }

    /**
     * Simpan / perbarui satu Settingan Fleet (PC -> daftar unit).
     */
    public function saveFleetSetting(Request $request)
    {
        $validated = $request->validate([
            'id'          => 'nullable|integer|exists:fleet_settings,id',
            'fleet_date'  => 'required|date',
            'shift'       => 'required|string|max:32',
            'pc_code'     => 'required|string|max:64',
            'posisi'      => 'nullable|string|max:120',
            'status'      => 'required|in:RFU,BD,STANDBY',
            'target_good' => 'nullable|numeric|min:0|max:200',
            'target_warn' => 'nullable|numeric|min:0|max:200',
            'notes'       => 'nullable|string|max:1000',
            'hd_codes'    => 'nullable|string|max:5000',
        ]);

        $user = auth()->user();
        if (!empty($validated['id'])) {
            $existing = FleetSetting::findOrFail($validated['id']);
            if ($user && $user->isMcc() && FleetSetting::normalizeMccArea($existing->mcc_area) !== $user->normalizedMccArea()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak berhak mengubah Settingan Fleet milik area MCC lain.',
                ], 403);
            }
            $area = ($user && $user->isMcc())
                ? $user->normalizedMccArea()
                : (FleetSetting::normalizeMccArea($request->input('mcc_area'))
                    ?: FleetSetting::normalizeMccArea($existing->mcc_area)
                    ?: 'UMUM');
        } else {
            $area = $this->resolveAuthorizedMccArea($request, true);
        }

        $target = $this->fleetService->resolveManagedShiftTarget($validated['fleet_date'], $validated['shift'], $area);
        $validated['fleet_date'] = $target['date'];
        $validated['shift'] = $target['shift'];
        $validated['mcc_area'] = $area;

        $res = $this->fleetService->saveFleetSetting($validated, auth()->id());

        return response()->json([
            'success'         => true,
            'message'         => "Settingan fleet {$res['fleet']->pc_code} berhasil disimpan ({$res['matched_units']}/{$res['total_units']} unit cocok).",
            'total_units'     => $res['total_units'],
            'matched_units'   => $res['matched_units'],
            'unmatched_codes' => $res['unmatched_codes'],
        ]);
    }

    /**
     * Import massal Settingan Fleet dari file Excel (.xlsx yang diparsing jadi matrix_rows),
     * copy-paste teks Excel, atau file CSV/TXT.
     */
    public function importFleetSettings(Request $request)
    {
        $validated = $request->validate([
            'fleet_date'   => 'required|date',
            'shift'        => 'required|string|max:32',
            'matrix_rows'  => 'nullable|string|max:500000',
            'raw_text'     => 'nullable|string|max:200000',
            'csv_file'     => 'nullable|file|mimes:csv,txt|max:2048',
            'preview_only' => 'nullable|boolean',
        ]);

        $parsedItems = [];
        if (!empty($validated['matrix_rows'])) {
            $decoded = json_decode($validated['matrix_rows'], true);
            if (!is_array($decoded)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format data Excel tidak valid.',
                ], 422);
            }
            $parsedItems = $this->fleetService->parseMatrixRows($decoded);
        } else {
            $rawText = (string) ($validated['raw_text'] ?? '');
            if ($request->hasFile('csv_file')) {
                $rawText = file_get_contents($request->file('csv_file')->getRealPath()) ?: '';
            }
            if (trim($rawText) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih file Excel/CSV atau tempel data Settingan Fleet terlebih dahulu.',
                ], 422);
            }

            $lines = preg_split('/\r\n|\r|\n/', trim($rawText)) ?: [];
            $rows = [];
            foreach ($lines as $line) {
                if (trim($line) === '') continue;
                if (str_contains($line, "\t")) $rows[] = explode("\t", $line);
                elseif (str_contains($line, '|')) $rows[] = explode('|', $line);
                elseif (str_contains($line, ';')) $rows[] = explode(';', $line);
                else $rows[] = explode(',', $line);
            }
            $parsedItems = $this->fleetService->parseMatrixRows($rows);
        }

        if (empty($parsedItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada baris EXCA / PC yang memiliki unit hauler dari file atau teks tersebut.',
            ], 422);
        }

        if ($request->boolean('preview_only')) {
            $deviceIndex = $this->fleetService->getDeviceIndex();
            $preview = collect($parsedItems)->map(function ($item) use ($deviceIndex) {
                $matched = 0;
                $unmatched = [];
                foreach ($item['hd_codes'] as $c) {
                    if ($this->fleetService->matchDevice($c, $deviceIndex)) {
                        $matched++;
                    } else {
                        $unmatched[] = $c;
                    }
                }
                return [
                    'pc_code'   => $item['pc_code'],
                    'posisi'    => $item['posisi'],
                    'status'    => $item['status'],
                    'total'     => count($item['hd_codes']),
                    'matched'   => $matched,
                    'unmatched' => $unmatched,
                    'hd_list'   => implode(', ', $item['hd_codes']),
                ];
            })->values();

            return response()->json([
                'success' => true,
                'preview' => $preview,
            ]);
        }

        $area = $this->resolveAuthorizedMccArea($request, true);
        $target = $this->fleetService->resolveManagedShiftTarget($validated['fleet_date'], $validated['shift'], $area);

        $res = $this->fleetService->importParsedItems(
            $target['date'],
            $target['shift'],
            $parsedItems,
            auth()->id(),
            $area
        );

        $skippedEmpty = (int) ($res['skipped_empty'] ?? 0);
        $areaLabel = FleetSetting::mccAreaLabel($area);
        $msg = "Berhasil mengimpor {$res['imported']} PC untuk {$areaLabel}.";
        if ($skippedEmpty > 0) {
            $msg .= " ({$skippedEmpty} PC tanpa unit dilewati)";
        }

        return response()->json([
            'success'         => true,
            'message'         => $msg,
            'imported'        => $res['imported'],
            'skipped_empty'   => $skippedEmpty,
            'unmatched_codes' => $res['unmatched_codes'],
            'errors'          => $res['errors'],
        ]);
    }

    public function copyFleetSettings(Request $request)
    {
        $validated = $request->validate([
            'source_date'  => 'required|date',
            'source_shift' => 'required|string|max:32',
            'target_date'  => 'required|date',
            'target_shift' => 'required|string|max:32',
        ]);

        $user = auth()->user();
        $targetArea = $this->resolveAuthorizedMccArea($request, true);
        $sourceArea = ($user && $user->isMcc())
            ? $targetArea
            : (FleetSetting::normalizeMccArea($request->input('source_area')) ?: $targetArea);

        $target = $this->fleetService->resolveManagedShiftTarget($validated['target_date'], $validated['target_shift'], $targetArea);

        $copied = $this->fleetService->copyFromDateShift(
            $validated['source_date'],
            $validated['source_shift'],
            $target['date'],
            $target['shift'],
            auth()->id(),
            $sourceArea,
            $targetArea
        );

        if ($copied === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada Settingan Fleet pada tanggal, shift, dan area sumber yang dipilih.',
            ], 404);
        }

        $areaLabel = FleetSetting::mccAreaLabel($targetArea);
        return response()->json([
            'success' => true,
            'message' => "Berhasil menyalin {$copied} PC ke {$areaLabel} dari {$validated['source_date']} ({$validated['source_shift']}).",
            'copied'  => $copied,
        ]);
    }

    public function deleteFleetSetting(int $id)
    {
        $fleet = FleetSetting::findOrFail($id);
        $user = auth()->user();
        if ($user && $user->isMcc() && FleetSetting::normalizeMccArea($fleet->mcc_area) !== $user->normalizedMccArea()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak menghapus Settingan Fleet milik area MCC lain.',
            ], 403);
        }
        $pcCode = $fleet->pc_code;
        $fleet->delete();
        $this->fleetService->invalidateCache();

        return response()->json([
            'success' => true,
            'message' => "Settingan fleet {$pcCode} berhasil dihapus.",
        ]);
    }

    public function saveFleetThresholds(Request $request)
    {
        $validated = $request->validate([
            'good_min' => 'required|numeric|min:0|max:150',
            'warn_min' => 'required|numeric|min:0|max:150',
        ]);

        if ((float) $validated['warn_min'] > (float) $validated['good_min']) {
            return response()->json([
                'success' => false,
                'message' => 'Batas Kuning (Kurang) tidak boleh lebih besar dari batas Biru (Bagus).',
            ], 422);
        }

        $thresholds = $this->fleetService->saveThresholds(
            (float) $validated['good_min'],
            (float) $validated['warn_min']
        );

        return response()->json([
            'success'    => true,
            'message'    => 'Batas threshold warna berhasil diperbarui.',
            'thresholds' => $thresholds,
        ]);
    }

    public function exportFleet(Request $request)
    {
        $date = $request->input('date', date('Y-m-d'));
        $shift = $request->input('shift', 'shift1');

        $filters = [
            'status'       => $request->input('fleet_status'),
            'posisi'       => $request->input('posisi'),
            'location'     => $request->input('location'),
            'series'       => $request->input('series'),
            'device_ids'   => $this->resolveSidebarDeviceIds($request),
            'color'        => $request->input('color'),
            'color_window' => $request->input('color_window', 'shift'),
            'min_speed'    => $request->input('min_speed', FleetSpeedPerformanceService::DEFAULT_MIN_AVG_SPEED),
            'mcc_area'     => $this->resolveAuthorizedMccArea($request, false),
            'search'       => $request->input('search'),
        ];

        $result = $this->fleetService->getFleetPerformance($date, $shift, $filters);
        $meta = $result['meta'];

        $minSpeedLabel = ($meta['min_speed'] ?? 0) > 0
            ? '>= ' . number_format((float) $meta['min_speed'], 1) . ' km/h'
            : 'Semua (> 0 km/h)';

        $areaLabel = !empty($filters['mcc_area'])
            ? FleetSetting::mccAreaLabel($filters['mcc_area'])
            : 'Semua Area (MCC Utara, MCC Selatan, MCC JO Selatan)';

        $metadata = [
            'Tanggal'               => $meta['date'],
            'Shift'                 => $meta['shift_label'],
            'Area MCC'              => $areaLabel,
            'Window 3 Jam'          => $meta['w3_label'],
            'Window 5 Jam'          => $meta['w5_label'],
            'Filter Min. Speed AVG' => $minSpeedLabel,
            'Threshold'             => "Biru >= {$result['thresholds']['good_min']} | Kuning >= {$result['thresholds']['warn_min']} | Merah < {$result['thresholds']['warn_min']} km/h",
        ];

        $headers = [
            ['label' => 'NO', 'align' => 'center'],
            ['label' => 'EXCA / PC', 'align' => 'left'],
            ['label' => 'POSISI', 'align' => 'left'],
            ['label' => 'STATUS', 'align' => 'center'],
            ['label' => 'UNIT (AKTIF/TOTAL)', 'align' => 'center'],
            ['label' => 'DAFTAR UNIT', 'align' => 'left'],
            ['label' => '3 JAM PERTAMA (KM/H)', 'align' => 'right'],
            ['label' => 'INDIKATOR 3J', 'align' => 'center'],
            ['label' => '5 JAM PERTAMA (KM/H)', 'align' => 'right'],
            ['label' => 'INDIKATOR 5J', 'align' => 'center'],
            ['label' => 'AVG SHIFT (KM/H)', 'align' => 'right'],
            ['label' => 'MAX SPEED (KM/H)', 'align' => 'right'],
        ];

        $badgeClassMap = [
            'good'   => 'badge-success',
            'warn'   => 'badge-warning',
            'under'  => 'badge-danger',
            'bd'     => 'badge-orange',
            'nodata' => 'text-center',
        ];

        return ExcelExportService::streamXls(
            'export-fleet-speed-performance-' . $meta['date'] . '-' . $shift . '.xls',
            'FLEET SPEED PERFORMANCE REPORT (PER PC)',
            $headers,
            function ($out) use ($result, $badgeClassMap, $meta) {
                $serial = 1;
                $lastArea = null;
                foreach ($result['rows'] as $row) {
                    $rowArea = $row['mcc_area'] ?? 'UMUM';
                    if ($lastArea !== $rowArea) {
                        $areaTitle = strtoupper($row['mcc_area_label'] ?? FleetSetting::mccAreaLabel($rowArea));
                        fwrite($out, '    <tr style="background-color:#dbeafe;color:#1e3a8a;font-weight:bold;">' . "\n");
                        fwrite($out, '      <td colspan="12" class="text-left" style="padding:8px 10px;">' . htmlspecialchars($areaTitle . ' — ' . ($meta['shift_label'] ?? '')) . '</td>' . "\n");
                        fwrite($out, '    </tr>' . "\n");
                        $lastArea = $rowArea;
                    }
                    $rowClass = ($serial % 2 === 0) ? 'row-even' : 'row-odd';
                    $c3 = $badgeClassMap[$row['status_3h']['level'] ?? 'nodata'] ?? 'text-center';
                    $c5 = $badgeClassMap[$row['status_5h']['level'] ?? 'nodata'] ?? 'text-center';

                    fwrite($out, '    <tr class="' . $rowClass . '">' . "\n");
                    fwrite($out, '      <td class="text-center">' . $serial++ . '</td>' . "\n");
                    fwrite($out, '      <td class="text-left">' . htmlspecialchars($row['pc_code']) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-left">' . htmlspecialchars($row['posisi']) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . htmlspecialchars($row['status']) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . $row['active_hd'] . '/' . $row['total_hd'] . '</td>' . "\n");
                    fwrite($out, '      <td class="text-left">' . htmlspecialchars($row['hd_list_label'] ?: '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . ($row['avg_3h'] !== null ? number_format($row['avg_3h'], 1) : '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="' . $c3 . '">' . htmlspecialchars($row['status_3h']['label']) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . ($row['avg_5h'] !== null ? number_format($row['avg_5h'], 1) : '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="' . $c5 . '">' . htmlspecialchars($row['status_5h']['label']) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . ($row['avg_shift'] !== null ? number_format($row['avg_shift'], 1) : '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . ($row['max_speed'] !== null ? number_format($row['max_speed'], 1) : '-') . '</td>' . "\n");
                    fwrite($out, '    </tr>' . "\n");
                }
            },
            $metadata
        );
    }

    private function resolveSidebarDeviceIds(Request $request): ?array
    {
        $rawIds = $request->input('device_ids');
        if (is_string($rawIds)) {
            $rawIds = array_filter(array_map('trim', explode(',', $rawIds)));
        }

        if (!is_array($rawIds) || empty($rawIds)) {
            return null;
        }

        $totalDevices = count($this->fleetService->getDeviceIndex()['list'] ?? []);
        if ($totalDevices > 0 && count($rawIds) >= $totalDevices) {
            return null;
        }

        return array_values($rawIds);
    }

    private function resolveAuthorizedMccArea(Request $request, bool $requiredForWrite = false): ?string
    {
        $user = auth()->user();

        if ($user && $user->isMcc()) {
            $area = $user->normalizedMccArea();
            if (!$area || !array_key_exists($area, FleetSetting::MCC_AREAS)) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Akun Tim MCC Anda belum memiliki Area Pit yang valid. Hubungi Administrator.',
                ], 403));
            }
            return $area;
        }

        $requested = FleetSetting::normalizeMccArea($request->input('mcc_area'));

        if ($requiredForWrite && (!$requested || !array_key_exists($requested, FleetSetting::MCC_AREAS))) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Pilih Area MCC tujuan (MCC Utara, MCC Selatan, atau MCC JO Selatan) terlebih dahulu.',
            ], 422));
        }

        return $requested;
    }
}
