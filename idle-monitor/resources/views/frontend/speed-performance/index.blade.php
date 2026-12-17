@extends('frontend.layouts.app')

@section('title', 'Speed Performance')

@section('styles')
<style>
    /* ===== MAIN CONTENT ===== */
    .main-content {
        overflow-x: hidden !important;
        overflow-y: auto;
    }

    /* ===== SIDEBAR STYLES ===== */
    .filter-section {
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .filter-section:first-child {
        padding-top: 35px !important;
    }
    .filter-label {
        font-size: 11px;
        font-weight: 600;
        color: #8c98a4;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
        display: block;
    }
    .sidebar .form-select-sm {
        font-size: 13px;
        border-color: rgba(255,255,255,0.1);
        border-radius: 6px;
        background-color: rgba(255,255,255,0.05);
        color: white;
    }
    .sidebar .form-select-sm option {
        background-color: #0b1a30;
        color: white;
    }
    .sidebar .search-box {
        position: relative;
    }
    .sidebar .search-box i {
        position: absolute;
        left: 12px;
        top: 10px;
        color: #adb5bd;
        font-size: 14px;
        pointer-events: none;
    }
    .sidebar .search-box input {
        padding-left: 35px;
        border-radius: 6px;
        font-size: 13px;
        border: 1px solid rgba(255,255,255,0.1);
        background-color: rgba(255,255,255,0.05);
        color: white;
    }
    .sidebar .search-box input:focus {
        border-color: #3b82f6;
        background-color: rgba(255,255,255,0.1);
        color: white;
        box-shadow: none;
        outline: none;
    }
    .sidebar .search-box input::placeholder {
        color: #64748b;
    }
    .modal .form-select-sm,
    .modal .form-control-sm,
    .modal .form-select,
    .modal .form-control {
        background-color: #ffffff;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .modal .form-select-sm option,
    .modal .form-select option {
        background-color: #ffffff;
        color: #0f172a;
    }
    .btn-select-all {
        color: #1963f2;
        background: rgba(25, 99, 242, 0.1);
        border: none;
        font-size: 13px;
        font-weight: 500;
        border-radius: 6px;
        padding: 6px 12px;
    }
    .btn-clear {
        color: #dc3545;
        background: transparent;
        border: none;
        font-size: 13px;
        font-weight: 500;
    }
    .btn-clear i { margin-right: 4px; }

    /* Tree View */
    .tree-view {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .tree-item { margin-bottom: 2px; }
    .tree-parent {
        display: flex;
        align-items: center;
        padding: 8px 10px;
        cursor: pointer;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        color: #cbd5e1;
        transition: background 0.2s;
    }
    .tree-parent:hover { background-color: rgba(255,255,255,0.05); }
    .tree-parent i.toggle-icon {
        width: 15px;
        color: #94a3b8;
        font-size: 12px;
        transition: transform 0.2s;
    }
    .tree-parent.open i.toggle-icon { transform: rotate(90deg); }
    .tree-checkbox {
        margin-right: 10px;
        width: 16px;
        height: 16px;
        cursor: pointer;
    }
    .group-icon {
        color: #3b82f6;
        margin-right: 8px;
        font-size: 14px;
    }
    .group-count {
        color: #1963f2;
        margin-left: 5px;
    }
    .tree-children {
        display: none;
        list-style: none;
        padding-left: 25px;
        margin-top: 5px;
    }
    .tree-parent.open ~ .tree-children { display: block !important; }
    .tree-child {
        display: flex;
        align-items: center;
        padding: 6px 10px;
        font-size: 13px;
        color: #94a3b8;
        border-radius: 6px;
    }
    .tree-child:hover { background-color: rgba(255,255,255,0.05); color: white; }
    .tree-child input[type="checkbox"] { margin-right: 10px; }

    /* System Active Box */
    .system-active-box {
        margin: 20px;
        padding: 15px;
        background-color: rgba(34, 197, 94, 0.1);
        border: 1px solid rgba(34, 197, 94, 0.2);
        border-radius: 8px;
    }
    .system-active-title {
        color: #4ade80;
        font-weight: 600;
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .system-active-title::before {
        content: '';
        display: inline-block;
        width: 8px;
        height: 8px;
        background-color: #4ade80;
        border-radius: 50%;
    }
    .system-active-desc {
        color: #94a3b8;
        font-size: 12px;
        margin-top: 5px;
        margin-bottom: 0;
    }

    /* ===== PAGE HEADER ===== */
    .page-title {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 5px;
    }
    .page-title h1 {
        font-size: 24px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }
    .page-title i { color: #dc2626; font-size: 22px; }
    .page-subtitle {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 25px;
    }

    /* Summary Cards */
    .summary-card {
        background: white;
        border: 1px solid #eaedf2;
        border-radius: 8px;
        padding: 20px;
        height: 100%;
    }
    .summary-title {
        font-size: 11px;
        font-weight: 700;
        color: #8c98a4;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    .summary-value {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 4px;
    }
    .summary-value.text-primary { color: #1963f2 !important; }
    .summary-value.text-danger { color: #dc2626 !important; }
    .summary-desc {
        font-size: 12px;
        color: #94a3b8;
    }

    /* ===== TABLE CONTAINER ===== */
    .table-container {
        background: white;
        border-radius: 8px;
        padding: 20px;
        border: 1px solid #eaedf2;
        overflow-x: auto;
        margin-top: 20px;
    }

    #performanceTable { font-size: 12px; width: 100% !important; }
    #performanceTable thead th {
        background-color: #f8fafc;
        color: #475569;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        padding: 12px 10px;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
    }
    #performanceTable tbody td {
        padding: 12px 10px;
        vertical-align: middle;
        font-size: 13px;
        color: #334155;
        white-space: nowrap;
        font-weight: 500;
    }
    #performanceTable tbody tr:hover { background-color: #f8fafc; }

    /* Date Filter Row */
    .top-filter-row {
        display: flex;
        align-items: center;
        gap: 15px;
        background: white;
        padding: 14px 20px;
        border-radius: 8px;
        border: 1px solid #eaedf2;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        flex-wrap: wrap;
    }
    .filter-group-date {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .filter-group-date label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin: 0;
        white-space: nowrap;
    }
    .date-input, .shift-select {
        padding: 6px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 13px;
        color: #334155;
        font-weight: 500;
    }
    .date-input:focus, .shift-select:focus {
        outline: none;
        border-color: #1963f2;
        box-shadow: 0 0 0 2px rgba(25,99,242,0.15);
    }
    
    .text-red { color: #dc2626; font-weight: 700; }
    .text-orange { color: #ea580c; font-weight: 700; }

    /* Skeleton Loading Overlay */
    .skeleton-overlay {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(255, 255, 255, 0.85);
        z-index: 10;
        display: none;
        flex-direction: column;
        padding: 20px;
        backdrop-filter: blur(2px);
    }
    .skeleton-row {
        height: 25px;
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: loadingSkeleton 1.5s infinite;
        margin-bottom: 12px;
        border-radius: 4px;
        opacity: 0.7;
    }
    @keyframes loadingSkeleton {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    .dataTables_processing {
        display: none !important;
    }
    
    #exportLoading {
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(255,255,255,0.8);
        z-index: 9999;
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    #exportLoading .spinner-border {
        width: 3rem; height: 3rem; color: #1963f2;
    }

    /* ===== FLEET SPEED PERFORMANCE ===== */
    .mode-tabs-wrap {
        display: inline-flex;
        gap: 6px;
        border-bottom: 1px solid #e2e8f0;
        width: 100%;
        margin-bottom: 18px;
    }
    .mode-tab-btn {
        background: transparent;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 10px 16px;
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .mode-tab-btn:hover {
        color: #0f172a;
    }
    .mode-tab-btn.active {
        color: #2563eb;
        border-bottom-color: #2563eb;
    }
    .threshold-legend {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 6px 12px;
        font-size: 12px;
    }
    .threshold-pill {
        padding: 3px 9px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 11px;
    }
    .threshold-pill-blue { background: #eff6ff; color: #1d4ed8; }
    .threshold-pill-yellow { background: #fef3c7; color: #b45309; }
    .threshold-pill-red { background: #fee2e2; color: #b91c1c; }
    .threshold-pill-bd { background: #f1f5f9; color: #475569; }

    .fleet-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 1100px) {
        .fleet-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .fleet-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        border-left-width: 4px;
    }
    .fleet-kpi-total { border-left-color: #334155; }
    .fleet-kpi-blue { border-left-color: #2563eb; }
    .fleet-kpi-yellow { border-left-color: #d97706; }
    .fleet-kpi-red { border-left-color: #e11d48; }
    .fleet-kpi-bd { border-left-color: #64748b; }
    .fleet-kpi-label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.04em;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 6px;
    }
    .fleet-kpi-val {
        font-size: 26px;
        font-weight: 700;
        line-height: 1.1;
        margin-bottom: 4px;
    }
    .fleet-kpi-sub {
        font-size: 11px;
        color: #64748b;
    }

    .badge-fleet-blue { background: #dbeafe; color: #1d4ed8; font-weight: 700; padding: 3px 9px; border-radius: 999px; font-size: 11px; display: inline-block; }
    .badge-fleet-yellow { background: #fef3c7; color: #b45309; font-weight: 700; padding: 3px 9px; border-radius: 999px; font-size: 11px; display: inline-block; }
    .badge-fleet-red { background: #fee2e2; color: #b91c1c; font-weight: 700; padding: 3px 9px; border-radius: 999px; font-size: 11px; display: inline-block; }
    .badge-fleet-bd { background: #e2e8f0; color: #475569; font-weight: 700; padding: 3px 9px; border-radius: 999px; font-size: 11px; display: inline-block; }
    .badge-fleet-nodata { background: #f8fafc; color: #64748b; border: 1px solid #cbd5e1; font-weight: 600; padding: 2px 8px; border-radius: 999px; font-size: 11px; display: inline-block; }

    .status-chip-rfu { background: #dcfce7; color: #15803d; font-weight: 700; padding: 3px 10px; border-radius: 6px; font-size: 11px; }
    .status-chip-bd { background: #fee2e2; color: #b91c1c; font-weight: 700; padding: 3px 10px; border-radius: 6px; font-size: 11px; }
    .status-chip-standby { background: #fef3c7; color: #b45309; font-weight: 700; padding: 3px 10px; border-radius: 6px; font-size: 11px; }

    .fleet-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 14px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: space-between;
    }

    /* Tiered Database Unit Picker */
    .unit-picker-panel {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px;
    }
    .unit-picker-grid {
        max-height: 210px;
        overflow-y: auto;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
        gap: 6px;
        padding: 4px 2px;
    }
    .unit-picker-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        padding: 6px 9px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        cursor: pointer;
        font-size: 12px;
        transition: all 0.12s ease;
        user-select: none;
    }
    .unit-picker-item:hover {
        border-color: #2563eb;
        background: #eff6ff;
    }
    .unit-picker-item.selected {
        border-color: #2563eb;
        background: #dbeafe;
        color: #1e3a8a;
        font-weight: 600;
    }
    .selected-chips-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        min-height: 36px;
        padding: 6px 8px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
    }
    .selected-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #2563eb;
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 999px;
    }
    .selected-chip button {
        border: none;
        background: transparent;
        color: #ffffff;
        padding: 0;
        line-height: 1;
        cursor: pointer;
        font-size: 13px;
    }

    /* Perapihan UI Filter, Kolom Unit, Aksi, Sorting, Pagination & Modal Sub-Tabs */
    .fleet-live-meta-bar {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12px;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 5px 10px;
    }
    .fleet-filter-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        flex: 1 1 auto;
    }
    .fleet-filter-controls .form-control-sm,
    .fleet-filter-controls .form-select-sm {
        height: 34px;
        border-radius: 8px;
    }
    .hd-unit-list-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 4px;
        max-width: 340px;
    }
    .hd-mini-pill {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        padding: 1px 6px;
        font-size: 11px;
        font-weight: 500;
        line-height: 1.4;
        white-space: nowrap;
    }
    .btn-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        white-space: nowrap;
        flex-wrap: nowrap;
    }
    .th-sortable {
        cursor: pointer;
        user-select: none;
        transition: background-color 0.12s ease, color 0.12s ease;
        border-radius: 6px;
    }
    .th-sortable:hover {
        background-color: #f1f5f9;
        color: #1d4ed8;
    }
    .th-sortable.sort-active {
        color: #2563eb;
        background-color: #eff6ff;
    }
    .sort-icon {
        display: inline-block;
        margin-left: 4px;
        font-size: 11px;
        color: #94a3b8;
    }
    .th-sortable.sort-active .sort-icon {
        color: #2563eb;
    }
    .fleet-pagination-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 0 0 8px 8px;
        font-size: 12.5px;
    }
    .fleet-area-kop-row td,
    .saved-area-kop-row td {
        padding: 9px 14px !important;
        border-top: 2px solid #cbd5e1 !important;
        border-bottom: 1px solid #cbd5e1 !important;
    }
    .fleet-area-kop-inner {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .fleet-area-kop-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 800;
        font-size: 12px;
        letter-spacing: 0.4px;
        text-transform: uppercase;
    }
    .fleet-area-kop-stats {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
    }
    .fleet-modal-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 14px;
        padding-bottom: 8px;
    }
    .fleet-modal-tab-btn {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        border-radius: 8px;
        padding: 7px 14px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .fleet-modal-tab-btn:hover {
        border-color: #2563eb;
        color: #1d4ed8;
    }
    .fleet-modal-tab-btn.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    @media (max-width: 768px) {
        .fleet-filter-controls { flex-direction: column; align-items: stretch; }
        .fleet-filter-controls > * { width: 100% !important; min-width: 0 !important; }
    }

    /* Separate Per-PC Mode vs Per-Unit Mode completely (override Bootstrap .d-flex & hide Sidebar in PC mode) */
    body.fleet-mode-active .unit-only-control,
    body.fleet-mode-active .sidebar,
    body.fleet-mode-active #expandSidebarFab {
        display: none !important;
    }
    body.unit-mode-active .fleet-only-control {
        display: none !important;
    }
</style>
@endsection

@section('sidebar')
<!-- Device Filter Search -->
<div class="filter-section px-4 py-3">
    <div class="filter-label">DEVICE FILTER</div>
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="search" class="form-control" id="deviceSearch" placeholder="Search device...">
    </div>
</div>

<!-- Location Filter -->
<div class="filter-section px-4 py-3">
    <div class="filter-label">LOCATION</div>
    <select class="form-select form-select-sm" id="locationFilter">
        <option value="">Semua</option>
        @foreach($locations as $loc)
            <option value="{{ $loc }}">{{ $loc }}</option>
        @endforeach
    </select>
</div>

<!-- Series Filter -->
<div class="filter-section px-4 py-3">
    <div class="filter-label">SERIES</div>
    <select class="form-select form-select-sm" id="seriesFilter">
        <option value="">Semua</option>
        @foreach($seriesList as $s)
            <option value="{{ $s }}">{{ $s }}</option>
        @endforeach
    </select>
</div>

<!-- Actions -->
<div class="px-4 py-3 d-flex justify-content-between align-items-center border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
    <button class="btn-select-all" id="selectAllBtn"><i class="far fa-check-square me-1"></i> Select All</button>
    <button class="btn-clear" id="clearBtn"><i class="fas fa-times"></i> Clear</button>
</div>

<!-- Tree View -->
<div class="filter-section px-4 py-3 border-0">
    <ul class="tree-view">
        <li class="tree-item">
            <div class="tree-parent open">
                <i class="fas fa-chevron-right toggle-icon me-2"></i>
                <input type="checkbox" class="tree-checkbox group-checkbox" data-group="all" checked>
                <i class="fas fa-car-side group-icon" style="color: #0d9488;"></i>
                <span style="font-weight: 700; color: #f8fafc;">ALL GPE</span>
                <span class="group-count" id="totalDeviceCount">({{ $totalDevices }}|<span style="color: #4ade80; font-weight: 700;">{{ $totalActive }}</span>)</span>
            </div>
            <ul class="tree-children">
                @foreach($deviceGroups as $groupName => $groupData)
                    <li class="tree-item">
                        <div class="tree-parent">
                            <i class="fas fa-chevron-right toggle-icon me-2"></i>
                            <input type="checkbox" class="tree-checkbox group-checkbox" data-group="{{ Str::slug($groupName) }}" checked>
                            @php
                                $icon = 'fa-car';
                                if(str_contains($groupName, 'BUS')) $icon = 'fa-bus';
                                elseif(str_contains($groupName, 'DT')) $icon = 'fa-truck-moving';
                                elseif(str_contains($groupName, 'FT') || str_contains($groupName, 'WT')) $icon = 'fa-truck';
                                elseif(str_contains($groupName, 'HD')) $icon = 'fa-truck-front';
                            @endphp
                            <i class="fas {{ $icon }} group-icon" style="color: #0d9488;"></i>
                            <span style="font-weight: 700; color: #cbd5e1;">{{ $groupName }}</span>
                            <span class="group-count">({{ $groupData['total'] }}|<span style="color: #4ade80; font-weight: 700;">{{ $groupData['active'] }}</span>)</span>
                        </div>
                        <ul class="tree-children">
                            @foreach($groupData['devices'] as $device)
                                <li class="tree-child" data-device-name="{{ strtolower($device->device_name) }}" data-location="{{ strtoupper(trim($device->lokasi ?: ($device->location ?? ''))) }}" data-series="{{ strtoupper(trim($device->series ?? '')) }}">
                                    <input type="checkbox" class="tree-checkbox device-checkbox" value="{{ $device->device_id }}" checked data-group="{{ Str::slug($groupName) }}">
                                    @php
                                        $dIcon = 'fa-car';
                                        if(str_contains($device->device_name, 'BUS') || str_contains($device->device_name, '-B-')) $dIcon = 'fa-bus';
                                        elseif(str_contains($device->device_name, '-DT-')) $dIcon = 'fa-truck-moving';
                                        elseif(str_contains($device->device_name, '-FT-') || str_contains($device->device_name, '-WT-')) $dIcon = 'fa-truck';
                                        elseif(str_contains($device->device_name, '-HD-')) $dIcon = 'fa-truck-front';
                                        $iconColor = $device->status === 'active' ? '#22c55e' : '#cbd5e1';
                                    @endphp
                                    <i class="fas {{ $dIcon }} group-icon me-2" style="color: {{ $iconColor }}; font-size: 11px;"></i>
                                    <span>{{ $device->device_name }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        </li>
    </ul>
</div>

<!-- System Active -->
<div class="system-active-box mt-auto">
    <div class="system-active-title">Siap</div>
</div>
@endsection

@section('content')
<script>document.body.classList.add('fleet-mode-active');</script>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-2">
    <div>
        <div class="page-title mb-1">
            <i class="fas fa-truck-fast"></i>
            <h1>Fleet Speed Performance</h1>
        </div>
        <p class="page-subtitle mb-0">Monitoring performa kecepatan per PC / Fleet berbasis Settingan Fleet dan detail per unit</p>
    </div>

    <div class="d-flex flex-column align-items-end gap-2 fleet-only-control">
        <div class="threshold-legend" id="thresholdLegendWrap">
            <span class="text-muted fw-semibold me-1">Threshold:</span>
            <span class="threshold-pill threshold-pill-blue">Bagus &ge; <span id="legendGoodMin">{{ number_format($fleetThresholds['good_min'] ?? 22, 1) }}</span> km/h</span>
            <span class="threshold-pill threshold-pill-yellow">Kurang <span id="legendWarnRange">{{ number_format($fleetThresholds['warn_min'] ?? 18, 1) }}&ndash;{{ number_format(max(($fleetThresholds['good_min'] ?? 22) - 0.1, ($fleetThresholds['warn_min'] ?? 18)), 1) }}</span> km/h</span>
            <span class="threshold-pill threshold-pill-red">Under &lt; <span id="legendUnderMax">{{ number_format($fleetThresholds['warn_min'] ?? 18, 1) }}</span> km/h</span>
            <span class="threshold-pill threshold-pill-bd">BD / Breakdown</span>
            <span class="threshold-pill bg-light text-primary border border-primary-subtle">Hitung AVG: <span id="legendMinSpeed">&ge; 5.0</span> km/h</span>
        </div>
        <div class="fleet-live-meta-bar" id="fleetHeaderMetaBar">
            @if($canManageAllMcc ?? false)
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="fas fa-layer-group me-1"></i> Semua Area MCC</span>
                <span class="text-muted">|</span>
            @elseif(!empty($currentMccLabel))
                <span class="badge bg-info-subtle text-dark border border-info-subtle"><i class="fas fa-shield-alt me-1"></i> {{ $currentMccLabel }}</span>
                <span class="text-muted">|</span>
            @endif
            <span><i class="far fa-clock text-primary me-1"></i> Pembaruan: <strong id="headerUpdatedAt">-</strong></span>
            <span class="text-muted">|</span>
            <span>Jam Berjalan: <strong id="headerCurrentHour">-</strong></span>
            <span id="headerWindowStatusBadge" class="badge bg-light text-dark border">-</span>
        </div>
    </div>
</div>

<!-- Shared Top Filter Row -->
<div class="top-filter-row d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
    <div class="d-flex flex-wrap align-items-center gap-4">
        <div class="filter-group-date">
            <label>TANGGAL</label>
            <input type="date" id="filterDate" class="date-input" value="{{ date('Y-m-d') }}">
        </div>
        <div class="filter-group-date">
            <label>WAKTU</label>
            <select id="filterShift" class="shift-select" style="min-width: 195px;">
                <option value="shift1">Shift 1 (07:00 - 19:00)</option>
                <option value="shift2">Shift 2 (19:00 - 07:00)</option>
                <option value="op_malam">Operasional Malam (19:00 - 00:00)</option>
                <option value="op_dini_hari">Operasional Dini Hari (00:00 - 07:00)</option>
                <option value="op_pagi">Operasional Pagi (07:00 - 12:00)</option>
                <option value="op_siang">Operasional Siang (12:00 - 19:00)</option>
            </select>
        </div>
        <div class="filter-group-date unit-only-control" style="display: none;">
            <label>PER JAM</label>
            <select id="filterHour" class="shift-select" style="min-width: 120px;">
                <option value="">Semua Jam</option>
            </select>
        </div>
    </div>

    <!-- Action Buttons Fleet Mode -->
    <div class="ms-auto d-flex flex-wrap align-items-center gap-2 fleet-only-control">
        <div class="input-group input-group-sm" style="width: auto;" title="Batas minimal kecepatan (km/h) yang dihitung ke dalam AVG Speed">
            <span class="input-group-text bg-white fw-semibold text-secondary">Filter km/h</span>
            <select id="fleetMinSpeedFilter" class="form-select form-select-sm bg-white text-dark fw-semibold" style="width: auto; min-width: 118px;">
                <option value="0">Semua (&gt; 0)</option>
                <option value="1">&ge; 1 km/h</option>
                <option value="2">&ge; 2 km/h</option>
                <option value="3">&ge; 3 km/h</option>
                <option value="4">&ge; 4 km/h</option>
                <option value="5" selected>&ge; 5 km/h</option>
                <option value="6">&ge; 6 km/h</option>
                <option value="7">&ge; 7 km/h</option>
                <option value="8">&ge; 8 km/h</option>
                <option value="10">&ge; 10 km/h</option>
                <option value="12">&ge; 12 km/h</option>
                <option value="15">&ge; 15 km/h</option>
            </select>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnRefreshFleet" title="Muat ulang data terbaru">
            <i class="fas fa-sync-alt me-1"></i> Refresh
        </button>
        <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnOpenFleetSetting">
            <i class="fas fa-sliders-h me-1"></i> Kelola Settingan Fleet
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnOpenThresholdModal">
            <i class="fas fa-palette me-1"></i> Threshold Warna
        </button>
        <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnExportFleet">
            <i class="fas fa-file-excel me-1"></i> Export Per PC
        </button>
    </div>

    <!-- Action Buttons Per Unit Mode -->
    <div class="ms-auto d-flex flex-wrap align-items-center gap-2 unit-only-control" style="display: none;">
        <span class="records-badge me-2" id="unitCountBadge"><i class="fas fa-database me-1"></i><span>0 unit</span></span>
        <button type="button" class="btn btn-outline-success btn-sm btn-export-selected">
            <i class="fas fa-file-excel me-1"></i> Export Selected
        </button>
        <button type="button" class="btn btn-success btn-sm btn-export-all">
            <i class="fas fa-file-excel me-1"></i> Export All
        </button>
    </div>
</div>

<!-- Mode Switch Tabs -->
<div class="mode-tabs-wrap">
    <button type="button" class="mode-tab-btn active" id="tabFleetBtn">
        <i class="fas fa-layer-group me-1"></i> Per PC / Fleet (Settingan Fleet)
    </button>
    <button type="button" class="mode-tab-btn" id="tabUnitBtn">
        <i class="fas fa-truck me-1"></i> Per Unit (Tampilan Eksisting)
    </button>
</div>

<!-- ===================== FLEET MODE SECTION ===================== -->
<div id="fleetSection">
    <!-- 5 KPI Cards -->
    <div class="fleet-kpi-grid">
        <div class="fleet-kpi-card fleet-kpi-total">
            <div class="fleet-kpi-label">Total PC / Fleet</div>
            <div class="fleet-kpi-val text-dark" id="kpiTotalPc">0</div>
            <div class="fleet-kpi-sub" id="kpiRfuBd">0 RFU | 0 BD</div>
        </div>
        <div class="fleet-kpi-card fleet-kpi-blue">
            <div class="fleet-kpi-label" style="color:#1d4ed8;">Bagus (Biru)</div>
            <div class="fleet-kpi-val text-primary" id="kpiBlueCount">0</div>
            <div class="fleet-kpi-sub" id="kpiBlueHint">Sesuai filter waktu/shift</div>
        </div>
        <div class="fleet-kpi-card fleet-kpi-yellow">
            <div class="fleet-kpi-label" style="color:#b45309;">Kurang (Kuning)</div>
            <div class="fleet-kpi-val" style="color:#d97706;" id="kpiYellowCount">0</div>
            <div class="fleet-kpi-sub">Perlu pemantauan</div>
        </div>
        <div class="fleet-kpi-card fleet-kpi-red">
            <div class="fleet-kpi-label" style="color:#b91c1c;">Under (Merah)</div>
            <div class="fleet-kpi-val text-danger" id="kpiRedCount">0</div>
            <div class="fleet-kpi-sub">Prioritas dijaga</div>
        </div>
        <div class="fleet-kpi-card fleet-kpi-bd">
            <div class="fleet-kpi-label">Jumlah Unit</div>
            <div class="fleet-kpi-val text-dark" id="kpiTotalUnits">0</div>
            <div class="fleet-kpi-sub" id="kpiUnitActiveHint">0 aktif beroperasi</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="fleet-filter-bar">
        <div class="fleet-filter-controls">
            <input type="text" id="fleetSearchInput" class="form-control form-control-sm" style="min-width: 220px; width: 220px;" placeholder="Cari PC / Posisi / No HD...">
            @if($canManageAllMcc ?? false)
                <select id="fleetMccAreaFilter" class="form-select form-select-sm fw-semibold" style="min-width: 175px; width: auto;">
                    <option value="">Semua Area MCC</option>
                    @foreach($mccAreaOptions ?? [] as $areaKey => $areaLabel)
                        <option value="{{ $areaKey }}">{{ $areaLabel }}</option>
                    @endforeach
                    <option value="UMUM">Data Lama (Umum)</option>
                </select>
            @elseif(!empty($currentMccLabel))
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-2" style="font-size: 12px;">
                    <i class="fas fa-map-marker-alt me-1"></i> {{ $currentMccLabel }}
                </span>
            @endif
            <select id="fleetPosisiFilter" class="form-select form-select-sm" style="min-width: 165px; width: auto;">
                <option value="">Semua Posisi</option>
            </select>
            <select id="fleetColorFilter" class="form-select form-select-sm" style="min-width: 175px; width: auto;">
                <option value="">Semua Indikator</option>
                <option value="good">Bagus (Biru)</option>
                <option value="warn">Kurang (Kuning)</option>
                <option value="under">Under (Merah)</option>
            </select>
            <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnResetFleetFilters" style="height: 34px; white-space: nowrap;">
                <i class="fas fa-undo me-1"></i> Reset Filter
            </button>
        </div>
        <div class="text-muted small fw-semibold" style="white-space: nowrap;" id="fleetWindowLabel">-</div>
    </div>

    <!-- Empty State Banner -->
    <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3" id="fleetEmptyState" style="display: none !important; border-radius: 10px;">
        <div>
            <div class="fw-bold text-dark"><i class="fas fa-info-circle text-primary me-1"></i> Belum ada Settingan Fleet untuk tanggal &amp; shift ini</div>
            <div class="small text-muted">Klik <strong>Kelola Settingan Fleet</strong> untuk upload Excel Settingan Fleet atau salin dari shift sebelumnya.</div>
        </div>
        <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnEmptyOpenSetting">
            <i class="fas fa-file-excel me-1"></i> Import Settingan Fleet
        </button>
    </div>

    <!-- Fleet Data Table -->
    <div class="table-container p-0" style="position: relative; overflow: hidden;">
        <div class="skeleton-overlay" id="fleetSkeleton" style="display: none;">
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
        </div>
        <div class="table-responsive">
            <table id="fleetPerformanceTable" class="table table-borderless align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 48px;">#</th>
                        <th>EXCA / PC</th>
                        <th>POSISI</th>
                        <th>STATUS</th>
                        <th>UNIT (AKTIF / TOTAL)</th>
                        <th class="th-sortable" data-sort-key="avg_3h" title="Klik untuk mengurutkan 3 Jam Pertama">
                            3 JAM PERTAMA <span class="sort-icon">&#8597;</span>
                            <div class="text-muted fw-normal" style="font-size: 11px;" id="col3hSub">-</div>
                        </th>
                        <th class="th-sortable" data-sort-key="avg_5h" title="Klik untuk mengurutkan 5 Jam Pertama">
                            5 JAM PERTAMA <span class="sort-icon">&#8597;</span>
                            <div class="text-muted fw-normal" style="font-size: 11px;" id="col5hSub">-</div>
                        </th>
                        <th class="th-sortable" data-sort-key="avg_shift" title="Klik untuk mengurutkan Avg Shift">
                            AVG SHIFT <span class="sort-icon">&#8597;</span>
                        </th>
                        <th>MAX SPEED</th>
                        <th class="text-end" style="width: 120px;">RINCIAN</th>
                    </tr>
                </thead>
                <tbody id="fleetTableBody">
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">Memuat data fleet...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar Main Fleet Table -->
        <div class="fleet-pagination-bar" id="fleetPaginationBar">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-muted">Tampilkan</span>
                <select id="fleetPageSize" class="form-select form-select-sm bg-white text-dark border" style="width: auto; min-width: 78px;">
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                    <option value="200">200</option>
                    <option value="300">300</option>
                    <option value="400">400</option>
                    <option value="500">500</option>
                </select>
                <span class="text-muted" id="fleetPageInfo">Menampilkan 0–0 dari 0 data</span>
            </div>
            <div class="btn-action-group" id="fleetPageControls"></div>
        </div>
    </div>
</div>

<!-- ===================== EXISTING PER-UNIT SECTION ===================== -->
<div id="unitSection" style="display: none;">
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="summary-card">
                <div class="summary-title">TOTAL RECORDS</div>
                <div class="summary-value" id="cardTotalRecords">0</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="summary-card">
                <div class="summary-title">AVG SPEED</div>
                <div class="summary-value text-primary" id="cardAvgSpeed">0.0 <span style="font-size: 16px;">km/h</span></div>
                <div class="summary-desc">Rata-rata semua unit</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="summary-card">
                <div class="summary-title">MAX SPEED</div>
                <div class="summary-value text-danger" id="cardMaxSpeed">0.0 <span style="font-size: 16px;">km/h</span></div>
                <div class="summary-desc">Kecepatan tertinggi</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="summary-card">
                <div class="summary-title">DEVICES</div>
                <div class="summary-value" id="cardDevices">0</div>
                <div class="summary-desc">Kendaraan aktif</div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-container" style="position: relative;">
        <div class="skeleton-overlay" id="tableSkeleton">
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
        </div>

        <table id="performanceTable" class="table table-borderless">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAllRows"></th>
                    <th style="width: 50px;">#</th>
                    <th>DEVICE NAME</th>
                    <th>WAKTU</th>
                    <th>AVG SPEED</th>
                    <th>MAX SPEED</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Loading Overlay -->
<div id="exportLoading">
    <div class="spinner-border" role="status">
        <span class="visually-hidden">Loading...</span>
    </div>
    <div class="mt-3 fw-bold" style="color: #1e293b;" id="loadingOverlayText">Generating File...</div>
    <div class="text-muted small mt-1">Please wait, this may take a moment.</div>
</div>

<!-- ===================== MODAL 1: DETAIL UNIT PER PC ===================== -->
<div class="modal fade" id="fleetDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="detailModalTitle">Detail Unit - PC</h5>
                    <div class="small text-muted" id="detailModalSubtitle">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted fw-semibold">3 JAM PERTAMA</div><div class="fs-5 fw-bold" id="detailAvg3h">-</div></div></div>
                    <div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted fw-semibold">5 JAM PERTAMA</div><div class="fs-5 fw-bold" id="detailAvg5h">-</div></div></div>
                    <div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted fw-semibold">AVG FULL SHIFT</div><div class="fs-5 fw-bold text-primary" id="detailAvgShift">-</div></div></div>
                    <div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted fw-semibold">MAX SPEED SHIFT</div><div class="fs-5 fw-bold text-danger" id="detailMaxShift">-</div></div></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>KODE UNIT</th>
                                <th>DEVICE NAME (DB)</th>
                                <th>LOKASI DB</th>
                                <th class="text-end">3 JAM</th>
                                <th class="text-end">5 JAM</th>
                                <th class="text-end">AVG SHIFT</th>
                                <th class="text-end">MAX SPEED</th>
                                <th class="text-center">INDIKATOR 5J</th>
                            </tr>
                        </thead>
                        <tbody id="detailModalBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ===================== MODAL 2: KELOLA SETTINGAN FLEET ===================== -->
<div class="modal fade" id="fleetSettingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fas fa-sliders-h text-primary me-2"></i>Kelola Settingan Fleet</h5>
                    <div class="small text-muted">Target aktif: <strong id="modalTargetLabel">-</strong></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Banner Info -->
                <div class="alert alert-primary py-2 px-3 small mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <i class="fas fa-lightbulb me-1"></i>
                        <strong>Kelola Settingan Fleet:</strong> Pengaturan berbasis <strong>Shift 1</strong> &amp; <strong>Shift 2</strong> (mengikuti tanggal &amp; shift induk di dashboard).
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary bg-white fw-semibold" id="btnReloadSettingList" style="white-space: nowrap;">
                        <i class="fas fa-sync-alt me-1"></i> Muat Ulang Daftar
                    </button>
                </div>

                <!-- Sub-Tab Navigation Inside Modal -->
                <div class="fleet-modal-tabs" id="fleetModalNav">
                    <button type="button" class="fleet-modal-tab-btn active" data-modal-tab="import" id="btnModalTabImport">
                        <i class="fas fa-file-excel me-1"></i> Import Excel / Salin Shift
                    </button>
                    <button type="button" class="fleet-modal-tab-btn" data-modal-tab="list" id="btnModalTabList">
                        <i class="fas fa-list me-1"></i> Daftar Tersimpan (<span id="savedFleetCount">0</span> PC)
                    </button>
                </div>

                <!-- SUB-TAB 1: DAFTAR TERSIMPAN + PAGINATION -->
                <div id="modalTabPaneList">
                    <div class="card border shadow-none">
                        <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="text" id="savedFleetSearchInput" class="form-control form-control-sm" style="min-width: 220px;" placeholder="Cari EXCA/PC, posisi, atau no unit...">
                                @if($canManageAllMcc ?? false)
                                    <select id="savedFleetAreaFilter" class="form-select form-select-sm fw-semibold" style="min-width: 175px; width: auto;">
                                        <option value="">Semua Area MCC</option>
                                        @foreach($mccAreaOptions ?? [] as $areaKey => $areaLabel)
                                            <option value="{{ $areaKey }}">{{ $areaLabel }}</option>
                                        @endforeach
                                        <option value="UMUM">Data Lama (Umum)</option>
                                    </select>
                                @endif
                            </div>
                            <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnModalGoImport">
                                <i class="fas fa-file-excel me-1"></i> Import Excel / Salin Shift
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 40px;">#</th>
                                        <th style="min-width: 110px;">EXCA / PC</th>
                                        <th style="min-width: 110px;">POSISI</th>
                                        <th style="width: 90px;">STATUS</th>
                                        <th>UNIT HAULER &rarr; DATABASE</th>
                                        <th class="text-end" style="width: 120px; white-space: nowrap;">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody id="fleetSettingsListBody">
                                    <tr><td colspan="6" class="text-center text-muted py-3">Memuat daftar...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="fleet-pagination-bar" id="savedFleetPaginationBar">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="text-muted">Tampilkan</span>
                                <select id="savedFleetPageSize" class="form-select form-select-sm bg-white text-dark border" style="width: auto; min-width: 78px;">
                                    <option value="50" selected>50</option>
                                    <option value="100">100</option>
                                    <option value="200">200</option>
                                    <option value="300">300</option>
                                    <option value="400">400</option>
                                    <option value="500">500</option>
                                </select>
                                <span class="text-muted" id="savedFleetPageInfo">Menampilkan 0–0 dari 0 PC</span>
                            </div>
                            <div class="btn-action-group" id="savedFleetPageControls"></div>
                        </div>
                    </div>
                </div>

                <!-- SUB-TAB 2: TAMBAH / EDIT 1 PC + TIERED DB PICKER -->
                <div id="modalTabPaneForm" style="display: none;">
                    <div class="card border shadow-none mb-0">
                        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                            <span class="fw-bold small" id="singleFormTitle"><i class="fas fa-plus-circle text-primary me-1"></i> Tambah / Edit 1 PC</span>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" id="btnResetFleetForm">Reset Form</button>
                        </div>
                        <div class="card-body py-3">
                            <input type="hidden" id="fleetEditId" value="">
                            <input type="hidden" id="fleetEditMccArea" value="">
                            @if($canManageAllMcc ?? false)
                                <div class="mb-2">
                                    <label class="form-label small fw-bold mb-1">Area Pit MCC <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm fw-semibold" id="fleetFormMccArea" style="max-width: 280px;">
                                        <option value="">-- Pilih Area MCC --</option>
                                        @foreach($mccAreaOptions ?? [] as $areaKey => $areaLabel)
                                            <option value="{{ $areaKey }}">{{ $areaLabel }}</option>
                                        @endforeach
                                        <option value="UMUM">Data Lama (Umum)</option>
                                    </select>
                                </div>
                            @endif
                            <div class="row g-2 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">EXCA / PC <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" id="fleetInputPcCode" placeholder="Contoh: PC 01, PC 2101, EXCA 2005">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">POSISI (Area / Pit / Front / Disposal)</label>
                                    <input type="text" class="form-control form-control-sm" id="fleetInputPosisi" list="posisiSuggestionsList" placeholder="Pilih saran atau ketik bebas, misal: F1, C2, LOW WALL C2">
                                    <datalist id="posisiSuggestionsList">
                                        @foreach($posisiSuggestions ?? [] as $pos)
                                            <option value="{{ $pos }}">
                                        @endforeach
                                    </datalist>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">STATUS <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" id="fleetInputStatus">
                                        <option value="RFU" selected>RFU (Ready For Use)</option>
                                        <option value="BD">BD (Breakdown)</option>
                                        <option value="STANDBY">STANDBY</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Tiered Database Unit Picker -->
                            <div class="unit-picker-panel mb-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="small fw-bold text-dark">
                                        <i class="fas fa-database text-primary me-1"></i> Pilih Unit Hauler dari Database (Pilih Grup &rarr; Klik Unit)
                                    </div>
                                    <div class="btn-action-group">
                                        <span class="badge bg-light text-dark border" id="pickerMatchCount">0 unit tampil</span>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="btnPickerSelectFiltered">Pilih Hasil</button>
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" id="btnPickerClearAll">Kosongkan Pilihan</button>
                                    </div>
                                </div>

                                <!-- Tiered Filter Dropdowns -->
                                <div class="row g-2 mb-2">
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-semibold mb-0">1. Grup Unit</label>
                                        <select class="form-select form-select-sm" id="pickerGroupFilter">
                                            <option value="HAULER" selected>Semua Hauler (HD &amp; DT)</option>
                                            <option value="">ALL GPE (Semua Grup)</option>
                                            @foreach($fleetGroupOptions ?? [] as $grp)
                                                <option value="{{ $grp }}">{{ $grp }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-semibold mb-0">2. Location DB</label>
                                        <select class="form-select form-select-sm" id="pickerLocationFilter">
                                            <option value="">Semua Location DB</option>
                                            @foreach($pickerLocations ?? $locations as $loc)
                                                <option value="{{ $loc }}">{{ $loc }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-semibold mb-0">3. Series</label>
                                        <select class="form-select form-select-sm" id="pickerSeriesFilter">
                                            <option value="">Semua Series</option>
                                            @foreach($pickerSeriesList ?? $seriesList as $ser)
                                                <option value="{{ $ser }}">{{ $ser }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-semibold mb-0">4. Cari Nomor / Nama</label>
                                        <input type="text" class="form-control form-control-sm" id="pickerSearchInput" placeholder="Ketik 705, DT-12, HD...">
                                    </div>
                                </div>

                                <!-- Interactive Clickable Grid -->
                                <div class="unit-picker-grid mb-2" id="dbUnitPickerGrid"></div>

                                <!-- Selected Chips & Optional Quick Text Sync -->
                                <div class="row g-2 align-items-start">
                                    <div class="col-md-8">
                                        <label class="form-label small fw-semibold mb-1">Unit Terpilih (<span id="selectedUnitCount">0</span> unit):</label>
                                        <div class="selected-chips-wrap" id="selectedUnitChips">
                                            <span class="text-muted small">Belum ada unit dipilih. Klik unit di kotak atas.</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Atau Tambah Cepat via Teks</label>
                                        <input type="text" class="form-control form-control-sm" id="fleetInputHdCodes" placeholder="GPE-HD-705, 805, DT-1227">
                                        <div class="form-text" style="font-size: 11px;">Otomatis tersinkron dengan pilihan chip di kiri.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <button type="button" class="btn btn-light btn-sm" id="btnBackToSavedList">
                                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar
                                </button>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold px-4" id="btnSaveSingleFleet">
                                    <i class="fas fa-save me-1"></i> Simpan PC &amp; Daftar Unit
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SUB-TAB 3: IMPORT EXCEL / COPY-PASTE & SALIN SHIFT -->
                <div id="modalTabPaneImport" style="display: none;">
                    @if($canManageAllMcc ?? false)
                        <div class="alert alert-warning border py-2 px-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small fw-semibold text-dark">
                                <i class="fas fa-sitemap text-warning me-1"></i>
                                <strong>Area MCC Tujuan:</strong> Pilih pit MCC sebelum Import atau Salin data agar data tidak tercampur.
                            </div>
                            <select id="modalUploadMccArea" class="form-select form-select-sm bg-white fw-semibold" style="min-width: 230px; width: auto;">
                                <option value="">-- Pilih Area MCC Tujuan --</option>
                                @foreach($mccAreaOptions ?? [] as $areaKey => $areaLabel)
                                    <option value="{{ $areaKey }}">{{ $areaLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif(!empty($currentMccLabel))
                        <div class="alert alert-info border py-2 px-3 mb-3 small">
                            <i class="fas fa-lock me-1"></i> Import &amp; salin Settingan Fleet Anda otomatis disimpan khusus ke <strong>{{ $currentMccLabel }}</strong>.
                        </div>
                    @endif
                    <div class="row g-3">
                        <div class="col-lg-8">
                            <div class="card border shadow-none h-100">
                                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small"><i class="fas fa-file-excel text-success me-1"></i> Import Excel Settingan Fleet (.xlsx / .csv / Copy-Paste)</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnTogglePasteArea">
                                        <i class="fas fa-paste me-1"></i> Toggle Copy-Paste Teks Excel
                                    </button>
                                </div>
                                <div class="card-body py-2 px-3">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Pilih File Excel (.xlsx, .xls, .csv)</label>
                                            <input type="file" class="form-control form-control-sm" id="fleetExcelFile" accept=".xlsx,.xls,.csv,.txt">
                                        </div>
                                        <div class="col-md-6 d-flex flex-wrap gap-2">
                                            <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="btnPreviewImport">
                                                <i class="fas fa-eye me-1"></i> Preview Hasil Baca
                                            </button>
                                            <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnCommitImport">
                                                <i class="fas fa-file-import me-1"></i> Import &amp; Simpan Semua
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mt-2" id="pasteMatrixWrap" style="display: none;">
                                        <label class="form-label small text-muted mb-1">Atau tempel blok tabel Settingan Fleet dari Excel / WhatsApp:</label>
                                        <textarea class="form-control form-control-sm" id="fleetImportRawText" rows="5" placeholder="Tempel baris EXCA / POSISI / STATUS / 1..13 di sini..."></textarea>
                                    </div>
                                    <!-- Preview Results -->
                                    <div class="mt-2" id="importPreviewBox" style="display: none;">
                                        <div class="border rounded bg-light p-2">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small fw-bold text-primary" id="importPreviewSummary">Hasil Preview</span>
                                                <button type="button" class="btn-close btn-sm" id="btnClosePreview" aria-label="Close"></button>
                                            </div>
                                            <div class="table-responsive" style="max-height: 220px;">
                                                <table class="table table-sm table-bordered bg-white mb-0 small">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>EXCA / PC</th>
                                                            <th>POSISI</th>
                                                            <th>STATUS</th>
                                                            <th>UNIT COCOK</th>
                                                            <th>DAFTAR UNIT TERBACA</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="importPreviewBody"></tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card border shadow-none h-100">
                                <div class="card-header bg-white py-2 fw-bold small">
                                    <i class="fas fa-copy text-primary me-1"></i> Salin dari Tanggal / Shift Lain
                                </div>
                                <div class="card-body py-2 px-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Tanggal Sumber</label>
                                            <input type="date" class="form-control form-control-sm" id="copySourceDate" value="{{ date('Y-m-d', strtotime('-1 day')) }}">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Shift Sumber</label>
                                            <select class="form-select form-select-sm" id="copySourceShift">
                                                <option value="shift1">Shift 1 (07:00 - 19:00)</option>
                                                <option value="shift2">Shift 2 (19:00 - 07:00)</option>
                                            </select>
                                        </div>
                                        @if($canManageAllMcc ?? false)
                                            <div class="mb-2">
                                                <label class="form-label small fw-semibold mb-1">Area Sumber</label>
                                                <select class="form-select form-select-sm" id="copySourceMccArea">
                                                    <option value="">Sama dengan Area Tujuan</option>
                                                    @foreach($mccAreaOptions ?? [] as $areaKey => $areaLabel)
                                                        <option value="{{ $areaKey }}">{{ $areaLabel }}</option>
                                                    @endforeach
                                                    <option value="UMUM">Data Lama (Umum)</option>
                                                </select>
                                            </div>
                                        @endif
                                        <div class="small text-muted mb-2" id="copySourceInfo">Mengecek data sumber...</div>
                                    </div>
                                    <button type="button" class="btn btn-outline-dark btn-sm fw-semibold w-100" id="btnCopyFleet">
                                        <i class="fas fa-clone me-1"></i> Salin ke Tanggal &amp; Shift Ini
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ===================== MODAL 3: THRESHOLD WARNA ===================== -->
<div class="modal fade" id="thresholdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-palette text-primary me-2"></i>Pengaturan Threshold Warna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-primary">Batas Minimal BAGUS / Biru (km/h)</label>
                    <input type="number" step="0.1" min="0" max="150" class="form-control form-control-sm" id="inputGoodMin" value="{{ $fleetThresholds['good_min'] ?? 22 }}">
                    <div class="form-text">Avg speed &ge; nilai ini ditandai Biru (Bagus).</div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold" style="color:#b45309;">Batas Minimal KURANG / Kuning (km/h)</label>
                    <input type="number" step="0.1" min="0" max="150" class="form-control form-control-sm" id="inputWarnMin" value="{{ $fleetThresholds['warn_min'] ?? 18 }}">
                    <div class="form-text">Nilai antara Kuning dan Biru = Kuning (Kurang). Di bawah nilai ini = Merah (Under).</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnSaveThreshold">Simpan Threshold</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
$(document).ready(function() {
    let FLEET_DEVICES = @json($fleetDevices ?? []);
    const CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
    const CAN_MANAGE_ALL_MCC = @json($canManageAllMcc ?? false);
    const USER_MCC_AREA = @json($currentMccArea ?? null);
    const USER_MCC_LABEL = @json($currentMccLabel ?? null);
    const MCC_AREA_LABELS = @json($mccAreaOptions ?? ['UTARA' => 'MCC Utara', 'SELATAN' => 'MCC Selatan', 'JO SELATAN' => 'MCC JO Selatan']);

    let activeMode = 'fleet';
    document.body.classList.add('fleet-mode-active');
    document.body.classList.remove('unit-mode-active');
    let unitTableInitialized = false;
    let table;
    let debounceTimer;
    let fleetRowsCache = [];
    let fleetMetaCache = {};
    let fleetSettingsCache = [];
    let fleetSortKey = null;     // null | 'avg_3h' | 'avg_5h' | 'avg_shift'
    let fleetSortDir = 'asc';    // 'asc' (pelan/under dulu) | 'desc' (tercepat dulu)
    let fleetPage = 1;
    let fleetPageSize = 50;
    let savedPage = 1;
    let savedPageSize = 50;
    let savedSearchQuery = '';
    let savedAreaFilter = '';
    let selectedDbDeviceMap = new Map();
    let selectedManualCodes = [];

    function getSelectedDashboardMccArea() {
        return CAN_MANAGE_ALL_MCC ? ($('#fleetMccAreaFilter').val() || '') : (USER_MCC_AREA || '');
    }

    function getSelectedModalUploadMccArea() {
        return CAN_MANAGE_ALL_MCC ? ($('#modalUploadMccArea').val() || '') : (USER_MCC_AREA || '');
    }

    function getAreaVisualMeta(areaCode) {
        const key = String(areaCode || 'UMUM').toUpperCase();
        if (key === 'UTARA') {
            return { label: MCC_AREA_LABELS['UTARA'] || 'MCC Utara', bg: '#eff6ff', border: '#2563eb', badgeCls: 'bg-primary text-white' };
        }
        if (key === 'SELATAN') {
            return { label: MCC_AREA_LABELS['SELATAN'] || 'MCC Selatan', bg: '#ecfdf5', border: '#059669', badgeCls: 'bg-success text-white' };
        }
        if (key === 'JO SELATAN') {
            return { label: MCC_AREA_LABELS['JO SELATAN'] || 'MCC JO Selatan', bg: '#fffbeb', border: '#d97706', badgeCls: 'bg-warning text-dark' };
        }
        return { label: 'Data Lama (Umum)', bg: '#f1f5f9', border: '#64748b', badgeCls: 'bg-secondary text-white' };
    }

    function renderMiniUnitPills(hdLabel) {
        const raw = String(hdLabel || '').trim();
        if (!raw) {
            return '<span class="text-muted small">0 unit</span>';
        }
        const parts = raw.split(',').map(s => s.trim()).filter(Boolean);
        return '<div class="hd-unit-list-wrap">'
            + parts.map(p => `<span class="hd-mini-pill">${escapeHtml(p)}</span>`).join('')
            + '</div>';
    }

    function buildPaginationControls($container, currentPage, totalPages, onPageChange) {
        $container.empty();
        if (totalPages <= 1) return;

        const $prev = $('<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2">Prev</button>');
        $prev.prop('disabled', currentPage <= 1).on('click', () => onPageChange(currentPage - 1));
        $container.append($prev);

        const maxVisible = 5;
        let start = Math.max(1, currentPage - Math.floor(maxVisible / 2));
        let end = Math.min(totalPages, start + maxVisible - 1);
        start = Math.max(1, end - maxVisible + 1);

        if (start > 1) {
            $('<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2">1</button>')
                .on('click', () => onPageChange(1)).appendTo($container);
            if (start > 2) $('<span class="text-muted px-1">...</span>').appendTo($container);
        }

        for (let p = start; p <= end; p++) {
            const cls = p === currentPage ? 'btn-primary' : 'btn-outline-secondary';
            $(`<button type="button" class="btn ${cls} btn-sm py-1 px-2">${p}</button>`)
                .on('click', () => onPageChange(p)).appendTo($container);
        }

        if (end < totalPages) {
            if (end < totalPages - 1) $('<span class="text-muted px-1">...</span>').appendTo($container);
            $(`<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2">${totalPages}</button>`)
                .on('click', () => onPageChange(totalPages)).appendTo($container);
        }

        const $next = $('<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2">Next</button>');
        $next.prop('disabled', currentPage >= totalPages).on('click', () => onPageChange(currentPage + 1));
        $container.append($next);
    }

    function escapeHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getSelectedDevices() {
        let selected = [];
        $('.device-checkbox:checked').each(function() {
            selected.push($(this).val());
        });
        return selected;
    }

    function initTable() {
        $('#tableSkeleton').css('display', 'flex');
        
        if(table) { table.destroy(); }
        
        table = $('#performanceTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('frontend.speed-performance.data') }}",
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: function(d) {
                    d.device_ids = getSelectedDevices();
                    d.location = $('#locationFilter').val();
                    d.series = $('#seriesFilter').val();
                    d.date = $('#filterDate').val();
                    d.shift = $('#filterShift').val();
                    d.hour = $('#filterHour').val();
                },
                dataSrc: function(json) {
                    // Update summary cards
                    if(json.summaryAvg !== undefined) {
                        $('#cardAvgSpeed').html(json.summaryAvg + ' <span style="font-size: 16px;">km/h</span>');
                    }
                    if(json.summaryMax !== undefined) {
                        $('#cardMaxSpeed').html(json.summaryMax + ' <span style="font-size: 16px;">km/h</span>');
                    }
                    if(json.totalRecords !== undefined) {
                        $('#cardTotalRecords').text(json.totalRecords.toLocaleString());
                    }
                    if(json.totalDevices !== undefined) {
                        $('#cardDevices').text(json.totalDevices.toLocaleString());
                        $('#unitCountBadge').text(json.totalDevices + ' unit');
                    } else if(json.data) {
                        $('#cardDevices').text(json.data.length.toLocaleString());
                        $('#unitCountBadge').text(json.data.length + ' unit');
                    }
                    $('#tableSkeleton').hide();
                    return json.data;
                },
                error: function() {
                    $('#tableSkeleton').hide();
                }
            },
            columns: [
                {
                    data: 'checkbox',
                    name: 'checkbox',
                    orderable: false, 
                    searchable: false,
                    render: function(data) {
                        return data;
                    }
                },
                {
                    data: null,
                    searchable: false,
                    orderable: false,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'device_name',
                    name: 'device_name',
                    render: function(data, type, row) {
                        return `<div class="fw-bold" style="color:#1e293b; font-size:13px;">${data || '-'}</div>
                                <div style="color:#94a3b8; font-size:11px;">${row.device_id || ''}</div>`;
                    }
                },
                { 
                    data: 'time_label', 
                    name: 'time_label', 
                    orderable: false,
                    render: function(data) {
                        if (!data) return '-';
                        let parts = data.split('\n');
                        if (parts.length >= 3) {
                            return `<div style="color:#1e293b; font-size:13px; font-weight:600;">${parts[0]}</div>
                                    <div style="color:#64748b; font-size:12px;">${parts[1]}</div>
                                    <div style="color:#94a3b8; font-size:11px;">${parts[2]}</div>`;
                        }
                        return data;
                    } 
                },
                {
                    data: 'avg_speed',
                    name: 'avg_speed',
                    render: function(data) {
                        return `<span style="color:#ea580c; font-weight:700; font-size:14px;">${data}</span>`;
                    }
                },
                {
                    data: 'max_speed',
                    name: 'max_speed',
                    render: function(data) {
                        return `<span style="color:#dc2626; font-weight:700; font-size:14px;">${data}</span>`;
                    }
                }
            ],
            order: [[3, 'desc']],
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            language: {
                emptyTable: "No data available in table",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
            }
        });

        table.on('draw', function() {
            $('#selectAllRows').prop('checked', false);
        });
        unitTableInitialized = true;
    }

    function triggerReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
            if (activeMode === 'fleet') {
                loadFleetData();
            } else if (table) {
                $('#tableSkeleton').css('display', 'flex');
                table.ajax.reload(null, false);
            }
        }, 300);
    }

    // ---- Sidebar Logic ----
    $('.tree-parent').on('click', function(e) {
        if ($(e.target).is('input[type="checkbox"]')) return;
        $(this).toggleClass('open');
    });

    $('.group-checkbox').on('change', function() {
        let isChecked = $(this).is(':checked');
        let $parentLi = $(this).closest('.tree-item');
        $parentLi.find('.tree-checkbox').prop('checked', isChecked);
        triggerReload();
        updateSelectedCounter();
    });

    $('.device-checkbox').on('change', function() {
        triggerReload();
        updateSelectedCounter();
    });

    $('#selectAllBtn').click(function() {
        $('.tree-checkbox').prop('checked', true);
        triggerReload();
        updateSelectedCounter();
    });

    $('#clearBtn').click(function() {
        $('.tree-checkbox').prop('checked', false);
        triggerReload();
        updateSelectedCounter();
    });

    // ---- Sidebar Filter Logic (Search, Location & Series) ----
    let sidebarSearchTimer;
    function filterTree() {
        let searchQuery = ($('#deviceSearch').val() || '').toLowerCase().trim();
        let normQuery = searchQuery.replace(/[\s\.-]/g, '');
        let location = $('#locationFilter').val();
        let series = $('#seriesFilter').val();

        $('.tree-child').css({ 'background-color': '', 'padding': '', 'border-radius': '', 'margin': '' });

        // Jika semua filter kosong -> tampilkan SEMUA
        if (!searchQuery && !location && !series) {
            $('.tree-child').attr('style', 'display: flex !important');
            $('.tree-item').attr('style', 'display: list-item !important');
            $('.tree-parent').attr('style', 'display: flex !important');

            $('.tree-view > .tree-item > .tree-children > .tree-item > .tree-children').each(function() {
                let $children = $(this);
                let $parent = $children.prev('.tree-parent');
                $children.css('display', $parent.hasClass('open') ? 'block' : '');
            });

            $('.tree-view > .tree-item > .tree-children > .tree-item').each(function() {
                let $groupItem = $(this);
                let total = $groupItem.find('> .tree-children > .tree-child').length;
                let checkedCount = $groupItem.find('> .tree-children > .tree-child .device-checkbox:checked').length;
                $groupItem.find('> .tree-parent .group-count')
                    .html(`(${total}|<span style="color: #4ade80; font-weight: 700;">${checkedCount}</span>)`);
            });

            updateSelectedCounter();
            return;
        }

        let totalMatches = 0;
        let totalCheckedMatches = 0;

        $('.tree-child').each(function() {
            let $treeChild = $(this);
            let deviceName = ($treeChild.data('device-name') || $treeChild.find('span').text() || '').toString().toLowerCase();
            let normDevName = deviceName.replace(/[\s\.-]/g, '');
            let deviceLocation = ($treeChild.data('location') || '').toString();
            let deviceSeries = ($treeChild.data('series') || '').toString();
            let shouldShow = true;

            if (searchQuery && !deviceName.includes(searchQuery) && !normDevName.includes(normQuery)) {
                shouldShow = false;
            }

            if (location && shouldShow) {
                let normLoc = location.trim().toUpperCase().replace(/[\s\.-]/g, '');
                let normDevLoc = deviceLocation.trim().toUpperCase().replace(/[\s\.-]/g, '');
                if (normDevLoc !== normLoc && !normDevLoc.includes(normLoc)) {
                    shouldShow = false;
                }
            }

            if (series && shouldShow) {
                let normalizedSelected = series.trim().toUpperCase().replace(/[\s\.-]/g, '');
                let normalizedDevice = deviceSeries.trim().toUpperCase().replace(/[\s\.-]/g, '');

                if (normalizedSelected === 'VOLVO' || normalizedSelected === 'DTVOLVO') {
                    if (!normalizedDevice.includes('VOLVO')) {
                        shouldShow = false;
                    }
                } else if (normalizedDevice !== normalizedSelected && !normalizedDevice.includes(normalizedSelected)) {
                    shouldShow = false;
                }
            }

            if (shouldShow) {
                $treeChild.attr('style', 'display: flex !important');
                if (searchQuery !== '') {
                    $treeChild.css({
                        'background-color': 'rgba(59, 130, 246, 0.22)',
                        'padding': '6px 8px',
                        'border-radius': '6px',
                        'margin': '2px 0'
                    });
                }
                totalMatches++;
                if ($treeChild.find('.device-checkbox').is(':checked')) {
                    totalCheckedMatches++;
                }
            } else {
                $treeChild.attr('style', 'display: none !important');
            }
        });

        $('.tree-view > .tree-item > .tree-children > .tree-item').each(function() {
            let $groupItem = $(this);
            let $groupParent = $groupItem.find('> .tree-parent');
            let $children = $groupItem.find('> .tree-children');
            let visibleCount = 0;
            let visibleCheckedCount = 0;

            $children.find('> .tree-child').each(function() {
                let style = $(this).attr('style') || '';
                if (style.includes('display: flex')) {
                    visibleCount++;
                    if ($(this).find('.device-checkbox').is(':checked')) {
                        visibleCheckedCount++;
                    }
                }
            });

            if (visibleCount > 0) {
                $groupItem.attr('style', 'display: list-item !important');
                $groupParent.attr('style', 'display: flex !important');

                if (searchQuery !== '') {
                    $groupParent.addClass('open');
                    $children.attr('style', 'display: block !important');
                } else if ($groupParent.hasClass('open')) {
                    $children.attr('style', 'display: block !important');
                } else {
                    $children.css('display', '');
                }

                $groupParent.find('.group-count')
                    .html(`(${visibleCount}|<span style="color: #4ade80; font-weight: 700;">${visibleCheckedCount}</span>)`);
            } else {
                $groupItem.attr('style', 'display: none !important');
                $groupParent.removeClass('open');
                $children.attr('style', 'display: none !important');
            }
        });

        let $allGpeParent = $('.tree-view > .tree-item');
        if (searchQuery !== '' && totalMatches > 0) {
            $allGpeParent.find('> .tree-parent').addClass('open');
            $allGpeParent.find('> .tree-children').attr('style', 'display: block !important');
        }

        $('#totalDeviceCount').html(`(${totalMatches}|<span style="color: #4ade80; font-weight: 700;">${totalCheckedMatches}</span>)`);
    }

    $('#deviceSearch').on('input search', function() {
        clearTimeout(sidebarSearchTimer);
        sidebarSearchTimer = setTimeout(filterTree, 120);
    });

    $('#locationFilter, #seriesFilter').on('change', function() {
        // Close all sub-groups (collapse them) when filter changes
        $('.tree-view > .tree-item > .tree-children > .tree-item > .tree-parent').removeClass('open');
        $('.tree-view > .tree-item > .tree-children > .tree-item > .tree-children').slideUp(200);
        
        filterTree();
        triggerReload(); // trigger table reload for server-side
    });

    function updateSelectedCounter() {
        // Simple visual update for total devices count
        let total = $('.device-checkbox').length;
        let active = $('.device-checkbox:checked').length;
        $('#totalDeviceCount').html(`(${total}|<span style="color: #16a34a; font-weight: 700;">${active}</span>)`);
    }

    // ---- Date / Shift / Hour Filter ----
    const shiftHours = {
        'full': [0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23],
        'shift1': [7,8,9,10,11,12,13,14,15,16,17,18],
        'shift2': [19,20,21,22,23,0,1,2,3,4,5,6],
        'op_malam': [19,20,21,22,23],
        'op_dini_hari': [0,1,2,3,4,5,6],
        'op_pagi': [7,8,9,10,11],
        'op_siang': [12,13,14,15,16,17,18]
    };

    function updateHourDropdown() {
        let shift = $('#filterShift').val();
        let currentHour = $('#filterHour').val(); // Preserve selected hour if valid
        let hours = shiftHours[shift] || shiftHours['full'];
        let $hourSelect = $('#filterHour');
        
        $hourSelect.empty();
        $hourSelect.append('<option value="">Semua Jam</option>');
        
        hours.forEach(h => {
            let nextH = (h + 1) % 24;
            let formattedStart = h.toString().padStart(2, '0') + ':00';
            let formattedEnd = nextH.toString().padStart(2, '0') + ':00';
            let formatted = formattedStart + ' - ' + formattedEnd;
            let isSelected = (currentHour !== '' && parseInt(currentHour) === h) ? 'selected' : '';
            $hourSelect.append(`<option value="${h}" ${isSelected}>${formatted}</option>`);
        });
        
        // If the previously selected hour is no longer in the list, reset it
        if (currentHour !== '' && !hours.includes(parseInt(currentHour))) {
            $hourSelect.val('');
        }
    }

    $('#filterShift').on('change', function() {
        updateHourDropdown();
        triggerReload();
    });

    $('#filterDate, #filterHour').on('change', function() {
        triggerReload();
    });

    updateHourDropdown();

    // ---- Table Checkbox Logic ----
    $('#selectAllRows').on('change', function() {
        $('.row-checkbox').prop('checked', $(this).prop('checked'));
    });

    $('#performanceTable tbody').on('change', '.row-checkbox', function() {
        if (!$(this).prop('checked')) {
            $('#selectAllRows').prop('checked', false);
        } else if ($('.row-checkbox:checked').length === $('.row-checkbox').length) {
            $('#selectAllRows').prop('checked', true);
        }
    });

    // ---- Export Per Unit ----
    function doExport(exportType) {
        $('#loadingOverlayText').text('Generating File...');
        $('#exportLoading').css('display', 'flex');
        
        let formData = {
            _token: CSRF_TOKEN,
            export_type: exportType,
            location: $('#locationFilter').val(),
            series: $('#seriesFilter').val(),
            date: $('#filterDate').val(),
            shift: $('#filterShift').val(),
            hour: $('#filterHour').val()
        };

        if (exportType === 'selected') {
            let selectedRows = [];
            $('.row-checkbox:checked').each(function() {
                selectedRows.push($(this).val());
            });
            
            if (selectedRows.length === 0) {
                alert('Please select at least one row from the table to export.');
                $('#exportLoading').hide();
                return;
            }
            formData.row_ids = selectedRows.join(',');
        } else {
            let selectedDevices = getSelectedDevices();
            if (selectedDevices.length === 0) {
                alert('Please select at least one device from the sidebar.');
                $('#exportLoading').hide();
                return;
            }
            formData.device_ids = selectedDevices.join(',');
        }

        let form = $('<form>', {
            action: "{{ route('frontend.speed-performance.export') }}",
            method: 'POST'
        });

        $.each(formData, function(key, value) {
            $('<input>').attr({ type: 'hidden', name: key, value: value }).appendTo(form);
        });

        form.appendTo('body').submit();
        
        setTimeout(() => {
            $('#exportLoading').hide();
            form.remove();
        }, 2000);
    }

    $('.btn-export-selected').click(function() { doExport('selected'); });
    $('.btn-export-all').click(function() { doExport('all'); });

    // =========================================================================
    // FLEET SPEED PERFORMANCE MODE & TIERED DATABASE UNIT PICKER
    // =========================================================================
    function switchMode(mode) {
        activeMode = mode;
        if (mode === 'fleet') {
            $('body').addClass('fleet-mode-active').removeClass('unit-mode-active');
            $('#tabFleetBtn').addClass('active');
            $('#tabUnitBtn').removeClass('active');
            $('#fleetSection').show();
            $('#unitSection').hide();
            $('.fleet-only-control').show();
            $('.unit-only-control').hide();
            loadFleetData();
        } else {
            $('body').addClass('unit-mode-active').removeClass('fleet-mode-active');
            $('#tabUnitBtn').addClass('active');
            $('#tabFleetBtn').removeClass('active');
            $('#fleetSection').hide();
            $('#unitSection').show();
            $('.fleet-only-control').hide();
            $('.unit-only-control').show();
            if (!unitTableInitialized) {
                initTable();
            } else if (table) {
                $('#tableSkeleton').css('display', 'flex');
                table.ajax.reload(null, false);
            }
        }
    }

    $('#tabFleetBtn').on('click', function() { switchMode('fleet'); });
    $('#tabUnitBtn').on('click', function() { switchMode('unit'); });

    function getShiftLabel(shiftVal) {
        return $('#filterShift option[value="' + shiftVal + '"]').text() || shiftVal;
    }

    function renderSpeedCell(avg, statusObj, progressText) {
        const badgeClass = statusObj && statusObj.badge ? statusObj.badge : 'badge-fleet-nodata';
        const label = statusObj && statusObj.label ? statusObj.label : 'No Data';
        const speedText = (avg !== null && avg !== undefined) ? Number(avg).toFixed(1) : '-';
        const prog = progressText ? `<span class="text-muted ms-1" style="font-size:10px;">(${escapeHtml(progressText)})</span>` : '';
        return `<span class="fw-bold text-dark me-1">${escapeHtml(speedText)}</span><span class="${escapeHtml(badgeClass)}">${escapeHtml(label)}</span>${prog}`;
    }

    function renderFleetStatusBadge(st) {
        const up = String(st || 'RFU').toUpperCase();
        if (up === 'BD') return '<span class="status-chip-bd">BD</span>';
        if (up === 'STANDBY') return '<span class="status-chip-standby">STANDBY</span>';
        return '<span class="status-chip-rfu">RFU</span>';
    }

    function getCompactSidebarDeviceIds() {
        const total = $('.device-checkbox').length;
        const selected = getSelectedDevices();
        if (total > 0 && selected.length >= total) {
            return '';
        }
        if (selected.length === 0) {
            return '__NONE__';
        }
        return selected.join(',');
    }

    async function loadFleetData() {
        $('#fleetSkeleton').css('display', 'flex');
        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.speed-performance.fleet-data') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                data: {
                    date: $('#filterDate').val(),
                    shift: $('#filterShift').val(),
                    posisi: $('#fleetPosisiFilter').val(),
                    color: $('#fleetColorFilter').val(),
                    min_speed: $('#fleetMinSpeedFilter').val(),
                    mcc_area: getSelectedDashboardMccArea(),
                    search: $('#fleetSearchInput').val()
                }
            });

            fleetRowsCache = (resp.data || []).map((r, i) => ({ ...r, __origIdx: i }));
            fleetMetaCache = resp.meta || {};
            const summary = resp.summary || {};
            const thresholds = resp.thresholds || { good_min: 22, warn_min: 18 };
            const positions = resp.positions || [];

            // Header Update Time & Active Hour Info
            $('#headerUpdatedAt').text(fleetMetaCache.updated_at_wita || '-');
            $('#headerCurrentHour').text(fleetMetaCache.current_hour_label || '-');
            const progMap = {
                running: { text: 'Shift Berjalan', cls: 'badge bg-success' },
                completed: { text: 'Shift Selesai', cls: 'badge bg-secondary' },
                upcoming: { text: 'Belum Mulai', cls: 'badge bg-warning text-dark' }
            };
            const progInfo = progMap[fleetMetaCache.shift_progress] || { text: '-', cls: 'badge bg-light text-dark border' };
            $('#headerWindowStatusBadge').attr('class', progInfo.cls).text(progInfo.text);

            // Update Legend & Threshold Modal values
            const gMin = Number(thresholds.good_min || 22);
            const wMin = Number(thresholds.warn_min || 18);
            const wMax = Math.max(gMin - 0.1, wMin);
            $('#legendGoodMin').text(gMin.toFixed(1));
            $('#legendWarnRange').text(wMin.toFixed(1) + '–' + wMax.toFixed(1));
            $('#legendUnderMax').text(wMin.toFixed(1));
            const activeMinSpd = Number(fleetMetaCache.min_speed ?? $('#fleetMinSpeedFilter').val() ?? 5);
            const fallbackNote = fleetMetaCache.bucket_fallback ? ' (perlu rollup bucket)' : '';
            $('#legendMinSpeed').text((activeMinSpd > 0 ? `≥ ${activeMinSpd.toFixed(1)}` : 'Semua (> 0)') + fallbackNote);
            $('#inputGoodMin').val(gMin);
            $('#inputWarnMin').val(wMin);

            // Populate Position dropdown preserving selection
            const curPos = $('#fleetPosisiFilter').val();
            const $posSel = $('#fleetPosisiFilter');
            $posSel.empty().append('<option value="">Semua Posisi</option>');
            positions.forEach(p => {
                $posSel.append(`<option value="${escapeHtml(p)}">${escapeHtml(p)}</option>`);
            });
            if (curPos && positions.includes(curPos)) {
                $posSel.val(curPos);
            }

            // Update KPI Cards & Unit Count aligned with active Date / Shift / Time filter
            const activeShiftText = fleetMetaCache.shift_label || getShiftLabel($('#filterShift').val()) || '-';
            $('#kpiTotalPc').text(summary.total_pc ?? 0);
            $('#kpiRfuBd').text(`${summary.rfu_count ?? 0} RFU | ${summary.bd_count ?? 0} BD`);
            $('#kpiBlueCount').text(summary.blue_shift ?? 0);
            $('#kpiYellowCount').text(summary.yellow_shift ?? 0);
            $('#kpiRedCount').text(summary.red_shift ?? 0);
            $('#kpiBlueHint').text(activeShiftText);
            $('#kpiTotalUnits').text(summary.total_units ?? 0);
            $('#kpiUnitActiveHint').text(`${summary.active_units ?? 0} aktif | ${activeShiftText}`);

            $('#col3hSub').text(fleetMetaCache.w3_label || '-');
            $('#col5hSub').text(fleetMetaCache.w5_label || '-');
            const inheritedNote = fleetMetaCache.setting_inherited && fleetMetaCache.setting_source
                ? ` | Sumber Fleet: ${fleetMetaCache.setting_source}`
                : '';
            $('#fleetWindowLabel').text(`${String(fleetMetaCache.shift_label || '-').toUpperCase()} | 3J: ${fleetMetaCache.w3_label || '-'} | 5J: ${fleetMetaCache.w5_label || '-'}${inheritedNote}`);

            // Toggle empty banner
            if (!fleetMetaCache.has_settings) {
                $('#fleetEmptyState').attr('style', 'border-radius: 10px; display: flex !important;');
            } else {
                $('#fleetEmptyState').attr('style', 'border-radius: 10px; display: none !important;');
            }

            renderFleetTable();
        } catch (err) {
            console.error('Error loading fleet data:', err);
            const statusTxt = err.status ? ` (HTTP ${err.status})` : '';
            const detailTxt = err.responseJSON?.message || err.statusText || '';
            $('#fleetTableBody').html(`<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data fleet${escapeHtml(statusTxt)}${detailTxt ? ': ' + escapeHtml(detailTxt) : ''}. Coba muat ulang halaman.</td></tr>`);
            $('#fleetPageInfo').text('Menampilkan 0–0 dari 0 data');
            $('#fleetPageControls').empty();
        } finally {
            $('#fleetSkeleton').hide();
        }
    }

    function updateFleetSortHeaders() {
        $('#fleetPerformanceTable thead th.th-sortable').each(function() {
            const key = $(this).data('sort-key');
            const $icon = $(this).find('.sort-icon');
            if (fleetSortKey === key) {
                $(this).addClass('sort-active');
                $icon.html(fleetSortDir === 'asc' ? '&#8593;' : '&#8595;');
            } else {
                $(this).removeClass('sort-active');
                $icon.html('&#8597;');
            }
        });
    }

    function renderFleetTable() {
        updateFleetSortHeaders();
        const $tbody = $('#fleetTableBody');
        $tbody.empty();

        const rows = fleetRowsCache.slice();
        const distinctAreas = new Set(rows.map(r => r.mcc_area || 'UMUM'));
        const multiArea = distinctAreas.size > 1;
        if (fleetSortKey) {
            rows.sort((a, b) => {
                if (multiArea) {
                    const oa = Number(a.mcc_area_order ?? 99);
                    const ob = Number(b.mcc_area_order ?? 99);
                    if (oa !== ob) return oa - ob;
                }
                const va = a[fleetSortKey];
                const vb = b[fleetSortKey];
                const aMissing = va === null || va === undefined || Number.isNaN(Number(va));
                const bMissing = vb === null || vb === undefined || Number.isNaN(Number(vb));
                if (aMissing && bMissing) return (a.__origIdx || 0) - (b.__origIdx || 0);
                if (aMissing) return 1;
                if (bMissing) return -1;
                return fleetSortDir === 'asc' ? Number(va) - Number(vb) : Number(vb) - Number(va);
            });
        }

        const total = rows.length;
        if (total === 0) {
            $tbody.append('<tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data fleet yang cocok dengan filter saat ini.</td></tr>');
            $('#fleetPageInfo').text('Menampilkan 0–0 dari 0 data');
            $('#fleetPageControls').empty();
            return;
        }

        const areaStatsMap = {};
        rows.forEach(r => {
            const areaKey = r.mcc_area || 'UMUM';
            if (!areaStatsMap[areaKey]) {
                areaStatsMap[areaKey] = { pcCount: 0, unitCount: 0, goodCount: 0, warnCount: 0, underCount: 0 };
            }
            const st = areaStatsMap[areaKey];
            st.pcCount += 1;
            st.unitCount += Number(r.total_hd || 0);
            const sKey = r.status_shift && r.status_shift.key ? r.status_shift.key : '';
            if (sKey === 'good') st.goodCount += 1;
            else if (sKey === 'warn') st.warnCount += 1;
            else if (sKey === 'under') st.underCount += 1;
        });

        const totalPages = Math.max(1, Math.ceil(total / fleetPageSize));
        if (fleetPage > totalPages) fleetPage = totalPages;
        if (fleetPage < 1) fleetPage = 1;

        const startIdx = (fleetPage - 1) * fleetPageSize;
        const pageRows = rows.slice(startIdx, startIdx + fleetPageSize);
        let lastRenderedArea = null;
        const shiftHeaderLabel = String(fleetMetaCache.shift_label || getShiftLabel($('#filterShift').val()) || '-').toUpperCase();

        pageRows.forEach((row, idx) => {
            const rowArea = row.mcc_area || 'UMUM';
            if (rowArea !== lastRenderedArea) {
                lastRenderedArea = rowArea;
                const aMeta = getAreaVisualMeta(rowArea);
                const aStats = areaStatsMap[rowArea] || { pcCount: 0, unitCount: 0, goodCount: 0, warnCount: 0, underCount: 0 };
                $tbody.append(`
                    <tr class="fleet-area-kop-row">
                        <td colspan="10" style="background: ${aMeta.bg}; border-left: 4px solid ${aMeta.border};">
                            <div class="fleet-area-kop-inner">
                                <div class="fleet-area-kop-title">
                                    <span class="badge ${aMeta.badgeCls}">${escapeHtml(aMeta.label)}</span>
                                    <span class="text-dark">${escapeHtml(shiftHeaderLabel)}</span>
                                </div>
                                <div class="fleet-area-kop-stats">
                                    ${aStats.pcCount} PC &bull; ${aStats.unitCount} Unit
                                    <span class="mx-1 text-muted">|</span>
                                    <span class="text-primary">Bagus: ${aStats.goodCount}</span> &bull;
                                    <span style="color:#b45309;">Kurang: ${aStats.warnCount}</span> &bull;
                                    <span class="text-danger">Under: ${aStats.underCount}</span>
                                </div>
                            </div>
                        </td>
                    </tr>
                `);
            }

            const unmatchedCount = Math.max((row.total_hd || 0) - (row.matched_hd || 0), 0);
            const unmatchedBadge = unmatchedCount > 0
                ? `<span class="badge bg-warning text-dark ms-1" style="font-size:10px;">${unmatchedCount} unmatched</span>`
                : '';
            const maxSpeedTxt = (row.max_speed !== null && row.max_speed !== undefined) ? `${Number(row.max_speed).toFixed(1)} km/h` : '-';

            $tbody.append(`
                <tr>
                    <td class="text-muted fw-semibold">${startIdx + idx + 1}</td>
                    <td>
                        <div class="fw-bold text-dark" style="font-size: 13px;">${escapeHtml(row.pc_code)}</div>
                        ${renderMiniUnitPills(row.hd_list_label)}
                    </td>
                    <td><span class="fw-semibold text-dark">${escapeHtml(row.posisi || '-')}</span></td>
                    <td>${renderFleetStatusBadge(row.status)}</td>
                    <td style="white-space: nowrap;">
                        <span class="fw-bold text-dark">${row.active_hd ?? 0}</span> / ${row.total_hd ?? 0} unit
                        ${unmatchedBadge}
                    </td>
                    <td style="white-space: nowrap;">${renderSpeedCell(row.avg_3h, row.status_3h, '')}</td>
                    <td style="white-space: nowrap;">${renderSpeedCell(row.avg_5h, row.status_5h, '')}</td>
                    <td style="white-space: nowrap;">${renderSpeedCell(row.avg_shift, row.status_shift, '')}</td>
                    <td style="white-space: nowrap;"><span class="fw-bold text-danger">${escapeHtml(maxSpeedTxt)}</span></td>
                    <td class="text-end" style="white-space: nowrap;">
                        <div class="btn-action-group">
                            <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 btn-open-detail" data-pc-idx="${row.__origIdx}">
                                <i class="fas fa-list-ul me-1"></i> Detail Unit
                            </button>
                        </div>
                    </td>
                </tr>
            `);
        });

        const endNum = Math.min(startIdx + pageRows.length, total);
        $('#fleetPageInfo').text(`Menampilkan ${startIdx + 1}–${endNum} dari ${total} data`);
        buildPaginationControls($('#fleetPageControls'), fleetPage, totalPages, (nextPage) => {
            fleetPage = nextPage;
            renderFleetTable();
        });
    }

    // Sorting pada kolom kecepatan (Default -> Asc pelan dulu -> Desc cepat dulu -> Default)
    $('#fleetPerformanceTable thead').on('click', 'th.th-sortable', function() {
        const key = $(this).data('sort-key');
        if (fleetSortKey !== key) {
            fleetSortKey = key;
            fleetSortDir = 'asc';
        } else if (fleetSortDir === 'asc') {
            fleetSortDir = 'desc';
        } else {
            fleetSortKey = null;
        }
        fleetPage = 1;
        renderFleetTable();
    });

    $('#fleetPageSize').on('change', function() {
        fleetPageSize = parseInt($(this).val(), 10) || 50;
        fleetPage = 1;
        renderFleetTable();
    });

    // Fleet filter triggers (reset ke halaman 1 setiap filter berubah)
    $('#fleetSearchInput').on('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            fleetPage = 1;
            loadFleetData();
        }, 300);
    });
    $('#fleetMccAreaFilter, #fleetPosisiFilter, #fleetColorFilter, #fleetMinSpeedFilter').on('change', function() {
        fleetPage = 1;
        loadFleetData();
    });
    $('#btnResetFleetFilters').on('click', function() {
        $('#fleetSearchInput').val('');
        if (CAN_MANAGE_ALL_MCC) {
            $('#fleetMccAreaFilter').val('');
        }
        $('#fleetPosisiFilter').val('');
        $('#fleetColorFilter').val('');
        fleetSortKey = null;
        fleetSortDir = 'asc';
        fleetPage = 1;
        loadFleetData();
    });
    $('#btnRefreshFleet').on('click', function() {
        loadFleetData();
    });

    // ---- Modal 1: Detail Unit Per PC ----
    $('#fleetTableBody').on('click', '.btn-open-detail', function() {
        const idx = parseInt($(this).data('pc-idx'), 10);
        const row = fleetRowsCache[idx];
        if (!row) return;

        const areaBadgeLbl = row.mcc_area_label || getAreaVisualMeta(row.mcc_area).label;
        $('#detailModalTitle').text(`Detail Unit — ${row.pc_code}`);
        $('#detailModalSubtitle').text(`Area: ${areaBadgeLbl} | Posisi: ${row.posisi || '-'} | Status: ${row.status} | Shift: ${fleetMetaCache.shift_label || '-'}`);
        $('#detailAvg3h').text(row.avg_3h !== null && row.avg_3h !== undefined ? `${Number(row.avg_3h).toFixed(1)} km/h` : '-');
        $('#detailAvg5h').text(row.avg_5h !== null && row.avg_5h !== undefined ? `${Number(row.avg_5h).toFixed(1)} km/h` : '-');
        $('#detailAvgShift').text(row.avg_shift !== null && row.avg_shift !== undefined ? `${Number(row.avg_shift).toFixed(1)} km/h` : '-');
        $('#detailMaxShift').text(row.max_speed !== null && row.max_speed !== undefined ? `${Number(row.max_speed).toFixed(1)} km/h` : '-');

        const $body = $('#detailModalBody');
        $body.empty();
        const details = row.hd_details || [];
        if (details.length === 0) {
            $body.append('<tr><td colspan="9" class="text-center text-muted py-3">Tidak ada unit pada fleet ini.</td></tr>');
        } else {
            details.forEach((hd, i) => {
                const badgeCls = hd.status_5h && hd.status_5h.badge ? hd.status_5h.badge : 'badge-fleet-nodata';
                const badgeLbl = hd.status_5h && hd.status_5h.label ? hd.status_5h.label : 'No Data';
                const dbNameHtml = hd.matched
                    ? `<span class="fw-semibold text-dark">${escapeHtml(hd.device_name)}</span> <span class="text-muted">(#${escapeHtml(hd.device_id)})</span>`
                    : `<span class="badge bg-warning text-dark">Tidak ditemukan di DB</span>`;

                $body.append(`
                    <tr>
                        <td>${i + 1}</td>
                        <td class="fw-bold">${escapeHtml(hd.hd_code)}</td>
                        <td>${dbNameHtml}</td>
                        <td>${escapeHtml(hd.unit_location || '-')}</td>
                        <td class="text-end fw-semibold">${hd.avg_3h !== null ? Number(hd.avg_3h).toFixed(1) : '-'}</td>
                        <td class="text-end fw-semibold">${hd.avg_5h !== null ? Number(hd.avg_5h).toFixed(1) : '-'}</td>
                        <td class="text-end fw-bold text-primary">${hd.avg_shift !== null ? Number(hd.avg_shift).toFixed(1) : '-'}</td>
                        <td class="text-end fw-bold text-danger">${hd.max_speed !== null ? Number(hd.max_speed).toFixed(1) : '-'}</td>
                        <td class="text-center"><span class="${escapeHtml(badgeCls)}">${escapeHtml(badgeLbl)}</span></td>
                    </tr>
                `);
            });
        }

        new bootstrap.Modal(document.getElementById('fleetDetailModal')).show();
    });

    // ---- Modal 3: Threshold Warna ----
    $('#btnOpenThresholdModal').on('click', function() {
        new bootstrap.Modal(document.getElementById('thresholdModal')).show();
    });

    $('#btnSaveThreshold').on('click', async function() {
        const $btn = $(this);
        $btn.prop('disabled', true);
        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.speed-performance.fleet-thresholds.save') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                data: {
                    good_min: $('#inputGoodMin').val(),
                    warn_min: $('#inputWarnMin').val()
                }
            });
            bootstrap.Modal.getInstance(document.getElementById('thresholdModal'))?.hide();
            loadFleetData();
            alert(resp.message || 'Threshold berhasil diperbarui.');
        } catch (err) {
            alert(err.responseJSON?.message || 'Gagal menyimpan threshold.');
        } finally {
            $btn.prop('disabled', false);
        }
    });

    // ---- Export Per PC ----
    $('#btnExportFleet').on('click', function() {
        $('#loadingOverlayText').text('Generating Fleet Report...');
        $('#exportLoading').css('display', 'flex');

        const form = $('<form>', {
            action: "{{ route('frontend.speed-performance.fleet-export') }}",
            method: 'POST'
        });
        const payload = {
            _token: CSRF_TOKEN,
            date: $('#filterDate').val(),
            shift: $('#filterShift').val(),
            posisi: $('#fleetPosisiFilter').val(),
            color: $('#fleetColorFilter').val(),
            min_speed: $('#fleetMinSpeedFilter').val(),
            mcc_area: getSelectedDashboardMccArea(),
            search: $('#fleetSearchInput').val()
        };
        $.each(payload, function(k, v) {
            $('<input>').attr({ type: 'hidden', name: k, value: v }).appendTo(form);
        });
        form.appendTo('body').submit();
        setTimeout(() => {
            $('#exportLoading').hide();
            form.remove();
        }, 1800);
    });

    // =========================================================================
    // MODAL 2: KELOLA SETTINGAN FLEET + TIERED DATABASE UNIT PICKER + EXCEL IMPORT
    // =========================================================================
    function getFilteredPickerDevices() {
        const grp = $('#pickerGroupFilter').val();
        const loc = ($('#pickerLocationFilter').val() || '').trim().toUpperCase();
        const ser = ($('#pickerSeriesFilter').val() || '').trim().toUpperCase();
        const serNorm = ser.replace(/[\s.\-]/g, '');
        const q = ($('#pickerSearchInput').val() || '').trim().toLowerCase();

        return FLEET_DEVICES.filter(dev => {
            if (grp === 'HAULER') {
                if (dev.group_label !== 'HD - GPE' && dev.group_label !== 'DT - GPE') return false;
            } else if (grp) {
                if (dev.group_label !== grp) return false;
            }
            if (loc) {
                const devLoc = String(dev.location || '').trim().toUpperCase();
                const devLocNorm = devLoc.replace(/[\s.\-]/g, '');
                const locNorm = loc.replace(/[\s.\-]/g, '');
                if (!devLoc.includes(loc) && !devLocNorm.includes(locNorm)) return false;
            }
            if (ser) {
                const devSer = String(dev.series || '').toUpperCase();
                const devSerNorm = devSer.replace(/[\s.\-]/g, '');
                if (ser === 'VOLVO' || ser === 'DT VOLVO') {
                    if (!devSer.includes('VOLVO') && !devSer.includes('FMX')) return false;
                } else if (!devSer.includes(ser) && !devSerNorm.includes(serNorm)) {
                    return false;
                }
            }
            if (q) {
                const hay = `${dev.device_name || ''} ${dev.unit_code || ''} ${dev.series || ''} ${dev.device_id || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function syncPickerCatalogFromServer(catalog) {
        if (!catalog || !Array.isArray(catalog.devices)) return;
        FLEET_DEVICES = catalog.devices;

        const updateSelectOptions = ($sel, fixedTopHtml, list) => {
            if (!Array.isArray(list)) return;
            const prev = $sel.val();
            $sel.html(fixedTopHtml);
            list.forEach(val => {
                $sel.append(`<option value="${escapeHtml(val)}">${escapeHtml(val)}</option>`);
            });
            if (prev !== null && prev !== undefined && $sel.find(`option[value="${CSS.escape(String(prev))}"]`).length > 0) {
                $sel.val(prev);
            }
        };

        updateSelectOptions(
            $('#pickerGroupFilter'),
            '<option value="HAULER">Semua Hauler (HD &amp; DT)</option><option value="">ALL GPE (Semua Grup)</option>',
            catalog.groups
        );
        updateSelectOptions(
            $('#pickerLocationFilter'),
            '<option value="">Semua Location DB</option>',
            catalog.locations
        );
        updateSelectOptions(
            $('#pickerSeriesFilter'),
            '<option value="">Semua Series</option>',
            catalog.series
        );

        // Segarkan metadata item yang sudah dipilih (jika series/lokasi baru diubah di Device Management)
        selectedDbDeviceMap.forEach((oldDev, devId) => {
            const latest = FLEET_DEVICES.find(d => String(d.device_id) === String(devId));
            if (latest) {
                selectedDbDeviceMap.set(String(devId), latest);
            }
        });
        renderUnitPickerGrid();
    }

    function renderUnitPickerGrid() {
        const items = getFilteredPickerDevices();
        $('#pickerMatchCount').text(`${items.length} unit tampil`);
        const $grid = $('#dbUnitPickerGrid');
        $grid.empty();

        if (items.length === 0) {
            $grid.append('<div class="text-muted small p-2">Tidak ada unit yang cocok di filter database ini.</div>');
            return;
        }

        const displayItems = items.slice(0, 250);
        displayItems.forEach(dev => {
            const devId = String(dev.device_id);
            const isSel = selectedDbDeviceMap.has(devId);
            const shortCode = dev.unit_code || dev.device_name;
            $grid.append(`
                <div class="unit-picker-item ${isSel ? 'selected' : ''}" data-device-id="${escapeHtml(devId)}">
                    <div class="text-truncate">
                        <div class="fw-bold text-truncate">${escapeHtml(dev.device_name || shortCode)}</div>
                        <div class="text-muted text-truncate" style="font-size:10px;">${escapeHtml(dev.location || '-')} &bull; ${escapeHtml(dev.series || dev.group_label || '-')}</div>
                    </div>
                    <i class="fas ${isSel ? 'fa-check-circle text-primary' : 'fa-plus-circle text-secondary'}"></i>
                </div>
            `);
        });
    }

    function syncSelectedUnitsUI(skipTextSync = false) {
        const chips = [];
        const codes = [];

        selectedDbDeviceMap.forEach((dev, devId) => {
            const code = dev.device_name || dev.unit_code || devId;
            codes.push(code);
            chips.push(`
                <span class="selected-chip">
                    <span>${escapeHtml(code)}</span>
                    <button type="button" class="btn-remove-db-unit" data-device-id="${escapeHtml(devId)}" title="Hapus">&times;</button>
                </span>
            `);
        });

        selectedManualCodes.forEach((rawCode, idx) => {
            codes.push(rawCode);
            chips.push(`
                <span class="selected-chip" style="background:#475569;">
                    <span>${escapeHtml(rawCode)}</span>
                    <button type="button" class="btn-remove-manual-unit" data-manual-idx="${idx}" title="Hapus">&times;</button>
                </span>
            `);
        });

        $('#selectedUnitCount').text(codes.length);
        const $wrap = $('#selectedUnitChips');
        if (chips.length === 0) {
            $wrap.html('<span class="text-muted small">Belum ada unit dipilih. Klik unit di kotak atas.</span>');
        } else {
            $wrap.html(chips.join(''));
        }

        if (!skipTextSync) {
            $('#fleetInputHdCodes').val(codes.join(', '));
        }

        renderUnitPickerGrid();
    }

    function resetSingleFleetForm() {
        $('#fleetEditId').val('');
        $('#fleetEditMccArea').val('');
        if (CAN_MANAGE_ALL_MCC) {
            $('#fleetFormMccArea').val(getSelectedModalUploadMccArea() || '');
        }
        $('#fleetInputPcCode').val('');
        $('#fleetInputPosisi').val('');
        $('#fleetInputStatus').val('RFU');
        $('#singleFormTitle').html('<i class="fas fa-plus-circle text-primary me-1"></i> Tambah / Edit 1 PC');
        selectedDbDeviceMap.clear();
        selectedManualCodes = [];
        syncSelectedUnitsUI();
    }

    $('#pickerGroupFilter, #pickerLocationFilter, #pickerSeriesFilter').on('change', renderUnitPickerGrid);
    $('#pickerSearchInput').on('input', renderUnitPickerGrid);

    $('#dbUnitPickerGrid').on('click', '.unit-picker-item', function() {
        const devId = String($(this).data('device-id'));
        if (selectedDbDeviceMap.has(devId)) {
            selectedDbDeviceMap.delete(devId);
        } else {
            const found = FLEET_DEVICES.find(d => String(d.device_id) === devId);
            if (found) selectedDbDeviceMap.set(devId, found);
        }
        syncSelectedUnitsUI();
    });

    $('#selectedUnitChips').on('click', '.btn-remove-db-unit', function() {
        selectedDbDeviceMap.delete(String($(this).data('device-id')));
        syncSelectedUnitsUI();
    });

    $('#selectedUnitChips').on('click', '.btn-remove-manual-unit', function() {
        const idx = parseInt($(this).data('manual-idx'), 10);
        selectedManualCodes.splice(idx, 1);
        syncSelectedUnitsUI();
    });

    $('#btnPickerSelectFiltered').on('click', function() {
        getFilteredPickerDevices().slice(0, 60).forEach(dev => {
            selectedDbDeviceMap.set(String(dev.device_id), dev);
        });
        syncSelectedUnitsUI();
    });

    $('#btnPickerClearAll').on('click', function() {
        selectedDbDeviceMap.clear();
        selectedManualCodes = [];
        syncSelectedUnitsUI();
    });

    // Bidirectional sync if user manually types/pastes unit list in quick input
    $('#fleetInputHdCodes').on('change', function() {
        const rawText = $(this).val() || '';
        const tokens = rawText.split(/[,;\n\t]+/).map(t => t.trim()).filter(Boolean);
        selectedDbDeviceMap.clear();
        selectedManualCodes = [];

        tokens.forEach(tok => {
            const up = tok.toUpperCase();
            const alnum = up.replace(/[^A-Z0-9]/g, '');
            const matched = FLEET_DEVICES.find(d => {
                const dn = String(d.device_name || '').toUpperCase();
                const uc = String(d.unit_code || '').toUpperCase();
                return dn === up || uc === up || dn.replace(/[^A-Z0-9]/g, '') === alnum || uc.endsWith('-' + up) || dn.endsWith('-' + up);
            });
            if (matched) {
                selectedDbDeviceMap.set(String(matched.device_id), matched);
            } else {
                selectedManualCodes.push(up);
            }
        });
        syncSelectedUnitsUI(true);
    });

    function switchFleetModalTab(tabKey) {
        $('.fleet-modal-tab-btn').removeClass('active');
        $(`.fleet-modal-tab-btn[data-modal-tab="${tabKey}"]`).addClass('active');
        $('#modalTabPaneList, #modalTabPaneForm, #modalTabPaneImport').hide();
        if (tabKey === 'form') {
            $('#modalTabPaneForm').show();
        } else if (tabKey === 'import') {
            $('#modalTabPaneImport').show();
        } else {
            $('#modalTabPaneList').show();
        }
    }

    function renderSavedFleetTable() {
        const $tbody = $('#fleetSettingsListBody');
        $tbody.empty();

        const q = savedSearchQuery.trim().toLowerCase();
        const filtered = fleetSettingsCache.filter(f => {
            if (CAN_MANAGE_ALL_MCC && savedAreaFilter !== '') {
                const fArea = String(f.mcc_area || 'UMUM').toUpperCase();
                if (fArea !== savedAreaFilter) return false;
            }
            if (!q) return true;
            const hay = `${f.mcc_area_label || ''} ${f.pc_code || ''} ${f.posisi || ''} ${f.status || ''} ${f.hd_codes_text || ''}`.toLowerCase();
            return hay.includes(q);
        });

        const total = filtered.length;
        if (total === 0) {
            const emptyMsg = fleetSettingsCache.length === 0
                ? 'Belum ada Settingan Fleet pada tanggal &amp; shift ini.'
                : 'Tidak ada Settingan Fleet yang cocok dengan filter / pencarian Anda.';
            $tbody.append(`<tr><td colspan="6" class="text-center text-muted py-3">${emptyMsg}</td></tr>`);
            $('#savedFleetPageInfo').text('Menampilkan 0–0 dari 0 PC');
            $('#savedFleetPageControls').empty();
            return;
        }

        const areaCounts = {};
        filtered.forEach(f => {
            const aKey = String(f.mcc_area || 'UMUM').toUpperCase();
            areaCounts[aKey] = (areaCounts[aKey] || 0) + 1;
        });

        const totalPages = Math.max(1, Math.ceil(total / savedPageSize));
        if (savedPage > totalPages) savedPage = totalPages;
        if (savedPage < 1) savedPage = 1;

        const startIdx = (savedPage - 1) * savedPageSize;
        const pageItems = filtered.slice(startIdx, startIdx + savedPageSize);
        let lastSavedArea = null;

        pageItems.forEach((f, idx) => {
            const fArea = String(f.mcc_area || 'UMUM').toUpperCase();
            if (fArea !== lastSavedArea) {
                lastSavedArea = fArea;
                const aMeta = getAreaVisualMeta(fArea);
                const areaCount = areaCounts[fArea] || 0;
                $tbody.append(`
                    <tr class="saved-area-kop-row">
                        <td colspan="6" style="background: ${aMeta.bg}; border-left: 4px solid ${aMeta.border};">
                            <div class="fleet-area-kop-inner">
                                <div class="fleet-area-kop-title">
                                    <span class="badge ${aMeta.badgeCls}">${escapeHtml(aMeta.label)}</span>
                                    <span class="text-dark">${escapeHtml($('#modalTargetLabel').text() || '-')}</span>
                                </div>
                                <div class="fleet-area-kop-stats">${areaCount} PC tersimpan</div>
                            </div>
                        </td>
                    </tr>
                `);
            }

            const totalUnits = (f.units || []).length;
            const matchedUnits = (f.units || []).filter(u => u.matched).length;
            const matchBadge = matchedUnits === totalUnits
                ? `<span class="badge bg-success">${matchedUnits}/${totalUnits} cocok</span>`
                : `<span class="badge bg-warning text-dark">${matchedUnits}/${totalUnits} cocok</span>`;

            $tbody.append(`
                <tr>
                    <td class="text-muted fw-semibold">${startIdx + idx + 1}</td>
                    <td class="fw-bold" style="white-space: nowrap;">${escapeHtml(f.pc_code)}</td>
                    <td>${escapeHtml(f.posisi || '-')}</td>
                    <td>${renderFleetStatusBadge(f.status)}</td>
                    <td>
                        <div class="mb-1">${matchBadge}</div>
                        ${renderMiniUnitPills(f.hd_codes_text)}
                    </td>
                    <td class="text-end" style="white-space: nowrap;">
                        <div class="btn-action-group">
                            <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 btn-edit-fleet" data-id="${f.id}" title="Edit"><i class="fas fa-edit me-1"></i>Edit</button>
                            <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2 btn-delete-fleet" data-id="${f.id}" data-pc="${escapeHtml(f.pc_code)}" title="Hapus"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `);
        });

        const endNum = Math.min(startIdx + pageItems.length, total);
        $('#savedFleetPageInfo').text(`Menampilkan ${startIdx + 1}–${endNum} dari ${total} PC`);
        buildPaginationControls($('#savedFleetPageControls'), savedPage, totalPages, (nextPage) => {
            savedPage = nextPage;
            renderSavedFleetTable();
        });
    }

    function mapFilterToParentShift(filterShift) {
        const s = String(filterShift || 'shift1');
        if (s === 'shift2' || s === 'op_malam' || s === 'op_dini_hari') return 'shift2';
        return 'shift1';
    }

    async function checkCopySourceAvailability() {
        const date = $('#copySourceDate').val();
        const shift = $('#copySourceShift').val() || 'shift1';
        const sourceArea = CAN_MANAGE_ALL_MCC
            ? ($('#copySourceMccArea').val() || $('#modalUploadMccArea').val() || '')
            : (USER_MCC_AREA || '');
        if (!date) {
            $('#copySourceInfo').text('Pilih tanggal sumber.');
            return;
        }
        $('#copySourceInfo').text('Mengecek data sumber...');
        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.speed-performance.fleet-settings.list') }}",
                type: 'GET',
                cache: false,
                data: { date, shift, mcc_area: sourceArea }
            });
            const cnt = (resp.data || []).length;
            const areaTxt = sourceArea ? getAreaVisualMeta(sourceArea).label : 'semua area';
            $('#copySourceInfo').html(cnt > 0
                ? `<span class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i>Tersedia ${cnt} PC (${escapeHtml(areaTxt)}) pada sumber ini</span>`
                : `<span class="text-muted">Belum ada data (0 PC - ${escapeHtml(areaTxt)}) pada sumber ini</span>`);
        } catch (err) {
            $('#copySourceInfo').text('');
        }
    }

    async function loadSavedFleetSettings() {
        const date = $('#filterDate').val() || '';
        const shift = $('#filterShift').val() || 'shift1';
        const fallbackParent = mapFilterToParentShift(shift);

        $('#modalTargetLabel').text(`${date} — ${getShiftLabel(fallbackParent)}`);
        fleetSettingsCache = [];
        $('#savedFleetCount').text('0');
        $('#fleetSettingsListBody').html('<tr><td colspan="6" class="text-center text-muted py-3">Memuat daftar...</td></tr>');

        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.speed-performance.fleet-settings.list') }}",
                type: 'GET',
                cache: false,
                data: { date, shift }
            });
            const resolvedDate = resp.target_date || date;
            const resolvedShift = ['shift1', 'shift2'].includes(resp.target_shift)
                ? resp.target_shift
                : mapFilterToParentShift(resp.target_shift || shift);
            $('#modalTargetLabel').text(`${resolvedDate} — ${getShiftLabel(resolvedShift)}`);

            fleetSettingsCache = resp.data || [];
            if (resp.catalog) {
                syncPickerCatalogFromServer(resp.catalog);
            }
            $('#savedFleetCount').text(fleetSettingsCache.length);
            renderSavedFleetTable();
        } catch (err) {
            $('#fleetSettingsListBody').html('<tr><td colspan="6" class="text-center text-danger py-3">Gagal memuat daftar Settingan Fleet.</td></tr>');
            $('#savedFleetPageInfo').text('Menampilkan 0–0 dari 0 PC');
            $('#savedFleetPageControls').empty();
        }
    }

    function resetFleetImportForm() {
        const fileEl = document.getElementById('fleetExcelFile');
        if (fileEl) fileEl.value = '';
        $('#fleetImportRawText').val('');
        $('#pasteMatrixWrap').hide();
        $('#importPreviewBox').hide();
        $('#importPreviewBody').empty();
    }

    function openFleetSettingModal(initialTab = 'list') {
        if (CAN_MANAGE_ALL_MCC) {
            const dashArea = $('#fleetMccAreaFilter').val() || '';
            if (['UTARA', 'SELATAN', 'JO SELATAN'].includes(dashArea)) {
                $('#modalUploadMccArea').val(dashArea);
            } else {
                $('#modalUploadMccArea').val('');
            }
            $('#copySourceMccArea').val('');
            $('#savedFleetAreaFilter').val('');
        }
        savedAreaFilter = '';
        resetSingleFleetForm();
        resetFleetImportForm();
        $('#savedFleetSearchInput').val('');
        savedSearchQuery = '';
        savedPage = 1;
        switchFleetModalTab(initialTab);
        loadSavedFleetSettings();
        checkCopySourceAvailability();
        new bootstrap.Modal(document.getElementById('fleetSettingModal')).show();
    }

    $('#fleetModalNav').on('click', '.fleet-modal-tab-btn', function() {
        switchFleetModalTab($(this).data('modal-tab'));
    });
    $('#btnModalGoImport').on('click', function() {
        switchFleetModalTab('import');
    });
    $('#btnBackToSavedList').on('click', function() {
        switchFleetModalTab('list');
    });
    $('#savedFleetSearchInput').on('input', function() {
        savedSearchQuery = $(this).val() || '';
        savedPage = 1;
        renderSavedFleetTable();
    });
    $('#savedFleetAreaFilter').on('change', function() {
        savedAreaFilter = $(this).val() || '';
        savedPage = 1;
        renderSavedFleetTable();
    });
    $('#savedFleetPageSize').on('change', function() {
        savedPageSize = parseInt($(this).val(), 10) || 50;
        savedPage = 1;
        renderSavedFleetTable();
    });

    $('#btnOpenFleetSetting').on('click', () => openFleetSettingModal('import'));
    $('#btnEmptyOpenSetting').on('click', () => openFleetSettingModal('import'));
    $('#copySourceDate, #copySourceShift, #copySourceMccArea, #modalUploadMccArea').on('change', checkCopySourceAvailability);
    $('#btnReloadSettingList').on('click', loadSavedFleetSettings);
    $('#btnResetFleetForm').on('click', resetSingleFleetForm);
    $('#btnTogglePasteArea').on('click', function() { $('#pasteMatrixWrap').slideToggle(150); });
    $('#btnClosePreview').on('click', function() { $('#importPreviewBox').hide(); });

    $('#fleetSettingsListBody').on('click', '.btn-edit-fleet', function() {
        const id = parseInt($(this).data('id'), 10);
        const f = fleetSettingsCache.find(item => Number(item.id) === id);
        if (!f) return;

        const fArea = String(f.mcc_area || 'UMUM').toUpperCase();
        const aMeta = getAreaVisualMeta(fArea);
        $('#fleetEditId').val(f.id);
        $('#fleetEditMccArea').val(fArea);
        if (CAN_MANAGE_ALL_MCC) {
            $('#fleetFormMccArea').val(fArea);
        }
        $('#fleetInputPcCode').val(f.pc_code);
        $('#fleetInputPosisi').val(f.posisi || '');
        $('#fleetInputStatus').val(['RFU', 'BD', 'STANDBY'].includes(f.status) ? f.status : 'RFU');
        $('#singleFormTitle').html(`<i class="fas fa-edit text-primary me-1"></i> Edit PC: ${escapeHtml(f.pc_code)} <span class="badge ${aMeta.badgeCls} ms-1">${escapeHtml(aMeta.label)}</span>`);

        selectedDbDeviceMap.clear();
        selectedManualCodes = [];
        (f.units || []).forEach(u => {
            if (u.matched && u.device_id) {
                const dev = FLEET_DEVICES.find(d => String(d.device_id) === String(u.device_id)) || {
                    device_id: String(u.device_id),
                    device_name: u.device_name || u.hd_code,
                    unit_code: u.hd_code
                };
                selectedDbDeviceMap.set(String(u.device_id), dev);
            } else if (u.hd_code) {
                selectedManualCodes.push(u.hd_code);
            }
        });
        syncSelectedUnitsUI();
        switchFleetModalTab('form');
    });

    $('#fleetSettingsListBody').on('click', '.btn-delete-fleet', async function() {
        const id = $(this).data('id');
        const pc = $(this).data('pc');
        if (!confirm(`Hapus settingan fleet ${pc}?`)) return;

        try {
            await $.ajax({
                url: `/speed-performance/fleet-settings/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN }
            });
            await loadSavedFleetSettings();
            loadFleetData();
        } catch (err) {
            alert(err.responseJSON?.message || 'Gagal menghapus settingan fleet.');
        }
    });

    $('#btnSaveSingleFleet').on('click', async function() {
        const pcCode = ($('#fleetInputPcCode').val() || '').trim();
        if (!pcCode) {
            alert('EXCA / PC wajib diisi.');
            return;
        }
        const editId = $('#fleetEditId').val() || null;
        const formArea = CAN_MANAGE_ALL_MCC
            ? ($('#fleetFormMccArea').val() || $('#fleetEditMccArea').val() || '')
            : (USER_MCC_AREA || '');
        if (CAN_MANAGE_ALL_MCC && !formArea) {
            alert('Pilih Area Pit MCC terlebih dahulu (MCC Utara, MCC Selatan, atau MCC JO Selatan).');
            $('#fleetFormMccArea').focus();
            return;
        }
        const $btn = $(this);
        $btn.prop('disabled', true);
        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.speed-performance.fleet-settings.save') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                data: {
                    id: editId,
                    fleet_date: $('#filterDate').val(),
                    shift: $('#filterShift').val(),
                    mcc_area: formArea,
                    pc_code: pcCode,
                    posisi: $('#fleetInputPosisi').val(),
                    status: $('#fleetInputStatus').val() || 'RFU',
                    hd_codes: $('#fleetInputHdCodes').val()
                }
            });
            resetSingleFleetForm();
            await loadSavedFleetSettings();
            loadFleetData();
            switchFleetModalTab('list');
            alert(resp.message || 'Settingan fleet disimpan.');
        } catch (err) {
            alert(err.responseJSON?.message || 'Gagal menyimpan settingan fleet.');
        } finally {
            $btn.prop('disabled', false);
        }
    });

    // ---- Import Excel (.xlsx / .csv / Paste) with SheetJS + Preview ----
    function readExcelFileAsMatrix(file) {
        return new Promise((resolve, reject) => {
            if (typeof XLSX === 'undefined') {
                reject(new Error('Library pembaca Excel (SheetJS) belum dimuat. Gunakan format CSV atau Copy-Paste.'));
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    const wb = XLSX.read(data, { type: 'array' });
                    const ws = wb.Sheets[wb.SheetNames[0]];
                    const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' });
                    resolve(rows);
                } catch (err) {
                    reject(err);
                }
            };
            reader.onerror = () => reject(new Error('Gagal membaca file dari disk.'));
            reader.readAsArrayBuffer(file);
        });
    }

    async function submitFleetImport(previewOnly) {
        const fileEl = document.getElementById('fleetExcelFile');
        const file = fileEl && fileEl.files ? fileEl.files[0] : null;
        const rawText = ($('#fleetImportRawText').val() || '').trim();
        const targetArea = getSelectedModalUploadMccArea();

        if (!previewOnly && CAN_MANAGE_ALL_MCC && !targetArea) {
            alert('Pilih Area MCC tujuan terlebih dahulu (MCC Utara, MCC Selatan, atau MCC JO Selatan) sebelum Import & Simpan.');
            $('#modalUploadMccArea').focus();
            return;
        }

        const formData = new FormData();
        formData.append('fleet_date', $('#filterDate').val());
        formData.append('shift', $('#filterShift').val());
        if (targetArea) formData.append('mcc_area', targetArea);
        if (previewOnly) formData.append('preview_only', '1');

        if (file) {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (ext === 'xlsx' || ext === 'xls') {
                const matrix = await readExcelFileAsMatrix(file);
                formData.append('matrix_rows', JSON.stringify(matrix));
            } else {
                formData.append('csv_file', file);
            }
        } else if (rawText !== '') {
            formData.append('raw_text', rawText);
        } else {
            alert('Pilih file Excel (.xlsx/.csv) atau tempel data Settingan Fleet terlebih dahulu.');
            return;
        }

        const resp = await $.ajax({
            url: "{{ route('frontend.speed-performance.fleet-settings.import') }}",
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            data: formData,
            processData: false,
            contentType: false
        });

        if (previewOnly) {
            const rows = resp.preview || [];
            $('#importPreviewSummary').text(`Hasil Preview: ${rows.length} PC terdeteksi`);
            const $pb = $('#importPreviewBody');
            $pb.empty();
            rows.forEach(item => {
                const matchBadge = item.matched === item.total
                    ? `<span class="badge bg-success">${item.matched}/${item.total}</span>`
                    : `<span class="badge bg-warning text-dark">${item.matched}/${item.total}</span>`;
                const unmatchedNote = (item.unmatched && item.unmatched.length)
                    ? `<div class="text-danger" style="font-size:10px;">Unmatched: ${escapeHtml(item.unmatched.join(', '))}</div>`
                    : '';
                $pb.append(`
                    <tr>
                        <td class="fw-bold">${escapeHtml(item.pc_code)}</td>
                        <td>${escapeHtml(item.posisi || '-')}</td>
                        <td>${renderFleetStatusBadge(item.status)}</td>
                        <td>${matchBadge}</td>
                        <td><div>${escapeHtml(item.hd_list || '-')}</div>${unmatchedNote}</td>
                    </tr>
                `);
            });
            $('#importPreviewBox').show();
        } else {
            resetFleetImportForm();
            await loadSavedFleetSettings();
            loadFleetData();
            switchFleetModalTab('list');
            alert(resp.message || 'Import selesai.');
        }
    }

    $('#btnPreviewImport').on('click', async function() {
        const $btn = $(this);
        $btn.prop('disabled', true);
        try {
            await submitFleetImport(true);
        } catch (err) {
            alert(err.responseJSON?.message || err.message || 'Gagal membaca data import.');
        } finally {
            $btn.prop('disabled', false);
        }
    });

    $('#btnCommitImport').on('click', async function() {
        const $btn = $(this);
        $btn.prop('disabled', true);
        try {
            await submitFleetImport(false);
        } catch (err) {
            alert(err.responseJSON?.message || err.message || 'Gagal mengimpor Settingan Fleet.');
        } finally {
            $btn.prop('disabled', false);
        }
    });

    $('#btnCopyFleet').on('click', async function() {
        const targetArea = getSelectedModalUploadMccArea();
        if (CAN_MANAGE_ALL_MCC && !targetArea) {
            alert('Pilih Area MCC tujuan terlebih dahulu sebelum menyalin Settingan Fleet.');
            $('#modalUploadMccArea').focus();
            return;
        }
        const sourceArea = CAN_MANAGE_ALL_MCC
            ? ($('#copySourceMccArea').val() || targetArea)
            : targetArea;
        const $btn = $(this);
        $btn.prop('disabled', true);
        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.speed-performance.fleet-settings.copy') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                data: {
                    source_date: $('#copySourceDate').val(),
                    source_shift: $('#copySourceShift').val(),
                    source_area: sourceArea,
                    target_date: $('#filterDate').val(),
                    target_shift: $('#filterShift').val(),
                    mcc_area: targetArea
                }
            });
            await loadSavedFleetSettings();
            loadFleetData();
            switchFleetModalTab('list');
            alert(resp.message || 'Settingan berhasil disalin.');
        } catch (err) {
            alert(err.responseJSON?.message || 'Gagal menyalin Settingan Fleet.');
        } finally {
            $btn.prop('disabled', false);
        }
    });

    // Initial page load starts on Per PC / Fleet mode cleanly
    loadFleetData();
});
</script>
@endsection
