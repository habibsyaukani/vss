<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceGroup;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DeviceController extends Controller
{
    /**
     * Show devices list page
     */
    public function index()
    {
        $groups = DeviceGroup::all();
        return view('admin.device.index', compact('groups'));
    }

    /**
     * Get devices data for DataTable (AJAX)
     */
    public function data(Request $request)
    {
        $query = Device::query();

        // Filter by group_name (dynamically inferred from device_name like in frontend)
        if ($request->filled('group_name') && $request->group_name !== 'all') {
            $query->where(function ($q) use ($request) {
                switch ($request->group_name) {
                    case 'BUS - GPE':
                        $q->where('device_name', 'LIKE', '%-B-%')->orWhere('device_name', 'LIKE', '%-BUS-%');
                        break;
                    case 'DT - GPE':
                        $q->where('device_name', 'LIKE', '%-DT-%');
                        break;
                    case 'FT - GPE':
                        $q->where('device_name', 'LIKE', '%-FT-%')->orWhere('device_name', 'LIKE', '%-GFTH-%');
                        break;
                    case 'HD - GPE':
                        $q->where('device_name', 'LIKE', '%-HD-%');
                        break;
                    case 'PATROL - GPE':
                        $q->where('device_name', 'LIKE', '%-LV-%');
                        break;
                    case 'WT - GPE':
                        $q->where('device_name', 'LIKE', '%-WT-%');
                        break;
                    default:
                        $q->where('group_name', $request->group_name);
                        break;
                }
            });
        }

        // Filter by series (HD 465, HD 785, OHT 773, DT HINO, VOLVO, dll. dengan normalisasi spasi/tanda hubung)
        if ($request->filled('series') && $request->series !== 'all') {
            $normSeries = preg_replace('/[\s.\-]+/', '', strtoupper(trim((string) $request->series)));
            $normExpr = "UPPER(REPLACE(REPLACE(REPLACE(TRIM(COALESCE(series, '')), ' ', ''), '.', ''), '-', ''))";
            $query->where(function ($q) use ($normSeries, $normExpr) {
                if ($normSeries === 'VOLVO' || $normSeries === 'DTVOLVO') {
                    $q->whereRaw("{$normExpr} LIKE ?", ['%VOLVO%'])
                        ->orWhereRaw("{$normExpr} LIKE ?", ['%FMX%']);
                } elseif ($normSeries === 'DTHINO' || $normSeries === 'HINO') {
                    $q->whereRaw("{$normExpr} LIKE ?", ['%HINO%']);
                } else {
                    $q->whereRaw("{$normExpr} LIKE ?", ["%{$normSeries}%"]);
                }
            });
        }

        // Filter by location (cek kolom lokasi maupun location dengan normalisasi spasi/titik, tepat membedakan SELATAN vs JO SELATAN & UTARA vs JO UTARA)
        if ($request->filled('location') && $request->location !== 'all') {
            $normLoc = preg_replace('/[\s.\-]+/', '', strtoupper(trim((string) $request->location)));
            $locExpr = "UPPER(REPLACE(REPLACE(REPLACE(TRIM(COALESCE(NULLIF(TRIM(lokasi), ''), location, '')), ' ', ''), '.', ''), '-', ''))";
            $query->whereRaw("{$locExpr} = ?", [$normLoc]);
        }

        // Filter by status (active/inactive)
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Legacy filter by group_id (keep for backward compatibility)
        if ($request->group_id) {
            $query->where('group_id', $request->group_id);
        }

        return DataTables::eloquent($query)
            ->addColumn('checkbox', function ($device) {
                return '<input type="checkbox" class="device-checkbox" value="' . $device->id . '">';
            })
            ->addColumn('unit_code', function ($device) {
                return $device->unit_code ?? '<span class="text-muted">(NULL)</span>';
            })
            ->addColumn('location', function ($device) {
                $loc = $device->lokasi ?: $device->location;
                return $loc ?? '<span class="text-muted">(NULL)</span>';
            })
            ->addColumn('series', function ($device) {
                return $device->series ?? '<span class="text-muted">(NULL)</span>';
            })
            ->editColumn('group_name', function ($device) {
                if ($device->group_name) return $device->group_name;
                
                // Dynamically infer from device_name if NULL
                $parts = explode('-', $device->device_name);
                $group = 'OTHER - GPE';

                if (count($parts) >= 2) {
                    $type = $parts[1];
                    if ($type === 'B'  || $type === 'BUS')       $group = 'BUS - GPE';
                    elseif ($type === 'DT')                      $group = 'DT - GPE';
                    elseif ($type === 'FT' || $type === 'GFTH')  $group = 'FT - GPE';
                    elseif ($type === 'HD')                      $group = 'HD - GPE';
                    elseif ($type === 'LV')                      $group = 'PATROL - GPE';
                    elseif ($type === 'WT')                      $group = 'WT - GPE';
                }
                return '<span class="text-primary">' . $group . ' (Auto)</span>';
            })
            ->editColumn('plate_no', function ($device) {
                return $device->plate_no ?? '<span class="text-muted">(NULL)</span>';
            })
            ->editColumn('imei', function ($device) {
                return $device->imei ?? '<span class="text-muted">(NULL)</span>';
            })
            ->editColumn('sim_number', function ($device) {
                return $device->sim_number ?? '<span class="text-muted">(NULL)</span>';
            })
            ->addColumn('status_badge', function ($device) {
                $class = $device->status === 'active' ? 'bg-success' : 'bg-secondary';
                $status = ucfirst($device->status ?? 'inactive');
                return '<span class="badge ' . $class . '">' . $status . '</span>';
            })
            ->addColumn('last_sync_formatted', function ($device) {
                if (!$device->last_sync_at) {
                    return '<span class="text-muted">Never</span>';
                }
                return \Carbon\Carbon::parse($device->last_sync_at)->format('Y-m-d H:i:s');
            })
            ->addColumn('created_at_formatted', function ($device) {
                return $device->created_at ? $device->created_at->format('Y-m-d H:i:s') : '';
            })
            ->addColumn('updated_at_formatted', function ($device) {
                return $device->updated_at ? $device->updated_at->format('Y-m-d H:i:s') : '';
            })
            ->editColumn('group_id', function ($device) {
                return $device->group_id ?? '<span class="text-muted">(NULL)</span>';
            })
            ->addColumn('actions', function ($device) {
                return '
                    <a href="' . route('admin.device.edit', $device->id) . '" class="btn btn-sm btn-info">
                        <i class="fas fa-edit"></i>
                    </a>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="' . $device->id . '" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                ';
            })
            ->rawColumns(['checkbox', 'unit_code', 'location', 'series', 'group_name', 'plate_no', 'imei', 'sim_number', 'status_badge', 'last_sync_formatted', 'group_id', 'actions'])
            ->make(true);
    }

    /**
     * Show create device form
     */
    public function create()
    {
        $groups = DeviceGroup::all();
        return view('admin.device.form', compact('groups'));
    }

    /**
     * Store new device
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string|unique:devices,device_id',
            'device_name' => 'required|string|max:255',
            'unit_code' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'series' => 'nullable|string|max:100',
            'group_name' => 'required|string|max:255',
            'plate_no' => 'nullable|string|max:100',
            'imei' => 'nullable|string|max:50',
            'sim_number' => 'nullable|string|max:50',
            'status' => 'required|in:active,inactive',
        ]);

        // Location menggunakan input manual.
        $validated['lokasi'] = $validated['location'] ?? null;

        // Cari group_id berdasarkan nama group yang diketik manual.
        $validated['group_id'] = DeviceGroup::where('group_name', $validated['group_name'])->value('id');

        Device::create($validated);

        return redirect()->route('admin.device.index')
            ->with('success', 'Device created successfully!');
    }

    /**
     * Show edit device form
     */
    public function edit(Device $device)
    {
        $groups = DeviceGroup::all();
        return view('admin.device.form', compact('device', 'groups'));
    }

    /**
     * Update device
     */
    public function update(Request $request, Device $device)
    {
        $validated = $request->validate([
            'device_id' => 'required|string|unique:devices,device_id,' . $device->id,
            'device_name' => 'required|string|max:255',
            'unit_code' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'series' => 'nullable|string|max:100',
            'group_name' => 'required|string|max:255',
            'plate_no' => 'nullable|string|max:100',
            'imei' => 'nullable|string|max:50',
            'sim_number' => 'nullable|string|max:50',
            'status' => 'required|in:active,inactive',
        ]);

        // Location menggunakan input manual.
        $validated['lokasi'] = $validated['location'] ?? null;

        // Cari group_id berdasarkan nama group yang diketik manual.
        $validated['group_id'] = DeviceGroup::where('group_name', $validated['group_name'])->value('id');

        $device->update($validated);

        return redirect()->route('admin.device.index')
            ->with('success', 'Device updated successfully!');
    }

    /**
     * Delete device
     */
    public function destroy(Device $device)
    {
        $device->delete();
        return response()->json(['message' => 'Device deleted successfully!']);
    }

    /**
     * Handle Bulk Edit
     */
    public function bulkEdit(Request $request)
    {
        $request->validate([
            'device_ids' => 'required|array',
            'device_ids.*' => 'exists:devices,id',
            'field' => 'required|string|in:lokasi,series,group_name,unit_code,status,group_id',
            'value' => 'nullable|string'
        ]);

        $field = $request->field;
        $value = $request->value;
        $deviceIds = $request->device_ids;

        // Note: For group_id, we need to ensure the value is valid if it's not null.
        if ($field === 'group_id' && !empty($value)) {
            $exists = \App\Models\DeviceGroup::where('id', $value)->exists();
            if (!$exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid group ID selected.'
                ], 422);
            }
        }

        // Special handling if updating 'lokasi', also update 'location' in frontend code 
        // to prevent mismatch if they rely on it, though 'lokasi' is the single source of truth now.
        $updateData = [$field => $value];
        if ($field === 'lokasi') {
            $updateData['location'] = $value;
        }

        $updatedCount = Device::whereIn('id', $deviceIds)->update($updateData);
        Device::clearRelatedCaches();

        return response()->json([
            'success' => true,
            'message' => "$updatedCount devices updated successfully!"
        ]);
    }
}
