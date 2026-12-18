<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\FleetSetting;
use App\Models\MinePlanLayer;
use App\Services\ExcelExportService;
use App\Services\FleetTrackingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FleetTrackingController extends Controller
{
    private FleetTrackingService $trackingService;

    public function __construct(FleetTrackingService $trackingService)
    {
        $this->middleware('admin');
        $this->trackingService = $trackingService;
    }

    public function index()
    {
        $user = auth()->user();
        $canManageAllMcc = $user ? $user->canAccessAllMcc() : false;
        $currentMccArea = ($user && $user->isMcc()) ? $user->normalizedMccArea() : null;
        $currentMccLabel = ($user && $user->isMcc()) ? $user->mccAreaLabel() : null;

        $tz = config('app.timezone', 'Asia/Makassar');
        $now = Carbon::now($tz);
        $hour = (int) $now->hour;
        if ($hour >= 19) {
            $defaultDate = $now->format('Y-m-d');
            $defaultShift = '2';
        } elseif ($hour < 7) {
            $defaultDate = $now->copy()->subDay()->format('Y-m-d');
            $defaultShift = '2';
        } else {
            $defaultDate = $now->format('Y-m-d');
            $defaultShift = '1';
        }

        return view('frontend.fleet-tracking.index', [
            'canManageAllMcc' => $canManageAllMcc,
            'currentMccArea'  => $currentMccArea,
            'currentMccLabel' => $currentMccLabel,
            'mccAreaOptions'  => FleetSetting::MCC_AREAS,
            'defaultDate'     => $defaultDate,
            'defaultShift'    => $defaultShift,
            'referenceZones'  => [
                'map_bounds'     => FleetTrackingService::MAP_BOUNDS,
                'map_center'     => FleetTrackingService::MAP_CENTER,
                'disposal_zones' => FleetTrackingService::DISPOSAL_ZONES,
                'front_zones'    => FleetTrackingService::FRONT_ZONES,
            ],
        ]);
    }

    public function dashboard(Request $request)
    {
        session()->save();

        $date = $request->input('date', date('Y-m-d'));
        $shiftNumber = $this->trackingService->normalizeShiftNumber($request->input('shift', '1'));
        $authorizedArea = $this->resolveAuthorizedMccArea($request);

        $data = $this->trackingService->getDashboardData($date, $shiftNumber, [
            'mcc_area' => $authorizedArea,
            'posisi'   => $request->input('posisi'),
            'status'   => $request->input('status'),
            'search'   => $request->input('search'),
        ]);

        return response()->json(array_merge(['success' => true], $data));
    }

    public function uploadMinePlan(Request $request)
    {
        $request->validate([
            'mine_plan_file' => 'required|file|max:40960',
        ]);

        $file = $request->file('mine_plan_file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Format file harus .pdf, .png, .jpg, atau .jpeg.',
            ], 422);
        }

        try {
            // Layer peta Mine Plan bersifat global untuk seluruh role & area MCC
            $layer = $this->trackingService->saveMinePlanUpload(
                $file,
                'ALL',
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => "Peta tambang {$layer->file_name} berhasil diperbarui untuk semua area.",
                'layer'   => [
                    'id'              => $layer->id,
                    'mcc_area'        => $layer->mcc_area,
                    'file_name'       => $layer->file_name,
                    'file_ext'        => $layer->file_ext,
                    'file_url'        => route('frontend.fleet-tracking.mine-plan.file', ['id' => $layer->id]),
                    'default_opacity' => $layer->default_opacity,
                    'bounds'          => [
                        [$layer->bounds_sw_lat, $layer->bounds_sw_lng],
                        [$layer->bounds_ne_lat, $layer->bounds_ne_lng],
                    ],
                    'updated_at'      => $layer->updated_at?->format('d M Y H:i'),
                ],
            ]);
        } catch (\Throwable $e) {
            \Log::error('[FleetTracking] Gagal upload Mine Plan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan file peta di server: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function serveMinePlanFile(int $id)
    {
        $layer = MinePlanLayer::findOrFail($id);

        if (!Storage::disk('public')->exists($layer->file_path)) {
            abort(404, 'File peta tambang tidak ditemukan.');
        }

        $fullPath = Storage::disk('public')->path($layer->file_path);
        $mime = $layer->mime_type ?: match (strtolower((string) $layer->file_ext)) {
            'pdf'         => 'application/pdf',
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default       => 'application/octet-stream',
        };

        return response()->file($fullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($layer->file_name) . '"',
            'Cache-Control'       => 'private, max-age=300',
        ]);
    }

    public function trips(Request $request, string $exca)
    {
        session()->save();

        $date = $request->input('date', date('Y-m-d'));
        $shiftNumber = $this->trackingService->normalizeShiftNumber($request->input('shift', '1'));
        $unitFilter = $request->input('unit');
        $authorizedArea = $this->resolveAuthorizedMccArea($request);

        $result = $this->trackingService->getTripsForExca(
            $date,
            $shiftNumber,
            urldecode($exca),
            $authorizedArea,
            $unitFilter
        );

        if ($result === null) {
            return response()->json([
                'success' => false,
                'message' => 'Data fleet tidak ditemukan atau bukan milik area MCC Anda.',
            ], 404);
        }

        return response()->json(array_merge(['success' => true], $result));
    }

    public function export(Request $request)
    {
        $date = $request->input('date', date('Y-m-d'));
        $shiftNumber = $this->trackingService->normalizeShiftNumber($request->input('shift', '1'));
        $authorizedArea = $this->resolveAuthorizedMccArea($request);

        $data = $this->trackingService->getDashboardData($date, $shiftNumber, [
            'mcc_area' => $authorizedArea,
            'posisi'   => $request->input('posisi'),
            'status'   => $request->input('status'),
            'search'   => $request->input('search'),
        ]);

        $fleets = $data['computedFleets'] ?? [];
        $meta = $data['meta'] ?? [];
        $areaLabel = $authorizedArea
            ? FleetSetting::mccAreaLabel($authorizedArea)
            : 'Semua Area (MCC Utara, MCC Selatan, MCC JO Selatan)';

        $metadata = [
            'Tanggal'       => $meta['date'] ?? $date,
            'Shift'         => $meta['shift_label'] ?? ('Shift ' . $shiftNumber),
            'Area MCC'      => $areaLabel,
            'Total Rit Sah' => $data['kpi']['total_rit'] ?? 0,
            'Est. Volume'   => number_format((int) ($data['kpi']['total_bcm'] ?? 0)) . ' BCM',
        ];

        $headers = [
            ['label' => 'NO', 'align' => 'center'],
            ['label' => 'AREA MCC', 'align' => 'center'],
            ['label' => 'EXCA / PC', 'align' => 'left'],
            ['label' => 'FRONT / POSISI', 'align' => 'left'],
            ['label' => 'TUJUAN DISPOSAL', 'align' => 'center'],
            ['label' => 'STATUS', 'align' => 'center'],
            ['label' => 'JML HAULER', 'align' => 'center'],
            ['label' => 'TOTAL RIT SAH', 'align' => 'right'],
            ['label' => 'EST. VOLUME (BCM)', 'align' => 'right'],
            ['label' => 'AVG CYCLE (MNT)', 'align' => 'right'],
            ['label' => 'AVG JARAK (KM)', 'align' => 'right'],
            ['label' => 'AVG SPEED (KM/H)', 'align' => 'right'],
            ['label' => 'RINCIAN RIT PER HAULER', 'align' => 'left'],
        ];

        return ExcelExportService::streamXls(
            "export-fleet-tracking-{$date}-shift{$shiftNumber}.xls",
            'LAPORAN RITASI PRODUKSI — FLEET TRACKING',
            $headers,
            function ($out) use ($fleets, $meta) {
                $no = 1;
                $lastArea = null;
                $colCount = 13;

                foreach ($fleets as $row) {
                    $rowArea = $row['mcc_area'] ?? 'UMUM';
                    if ($rowArea !== $lastArea) {
                        $lastArea = $rowArea;
                        $kopLabel = htmlspecialchars(($row['mcc_area_label'] ?? 'MCC') . ' — ' . ($meta['shift_label'] ?? ''));
                        fwrite($out, '    <tr><td colspan="' . $colCount . '" style="background-color:#dbeafe;color:#1e3a8a;font-weight:bold;text-align:left;">' . $kopLabel . '</td></tr>' . "\n");
                    }

                    $haulerSummary = collect($row['haulers'] ?? [])
                        ->map(fn ($h) => ($h['hd_code'] ?? '-') . ' [' . ($h['rit_count'] ?? 0) . ']')
                        ->implode(', ');

                    $cls = ($no % 2 === 0) ? 'row-even' : 'row-odd';
                    fwrite($out, '    <tr class="' . $cls . '">' . "\n");
                    fwrite($out, '      <td class="text-center">' . $no++ . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . htmlspecialchars($row['mcc_area_label'] ?? '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-left">' . htmlspecialchars($row['exca_code'] ?? '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-left">' . htmlspecialchars($row['front_name'] ?? '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . htmlspecialchars($row['target_disposal'] ?? '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . htmlspecialchars($row['status'] ?? '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-center">' . ($row['active_haulers'] ?? 0) . ' / ' . ($row['total_haulers'] ?? 0) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . (int) ($row['total_rit'] ?? 0) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . number_format((int) ($row['total_bcm'] ?? 0)) . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . ($row['avg_cycle_min'] !== null ? number_format((float) $row['avg_cycle_min'], 1) : '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . ($row['avg_dist_km'] !== null ? number_format((float) $row['avg_dist_km'], 2) : '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-right">' . ($row['avg_speed_kmh'] !== null ? number_format((float) $row['avg_speed_kmh'], 1) : '-') . '</td>' . "\n");
                    fwrite($out, '      <td class="text-left">' . htmlspecialchars($haulerSummary ?: '-') . '</td>' . "\n");
                    fwrite($out, '    </tr>' . "\n");
                }
            },
            $metadata
        );
    }

    private function resolveAuthorizedMccArea(Request $request): ?string
    {
        $user = auth()->user();
        if ($user && $user->isMcc()) {
            $area = $user->normalizedMccArea();
            if ($area === null) {
                abort(403, 'Akun MCC Anda belum memiliki Area Pit. Hubungi Administrator.');
            }
            return $area;
        }

        $requested = FleetSetting::normalizeMccArea($request->input('mcc_area'));
        if ($requested && isset(FleetSetting::MCC_AREAS[$requested])) {
            return $requested;
        }

        return null;
    }
}

