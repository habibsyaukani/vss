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
    .search-box {
        position: relative;
    }
    .search-box i {
        position: absolute;
        left: 12px;
        top: 10px;
        color: #adb5bd;
        font-size: 14px;
    }
    .search-box input {
        padding-left: 35px;
        border-radius: 6px;
        font-size: 13px;
        border: 1px solid rgba(255,255,255,0.1);
        background-color: rgba(255,255,255,0.05);
        color: white;
    }
    .search-box input:focus {
        border-color: #3b82f6;
        background-color: rgba(255,255,255,0.1);
        color: white;
        box-shadow: none;
        outline: none;
    }
    .search-box input::placeholder {
        color: #64748b;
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
    .modal .form-select-sm,
    .modal .form-control-sm {
        background-color: #ffffff;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .modal .form-select-sm option {
        background-color: #ffffff;
        color: #0f172a;
    }
    .quick-unit-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        transition: all 0.12s;
    }
    .quick-unit-chip:hover {
        border-color: #2563eb;
        color: #1d4ed8;
    }
    .quick-unit-chip.selected {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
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

    /* ===== FLEET PC PERFORMANCE STYLES ===== */
    .mode-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 18px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 0;
    }
    .mode-tab-btn {
        background: transparent;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
        margin-bottom: -2px;
        transition: color 0.15s, border-color 0.15s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .mode-tab-btn:hover { color: #0f172a; }
    .mode-tab-btn.active {
        color: #2563eb;
        border-bottom-color: #2563eb;
    }
    .badge-fleet {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.2px;
        white-space: nowrap;
    }
    .badge-fleet-blue { background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd; }
    .badge-fleet-yellow { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
    .badge-fleet-red { background: #ffe4e6; color: #be123c; border: 1px solid #fda4af; }
    .badge-fleet-bd { background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; }
    .badge-fleet-nodata { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }

    .fleet-speed-cell {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .fleet-speed-num {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        min-width: 42px;
    }
    #fleetPerformanceTable { font-size: 13px; width: 100% !important; }
    #fleetPerformanceTable thead th {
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
    #fleetPerformanceTable tbody td {
        padding: 12px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    #fleetPerformanceTable tbody tr { cursor: pointer; transition: background-color 0.15s; }
    #fleetPerformanceTable tbody tr:hover { background-color: #f8fafc; }
    .kpi-grid-5 {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 1100px) {
        .kpi-grid-5 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .threshold-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        font-size: 12px;
        color: #475569;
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
                                <li class="tree-child" data-device-name="{{ strtolower($device->device_name) }}" data-device-id="{{ $device->device_id }}" data-location="{{ strtoupper(trim($device->lokasi ?: ($device->location ?? ''))) }}" data-series="{{ strtoupper(trim($device->series ?? '')) }}">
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
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-2">
    <div>
        <div class="page-title">
            <i class="fas fa-truck-fast"></i>
            <h1>Fleet Speed Performance</h1>
        </div>
        <p class="page-subtitle mb-2">Monitoring performa kecepatan per PC / Fleet berbasis Settingan Fleet dan detail per unit</p>
    </div>
    <div class="threshold-legend bg-white px-3 py-2 rounded border">
        <span class="fw-semibold text-dark">Threshold:</span>
        <span class="badge-fleet badge-fleet-blue" id="legendGood">Bagus &ge; {{ number_format($fleetThresholds['good_min'], 1) }} km/h</span>
        <span class="badge-fleet badge-fleet-yellow" id="legendWarn">Kurang {{ number_format($fleetThresholds['warn_min'], 1) }}–{{ number_format(max(0, $fleetThresholds['good_min'] - 0.1), 1) }} km/h</span>
        <span class="badge-fleet badge-fleet-red" id="legendUnder">Under &lt; {{ number_format($fleetThresholds['warn_min'], 1) }} km/h</span>
        <span class="badge-fleet badge-fleet-bd">BD / Breakdown</span>
    </div>
</div>

<!-- Shared Date & Shift Filter Row -->
<div class="top-filter-row d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div class="filter-group-date">
            <label>TANGGAL</label>
            <input type="date" id="filterDate" class="date-input" value="{{ date('Y-m-d') }}">
        </div>
        <div class="filter-group-date">
            <label>WAKTU</label>
            <select id="filterShift" class="shift-select" style="min-width: 190px;">
                <option value="shift1">Shift 1 (07:00 - 19:00)</option>
                <option value="shift2">Shift 2 (19:00 - 07:00)</option>
                <option value="op_malam">Operasional Malam (18:00 - 23:59)</option>
                <option value="op_dini_hari">Operasional Dini Hari (00:00 - 07:00)</option>
                <option value="op_pagi">Operasional Pagi (07:00 - 12:00)</option>
                <option value="op_siang">Operasional Siang (12:00 - 18:00)</option>
            </select>
        </div>
        <div class="filter-group-date" id="unitHourFilterWrap" style="display: none;">
            <label>PER JAM</label>
            <select id="filterHour" class="shift-select" style="min-width: 120px;">
                <option value="">Semua Jam</option>
            </select>
        </div>
    </div>

    <div class="ms-auto d-flex align-items-center gap-2 flex-wrap" id="fleetHeaderActions">
        <button type="button" class="btn btn-primary btn-sm" id="btnOpenFleetSettingModal">
            <i class="fas fa-sliders-h me-1"></i> Settingan Fleet
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnOpenThresholdModal">
            <i class="fas fa-palette me-1"></i> Threshold Warna
        </button>
        <button type="button" class="btn btn-success btn-sm" id="btnExportFleet">
            <i class="fas fa-file-excel me-1"></i> Export Per PC
        </button>
    </div>

    <div class="ms-auto d-flex align-items-center gap-2 flex-wrap" id="unitHeaderActions" style="display: none !important;">
        <span class="records-badge me-2" id="unitCountBadge"><i class="fas fa-database me-1"></i><span>0 unit</span></span>
        <button type="button" class="btn btn-outline-success btn-sm btn-export-selected">
            <i class="fas fa-file-excel me-1"></i> Export Selected
        </button>
        <button type="button" class="btn btn-success btn-sm btn-export-all">
            <i class="fas fa-file-excel me-1"></i> Export All
        </button>
    </div>
</div>

<!-- Mode Switcher Tabs -->
<div class="mode-tabs" role="tablist">
    <button type="button" class="mode-tab-btn active" data-mode="fleet" id="tabBtnFleet">
        <i class="fas fa-layer-group"></i> Per PC / Fleet (Settingan Fleet)
    </button>
    <button type="button" class="mode-tab-btn" data-mode="unit" id="tabBtnUnit">
        <i class="fas fa-truck"></i> Per Unit (Tampilan Eksisting)
    </button>
</div>

<!-- ==================== TAB 1: PER PC / FLEET ==================== -->
<div id="paneFleetMode">
    <div class="kpi-grid-5">
        <div class="summary-card">
            <div class="summary-title">TOTAL PC / FLEET</div>
            <div class="summary-value" id="fleetCardTotalPc">0</div>
            <div class="summary-desc" id="fleetCardRfuBdDesc">0 RFU | 0 BD</div>
        </div>
        <div class="summary-card" style="border-left: 4px solid #2563eb;">
            <div class="summary-title" style="color: #1d4ed8;">BAGUS (BIRU)</div>
            <div class="summary-value" style="color: #1d4ed8;" id="fleetCardBlue">0</div>
            <div class="summary-desc" id="fleetCardBlueWindow">Window 5 jam pertama</div>
        </div>
        <div class="summary-card" style="border-left: 4px solid #d97706;">
            <div class="summary-title" style="color: #b45309;">KURANG (KUNING)</div>
            <div class="summary-value" style="color: #b45309;" id="fleetCardYellow">0</div>
            <div class="summary-desc">Perlu pemantauan</div>
        </div>
        <div class="summary-card" style="border-left: 4px solid #e11d48;">
            <div class="summary-title" style="color: #be123c;">UNDER (MERAH)</div>
            <div class="summary-value" style="color: #be123c;" id="fleetCardRed">0</div>
            <div class="summary-desc">Prioritas dijaga</div>
        </div>
        <div class="summary-card" style="border-left: 4px solid #64748b;">
            <div class="summary-title">BREAKDOWN (BD)</div>
            <div class="summary-value" style="color: #475569;" id="fleetCardBd">0</div>
            <div class="summary-desc">Status unit BD</div>
        </div>
    </div>

    <!-- Fleet Local Filter Bar -->
    <div class="bg-white p-3 rounded border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <input type="search" id="fleetSearchInput" class="date-input" placeholder="Cari PC / Posisi / No HD..." style="min-width: 220px;">
            <select id="fleetPositionFilter" class="shift-select">
                <option value="">Semua Posisi</option>
            </select>
            <select id="fleetStatusFilter" class="shift-select">
                <option value="">Semua Status</option>
                <option value="RFU">RFU</option>
                <option value="BD">BD</option>
                <option value="STANDBY">STANDBY</option>
            </select>
            <select id="fleetColorFilter" class="shift-select">
                <option value="">Semua Indikator</option>
                <option value="good">Biru (Bagus)</option>
                <option value="warn">Kuning (Kurang)</option>
                <option value="under">Merah (Under)</option>
                <option value="bd">BD / Breakdown</option>
                <option value="nodata">No Data</option>
            </select>
            <select id="fleetColorWindowTarget" class="shift-select" title="Acuan filter warna">
                <option value="5h">Filter Warna: 5 Jam Pertama</option>
                <option value="3h">Filter Warna: 3 Jam Pertama</option>
            </select>
        </div>
        <div class="text-muted small" id="fleetWindowMetaInfo">
            Memuat info window...
        </div>
    </div>

    <div class="table-container mt-0" style="position: relative;">
        <div class="skeleton-overlay" id="fleetTableSkeleton">
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
        </div>

        <table id="fleetPerformanceTable" class="table table-borderless mb-0">
            <thead>
                <tr>
                    <th style="width: 45px;">#</th>
                    <th>EXCA / PC</th>
                    <th>POSISI</th>
                    <th>STATUS</th>
                    <th>HD (AKTIF / TOTAL)</th>
                    <th id="th3hLabel">3 JAM PERTAMA</th>
                    <th id="th5hLabel">5 JAM PERTAMA</th>
                    <th>AVG SHIFT</th>
                    <th>MAX SPEED</th>
                    <th style="width: 110px;">RINCIAN</th>
                </tr>
            </thead>
            <tbody id="fleetPerformanceBody">
                <tr>
                    <td colspan="10" class="text-center text-muted py-4">Memuat data performa fleet...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ==================== TAB 2: PER UNIT (EKSISTING) ==================== -->
<div id="paneUnitMode" style="display: none;">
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
            <tbody>
            </tbody>
        </table>
    </div>
</div>

<!-- Loading Overlay -->
<div id="exportLoading">
    <div class="spinner-border" role="status">
        <span class="visually-hidden">Loading...</span>
    </div>
    <div class="mt-3 fw-bold" style="color: #1e293b;">Generating File...</div>
    <div class="text-muted small mt-1">Please wait, this may take a moment.</div>
</div>

<!-- MODAL 1: DETAIL RINCIAN HD PER PC -->
<div class="modal fade" id="fleetDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="fleetDetailTitle">Rincian HD Fleet</h5>
                    <small class="text-muted" id="fleetDetailSubtitle">-</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Kode HD (Settingan)</th>
                                <th>Unit di Database</th>
                                <th>Kecocokan DB</th>
                                <th>3 Jam Pertama</th>
                                <th>5 Jam Pertama</th>
                                <th>Avg Shift</th>
                                <th>Max Speed</th>
                                <th>Total Record</th>
                            </tr>
                        </thead>
                        <tbody id="fleetDetailBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: KELOLA SETTINGAN FLEET (DI BALIK LAYAR) -->
<div class="modal fade" id="fleetSettingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fas fa-sliders-h me-2 text-primary"></i>Kelola Settingan Fleet</h5>
                    <small class="text-muted">Acuan mapping PC &rarr; daftar HD untuk tanggal <strong id="modalSettingDateLabel">-</strong> (<strong id="modalSettingShiftLabel">-</strong>)</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Quick Tools: Copy & Bulk Import -->
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 p-2 bg-light rounded border">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="small fw-bold text-secondary">Salin dari:</span>
                        <input type="date" id="copySourceDate" class="form-control form-control-sm" style="width: 145px;">
                        <select id="copySourceShift" class="form-select form-select-sm" style="width: 140px;">
                            <option value="shift1">Shift 1</option>
                            <option value="shift2">Shift 2</option>
                            <option value="op_pagi">Op. Pagi</option>
                            <option value="op_siang">Op. Siang</option>
                            <option value="op_malam">Op. Malam</option>
                            <option value="op_dini_hari">Op. Dini Hari</option>
                        </select>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnCopyFleetFromDate">
                            <i class="fas fa-copy me-1"></i> Salin ke Tanggal Aktif
                        </button>
                    </div>
                    <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="collapse" data-bs-target="#bulkImportCollapse">
                        <i class="fas fa-file-import me-1"></i> Import Massal / Paste Excel
                    </button>
                </div>

                <!-- Bulk Import Collapse -->
                <div class="collapse mb-3" id="bulkImportCollapse">
                    <div class="card card-body border-primary-subtle bg-light">
                        <div class="small fw-semibold mb-1">Paste langsung dari Excel / CSV (1 baris per PC, format: <code>PC | POSISI | STATUS | DAFTAR_HD</code>):</div>
                        <div class="small text-muted mb-2">Contoh: <code>PC-2000-01 | SELATAN | RFU | 805, 713, 832</code> atau copy-paste 4 kolom dari Excel.</div>
                        <textarea id="bulkImportText" class="form-control form-control-sm mb-2" rows="4" placeholder="PC-01	SELATAN	RFU	805, 713, 832&#10;PC-02	UTARA	BD	709, 718"></textarea>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <input type="file" id="bulkImportFile" accept=".csv,.txt" class="form-control form-control-sm" style="max-width: 280px;">
                            <button type="button" class="btn btn-primary btn-sm ms-auto" id="btnRunBulkImport">
                                <i class="fas fa-upload me-1"></i> Proses Import
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Add / Edit Single PC Form -->
                <form id="fleetSettingForm" class="row g-2 align-items-end p-3 mb-3 border rounded bg-white">
                    <input type="hidden" id="fsId" value="">
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">EXCA / PC *</label>
                        <input type="text" id="fsPcCode" class="form-control form-control-sm" placeholder="misal: PC-01" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">POSISI / AREA *</label>
                        <select id="fsPosisi" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Lokasi --</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc }}">{{ $loc }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">SERIES (Filter Unit)</label>
                        <select id="fsSeries" class="form-select form-select-sm">
                            <option value="">Semua Series</option>
                            @foreach($seriesList as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">STATUS</label>
                        <select id="fsStatus" class="form-select form-select-sm">
                            <option value="AUTO">Otomatis (Dari DB)</option>
                            <option value="RFU">Manual: RFU</option>
                            <option value="BD">Manual: BD</option>
                            <option value="STANDBY">Manual: STANDBY</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">NO UNIT (HD/DT/OHT)</label>
                        <input type="text" id="fsHdCodes" class="form-control form-control-sm" placeholder="805, 713, 832">
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-success btn-sm w-100" id="btnSaveFleetSetting">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResetFleetForm" title="Reset Form">
                            <i class="fas fa-undo"></i>
                        </button>
                    </div>
                    <div class="col-12 mt-2 pt-2 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-semibold"><i class="fas fa-hand-pointer me-1 text-primary"></i>Pilih Cepat Unit dari Database (sesuai Posisi &amp; Series di atas):</span>
                            <span class="small text-muted" id="fsQuickPickCount">0 unit</span>
                        </div>
                        <div id="fsQuickPickContainer" class="d-flex flex-wrap gap-1" style="max-height: 115px; overflow-y: auto;"></div>
                    </div>
                </form>

                <div id="fleetSettingFeedback" class="alert d-none py-2 px-3 small"></div>

                <!-- Existing Settings List Inside Modal -->
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>PC / EXCA</th>
                                <th>Posisi</th>
                                <th>Status</th>
                                <th>Mapping Unit HD &rarr; Database</th>
                                <th style="width: 110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="modalFleetListBody">
                            <tr><td colspan="5" class="text-center text-muted py-3">Memuat daftar settingan...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 3: KONFIGURASI THRESHOLD WARNA -->
<div class="modal fade" id="thresholdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-palette me-2 text-primary"></i>Threshold Warna Speed</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="thresholdForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-primary">Biru / Bagus (&ge; km/h)</label>
                        <input type="number" step="0.1" min="0" max="150" id="thGoodMin" class="form-control form-control-sm" value="{{ $fleetThresholds['good_min'] }}" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-warning">Kuning / Kurang (&ge; km/h)</label>
                        <input type="number" step="0.1" min="0" max="150" id="thWarnMin" class="form-control form-control-sm" value="{{ $fleetThresholds['warn_min'] }}" required>
                    </div>
                    <div class="small text-muted">
                        Nilai di bawah batas Kuning otomatis masuk kategori <strong class="text-danger">Merah (Under)</strong>.
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Threshold</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let table = null;
    let debounceTimer;
    let activeMode = 'fleet';
    let fleetDirty = false;
    let unitDirty = true;
    let currentFleetRows = [];
    let currentModalSettings = [];
    let fleetDebounceTimer;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function csrfToken() {
        return $('meta[name="csrf-token"]').attr('content');
    }

    function getSelectedDevices() {
        let selected = [];

        $('.device-checkbox:checked').each(function() {
            let $li = $(this).closest('.tree-child');
            let style = $li.attr('style') || '';

            if ($li.length === 0 || !style.includes('display: none')) {
                selected.push($(this).val());
            }
        });

        return selected;
    }

    function initTable() {
        $('#tableSkeleton').css('display', 'flex');
        
        if(table) { table.destroy(); }
        
        table = $('#performanceTable').DataTable({
            bFilter: false,
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('frontend.speed-performance.data') }}",
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: function(d) {
                    let sidebarSearch = $('#deviceSearch').val()
                        ? $('#deviceSearch').val().trim()
                        : '';

                    let dtSearch = (d.search && d.search.value)
                        ? d.search.value.trim()
                        : '';

                    d.device_ids = getSelectedDevices();
                    d.location = $('#locationFilter').val();
                    d.series = $('#seriesFilter').val();
                    d.date = $('#filterDate').val();
                    d.shift = $('#filterShift').val();
                    d.hour = $('#filterHour').val();

                    d.search_keyword = dtSearch || sidebarSearch;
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
    }

    function triggerReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
            if (activeMode === 'fleet') {
                unitDirty = true;
                loadFleetPerformance();
            } else {
                fleetDirty = true;
                if (!table) {
                    initTable();
                    unitDirty = false;
                } else {
                    $('#tableSkeleton').css('display', 'flex');
                    table.ajax.reload(null, false);
                    unitDirty = false;
                }
            }
        }, 300);
    }

    // ---- Mode Switcher (Per PC vs Per Unit) ----
    function switchMode(mode) {
        activeMode = mode;
        $('.mode-tab-btn').removeClass('active');
        if (mode === 'fleet') {
            $('#tabBtnFleet').addClass('active');
            $('#paneFleetMode').show();
            $('#paneUnitMode').hide();
            $('#fleetHeaderActions').attr('style', 'display: flex !important');
            $('#unitHeaderActions').attr('style', 'display: none !important');
            $('#unitHourFilterWrap').hide();
            if (fleetDirty) {
                loadFleetPerformance();
            }
        } else {
            $('#tabBtnUnit').addClass('active');
            $('#paneFleetMode').hide();
            $('#paneUnitMode').show();
            $('#fleetHeaderActions').attr('style', 'display: none !important');
            $('#unitHeaderActions').attr('style', 'display: flex !important');
            $('#unitHourFilterWrap').show();
            if (!table) {
                initTable();
                unitDirty = false;
            } else if (unitDirty) {
                $('#tableSkeleton').css('display', 'flex');
                table.ajax.reload(null, false);
                unitDirty = false;
            }
        }
    }

    $('#tabBtnFleet').on('click', function() { switchMode('fleet'); });
    $('#tabBtnUnit').on('click', function() { switchMode('unit'); });

    // ---- Per PC / Fleet Performance Loader ----
    function renderSpeedBadge(speedVal, statusObj, progressState) {
        let numText = (speedVal !== null && speedVal !== undefined) ? `${Number(speedVal).toFixed(1)}` : '-';
        let badgeCls = escapeHtml((statusObj && statusObj.badge) ? statusObj.badge : 'badge-fleet-nodata');
        let label = escapeHtml((statusObj && statusObj.label) ? statusObj.label : 'No Data');
        let runningTag = (progressState === 'running') ? `<span class="badge bg-info-subtle text-info-emphasis ms-1" style="font-size:10px;">Running</span>` : '';

        return `<div class="fleet-speed-cell">
                    <span class="fleet-speed-num">${numText}</span>
                    <span class="badge-fleet ${badgeCls}">${label}</span>
                    ${runningTag}
                </div>`;
    }

    function getFleetSidebarDeviceIdsParam() {
        const uncheckedVisible = $('.device-checkbox').filter(function() {
            const style = $(this).closest('.tree-child').attr('style') || '';
            return !style.includes('display: none') && !$(this).is(':checked');
        }).length;

        if (uncheckedVisible === 0) {
            return [];
        }
        return getSelectedDevices();
    }

    async function loadFleetPerformance() {
        $('#fleetTableSkeleton').css('display', 'flex');
        try {
            const customDeviceIds = getFleetSidebarDeviceIdsParam();
            const sidebarSearchVal = $('#deviceSearch').val() ? $('#deviceSearch').val().trim() : '';
            const fleetSearchVal = $('#fleetSearchInput').val() ? $('#fleetSearchInput').val().trim() : '';

            const params = new URLSearchParams({
                date: $('#filterDate').val() || '',
                shift: $('#filterShift').val() || 'shift1',
                fleet_status: $('#fleetStatusFilter').val() || '',
                posisi: $('#fleetPositionFilter').val() || '',
                location: $('#locationFilter').val() || '',
                series: $('#seriesFilter').val() || '',
                color: $('#fleetColorFilter').val() || '',
                color_window: $('#fleetColorWindowTarget').val() || '5h',
                search: fleetSearchVal || sidebarSearchVal
            });

            if (customDeviceIds.length > 0) {
                customDeviceIds.forEach(id => params.append('device_ids[]', id));
            }

            const res = await fetch(`{{ route('frontend.speed-performance.fleet-data') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();

            fleetDirty = false;
            currentFleetRows = json.data || [];
            const summary = json.summary || {};
            const meta = json.meta || {};
            const th = json.thresholds || {};

            // Update Legend & Cards
            if (th.good_min !== undefined && th.warn_min !== undefined) {
                const warnMax = Math.max(0, Number(th.good_min) - 0.1).toFixed(1);
                $('#legendGood').html(`Bagus &ge; ${Number(th.good_min).toFixed(1)} km/h`);
                $('#legendWarn').html(`Kurang ${Number(th.warn_min).toFixed(1)}–${warnMax} km/h`);
                $('#legendUnder').html(`Under &lt; ${Number(th.warn_min).toFixed(1)} km/h`);
            }

            $('#fleetCardTotalPc').text(summary.total_pc ?? 0);
            $('#fleetCardRfuBdDesc').text(`${summary.rfu_count ?? 0} RFU | ${summary.bd_count ?? 0} BD`);

            const use3h = $('#fleetColorWindowTarget').val() === '3h';
            $('#fleetCardBlue').text(use3h ? (summary.blue_3h ?? 0) : (summary.blue_5h ?? 0));
            $('#fleetCardYellow').text(use3h ? (summary.yellow_3h ?? 0) : (summary.yellow_5h ?? 0));
            $('#fleetCardRed').text(use3h ? (summary.red_3h ?? 0) : (summary.red_5h ?? 0));
            $('#fleetCardBlueWindow').text(use3h ? `Window 3 jam (${meta.w3_label || '-'})` : `Window 5 jam (${meta.w5_label || '-'})`);
            $('#fleetCardBd').text(summary.bd_count ?? 0);

            $('#th3hLabel').html(`3 JAM PERTAMA <div style="font-size:10px;font-weight:500;color:#64748b;">${escapeHtml(meta.w3_label || '')}</div>`);
            $('#th5hLabel').html(`5 JAM PERTAMA <div style="font-size:10px;font-weight:500;color:#64748b;">${escapeHtml(meta.w5_label || '')}</div>`);
            $('#fleetWindowMetaInfo').text(`${meta.shift_label || ''} | 3J: ${meta.w3_label || '-'} | 5J: ${meta.w5_label || '-'}`);

            // Populate Position Filter combining master sidebar locations + active positions
            const masterLocations = @json($locations->values());
            const mergedPositions = [...new Set([...masterLocations, ...(json.positions || [])])].filter(Boolean);
            const currentPos = $('#fleetPositionFilter').val();
            const $posSelect = $('#fleetPositionFilter');
            $posSelect.empty().append('<option value="">Semua Posisi</option>');
            mergedPositions.forEach(p => {
                const selected = (currentPos === p) ? 'selected' : '';
                $posSelect.append(`<option value="${escapeHtml(p)}" ${selected}>${escapeHtml(p)}</option>`);
            });

            renderFleetTable(currentFleetRows, meta);
        } catch (err) {
            console.error(err);
            $('#fleetPerformanceBody').html(`<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data fleet. Silakan coba muat ulang.</td></tr>`);
        } finally {
            $('#fleetTableSkeleton').hide();
        }
    }

    function renderFleetTable(rows, meta) {
        const $tbody = $('#fleetPerformanceBody');
        if (!rows || rows.length === 0) {
            const msg = (meta && meta.has_settings === false)
                ? 'Belum ada <strong>Settingan Fleet</strong> untuk tanggal dan shift ini. Klik tombol <strong>Settingan Fleet</strong> di kanan atas untuk mengisi atau menyalin dari hari sebelumnya.'
                : 'Tidak ada data PC yang cocok dengan filter.';
            $tbody.html(`<tr><td colspan="10" class="text-center text-muted py-4">${msg}</td></tr>`);
            return;
        }

        let html = '';
        rows.forEach((r, idx) => {
            const statusUpper = (r.status || 'RFU').toUpperCase();
            const autoTag = r.status_source === 'auto' ? ' <span style="font-size:10px;opacity:0.75;">(Auto)</span>' : '';
            const statusBadge = statusUpper === 'BD'
                ? `<span class="badge-fleet badge-fleet-bd">BD${autoTag}</span>`
                : (statusUpper === 'STANDBY' || statusUpper === 'NO DATA'
                    ? `<span class="badge-fleet badge-fleet-nodata">${escapeHtml(statusUpper)}${autoTag}</span>`
                    : `<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">RFU${autoTag}</span>`);

            const avgShiftTxt = (r.avg_shift !== null && r.avg_shift !== undefined)
                ? `<span class="fw-bold text-primary">${Number(r.avg_shift).toFixed(1)}</span> <span class="text-muted small">km/h</span>`
                : '<span class="text-muted">-</span>';
            const maxSpeedTxt = (r.max_speed !== null && r.max_speed !== undefined)
                ? `<span class="fw-bold text-danger">${Number(r.max_speed).toFixed(1)}</span> <span class="text-muted small">km/h</span>`
                : '<span class="text-muted">-</span>';

            const unmatchedWarn = (r.matched_hd < r.total_hd)
                ? `<span class="badge bg-warning-subtle text-warning-emphasis ms-1" title="Ada nomor HD belum cocok dengan database">${r.total_hd - r.matched_hd} unmatched</span>`
                : '';

            html += `
                <tr class="fleet-row-item" data-index="${idx}">
                    <td class="text-muted fw-semibold">${idx + 1}</td>
                    <td>
                        <div class="fw-bold text-dark">${escapeHtml(r.pc_code)}</div>
                        <div class="text-muted" style="font-size:11px;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="${escapeHtml(r.hd_list_label)}">${escapeHtml(r.hd_list_label || '-')}</div>
                    </td>
                    <td class="fw-semibold text-secondary">${escapeHtml(r.posisi || '-')}</td>
                    <td>${statusBadge}</td>
                    <td>
                        <span class="fw-bold">${r.active_hd}</span> / ${r.total_hd} HD
                        ${unmatchedWarn}
                    </td>
                    <td>${renderSpeedBadge(r.avg_3h, r.status_3h, r.w3_progress)}</td>
                    <td>${renderSpeedBadge(r.avg_5h, r.status_5h, r.w5_progress)}</td>
                    <td>${avgShiftTxt}</td>
                    <td>${maxSpeedTxt}</td>
                    <td>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-view-pc-detail" data-index="${idx}">
                            <i class="fas fa-list-ul me-1"></i> Detail HD
                        </button>
                    </td>
                </tr>
            `;
        });

        $tbody.html(html);
    }

    // Open PC Detail Modal
    $(document).on('click', '.fleet-row-item, .btn-view-pc-detail', function(e) {
        e.stopPropagation();
        const idx = parseInt($(this).data('index'), 10);
        const pc = currentFleetRows[idx];
        if (!pc) return;

        $('#fleetDetailTitle').text(`Rincian HD — ${pc.pc_code} (${pc.posisi || '-'})`);
        $('#fleetDetailSubtitle').text(`Status: ${pc.status} | Aktif: ${pc.active_hd}/${pc.total_hd} HD | Avg 3J: ${pc.avg_3h ?? '-'} km/h | Avg 5J: ${pc.avg_5h ?? '-'} km/h`);

        let rowsHtml = '';
        if (!pc.hd_details || pc.hd_details.length === 0) {
            rowsHtml = '<tr><td colspan="9" class="text-center text-muted py-3">Belum ada HD dipetakan pada PC ini.</td></tr>';
        } else {
            pc.hd_details.forEach((hd, i) => {
                const matchBadge = hd.matched
                    ? '<span class="badge bg-success-subtle text-success-emphasis">Cocok DB</span>'
                    : '<span class="badge bg-danger-subtle text-danger-emphasis">Belum Cocok DB</span>';
                const dbName = hd.device_name
                    ? `<div class="fw-semibold">${escapeHtml(hd.device_name)}</div><div class="text-muted small">${escapeHtml(hd.device_id || '')}</div>`
                    : '<span class="text-muted">-</span>';

                rowsHtml += `
                    <tr>
                        <td>${i + 1}</td>
                        <td class="fw-bold">${escapeHtml(hd.hd_code)}</td>
                        <td>${dbName}</td>
                        <td>${matchBadge}</td>
                        <td>${renderSpeedBadge(hd.avg_3h, hd.status_3h, pc.w3_progress)}</td>
                        <td>${renderSpeedBadge(hd.avg_5h, hd.status_5h, pc.w5_progress)}</td>
                        <td class="fw-semibold">${hd.avg_shift !== null ? Number(hd.avg_shift).toFixed(1) + ' km/h' : '-'}</td>
                        <td class="fw-semibold text-danger">${hd.max_speed !== null ? Number(hd.max_speed).toFixed(1) + ' km/h' : '-'}</td>
                        <td>${Number(hd.records_shift || 0).toLocaleString()}</td>
                    </tr>
                `;
            });
        }

        $('#fleetDetailBody').html(rowsHtml);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('fleetDetailModal')).show();
    });

    // Fleet local filters
    $('#fleetStatusFilter, #fleetPositionFilter, #fleetColorFilter, #fleetColorWindowTarget').on('change', function() {
        loadFleetPerformance();
    });
    $('#fleetSearchInput').on('input', function() {
        clearTimeout(fleetDebounceTimer);
        fleetDebounceTimer = setTimeout(() => loadFleetPerformance(), 250);
    });

    // ---- Modal Settingan Fleet Management ----
    function showFleetFeedback(type, msg) {
        const $el = $('#fleetSettingFeedback');
        $el.removeClass('d-none alert-success alert-danger alert-warning').addClass('alert-' + type).html(msg);
    }

    const fleetMasterDevices = @json($fleetDevices ?? []);

    function parseCurrentHdCodeSet() {
        const raw = $('#fsHdCodes').val() || '';
        const parts = raw.split(/[,;\r\n\t\s]+/).map(s => s.trim().toUpperCase()).filter(Boolean);
        return new Set(parts);
    }

    function renderQuickPickUnits() {
        const pos = ($('#fsPosisi').val() || '').trim().toUpperCase();
        const ser = ($('#fsSeries').val() || '').trim().toUpperCase();
        const selectedSet = parseCurrentHdCodeSet();

        const filtered = fleetMasterDevices.filter(d => {
            const dName = (d.device_name || '').toUpperCase();
            const dLoc = (d.location || '').trim().toUpperCase();
            const dSer = (d.series || '').trim().toUpperCase();

            // Prioritaskan unit hauler (HD / DT / OHT) agar list bersih dan relevan
            const isHauler = dName.includes('-HD-') || dName.includes('-DT-') || dSer.includes('HD') || dSer.includes('OHT') || dSer.includes('VOLVO') || dSer.includes('HINO');
            if (!isHauler) return false;

            if (pos && dLoc !== pos && !dLoc.includes(pos)) return false;
            if (ser) {
                if (ser === 'VOLVO' || ser === 'DT VOLVO') {
                    if (!dSer.includes('VOLVO') && !dSer.includes('FMX')) return false;
                } else if (!dSer.includes(ser)) {
                    return false;
                }
            }
            return true;
        });

        $('#fsQuickPickCount').text(`${filtered.length} unit tersedia`);
        const $container = $('#fsQuickPickContainer');
        if (filtered.length === 0) {
            $container.html('<span class="small text-muted">Tidak ada unit hauler yang cocok dengan Posisi/Series ini. Anda tetap bisa mengetik nomor unit secara manual di atas.</span>');
            return;
        }

        let html = '';
        filtered.slice(0, 80).forEach(d => {
            const displayLabel = d.device_name || d.unit_code || d.device_id;
            const tokens = String(displayLabel).toUpperCase().split(/[-_\s]+/);
            const shortCode = tokens[tokens.length - 1] || displayLabel;
            const isSelected = selectedSet.has(shortCode) || selectedSet.has(String(displayLabel).toUpperCase());
            html += `<button type="button" class="quick-unit-chip ${isSelected ? 'selected' : ''}" data-code="${escapeHtml(shortCode)}" data-fullname="${escapeHtml(displayLabel)}" title="Klik untuk tambah/hapus ${escapeHtml(displayLabel)} (${escapeHtml(d.series || '-')})">${escapeHtml(displayLabel)}</button>`;
        });
        $container.html(html);
    }

    function resetFleetForm() {
        $('#fsId').val('');
        $('#fsPcCode').val('');
        $('#fsPosisi').val('');
        $('#fsSeries').val('');
        $('#fsStatus').val('AUTO');
        $('#fsHdCodes').val('');
        renderQuickPickUnits();
    }

    $('#fsPosisi, #fsSeries').on('change', renderQuickPickUnits);
    $('#fsHdCodes').on('input', renderQuickPickUnits);
    $(document).on('click', '.quick-unit-chip', function() {
        const shortCode = String($(this).data('code')).toUpperCase();
        const fullName = String($(this).data('fullname')).toUpperCase();
        const raw = $('#fsHdCodes').val() || '';
        let list = raw.split(/[,;\r\n\t]+/).map(s => s.trim()).filter(Boolean);
        const idx = list.findIndex(x => x.toUpperCase() === shortCode || x.toUpperCase() === fullName);
        if (idx >= 0) {
            list.splice(idx, 1);
        } else {
            list.push(shortCode);
        }
        $('#fsHdCodes').val(list.join(', '));
        renderQuickPickUnits();
    });

    async function loadModalFleetSettings() {
        const date = $('#filterDate').val();
        const shift = $('#filterShift').val();
        $('#modalSettingDateLabel').text(date);
        $('#modalSettingShiftLabel').text($('#filterShift option:selected').text());

        // Set default copy source date to yesterday
        if (!$('#copySourceDate').val()) {
            const d = new Date(date);
            d.setDate(d.getDate() - 1);
            $('#copySourceDate').val(d.toISOString().slice(0, 10));
        }

        $('#modalFleetListBody').html('<tr><td colspan="5" class="text-center text-muted py-3">Memuat daftar settingan...</td></tr>');
        try {
            const res = await fetch(`{{ route('frontend.speed-performance.fleet-settings.list') }}?date=${encodeURIComponent(date)}&shift=${encodeURIComponent(shift)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            currentModalSettings = json.data || [];

            if (currentModalSettings.length === 0) {
                $('#modalFleetListBody').html('<tr><td colspan="5" class="text-center text-muted py-3">Belum ada Settingan Fleet untuk tanggal & shift ini. Tambahkan lewat form di atas, salin dari hari sebelumnya, atau gunakan Import Massal.</td></tr>');
                return;
            }

            let html = '';
            currentModalSettings.forEach((item, idx) => {
                const unitBadges = (item.units || []).map(u => {
                    if (u.matched) {
                        return `<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle me-1 mb-1" title="DB: ${escapeHtml(u.device_name || u.device_id)}">${escapeHtml(u.hd_code)} &rarr; ${escapeHtml(u.device_name || u.device_id)}</span>`;
                    }
                    return `<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle me-1 mb-1" title="Tidak ditemukan di tabel devices">${escapeHtml(u.hd_code)} (unmatched)</span>`;
                }).join('');

                html += `
                    <tr>
                        <td class="fw-bold">${escapeHtml(item.pc_code)}</td>
                        <td>${escapeHtml(item.posisi || '-')}</td>
                        <td><span class="badge ${item.status === 'BD' ? 'bg-secondary' : (item.status === 'AUTO' ? 'bg-primary' : 'bg-success')}">${escapeHtml(item.status === 'AUTO' ? 'AUTO (Otomatis)' : item.status)}</span></td>
                        <td>${unitBadges || '<span class="text-muted small">-</span>'}</td>
                        <td>
                            <button type="button" class="btn btn-outline-primary btn-xs btn-sm py-0 px-2 btn-edit-fleet" data-idx="${idx}" title="Edit"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn btn-outline-danger btn-xs btn-sm py-0 px-2 btn-delete-fleet" data-id="${item.id}" data-pc="${escapeHtml(item.pc_code)}" title="Hapus"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            });
            $('#modalFleetListBody').html(html);
        } catch (e) {
            $('#modalFleetListBody').html('<tr><td colspan="5" class="text-center text-danger py-3">Gagal memuat daftar settingan.</td></tr>');
        }
    }

    $('#btnOpenFleetSettingModal').on('click', function() {
        resetFleetForm();
        $('#fleetSettingFeedback').addClass('d-none');
        loadModalFleetSettings();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('fleetSettingModal')).show();
    });

    $('#btnResetFleetForm').on('click', resetFleetForm);

    $(document).on('click', '.btn-edit-fleet', function() {
        const item = currentModalSettings[parseInt($(this).data('idx'), 10)];
        if (!item) return;
        $('#fsId').val(item.id);
        $('#fsPcCode').val(item.pc_code);
        const posVal = item.posisi || '';
        if (posVal && $(`#fsPosisi option[value="${posVal.replace(/"/g, '\\"')}"]`).length === 0) {
            $('#fsPosisi').append(`<option value="${escapeHtml(posVal)}">${escapeHtml(posVal)}</option>`);
        }
        $('#fsPosisi').val(posVal);
        $('#fsSeries').val('');
        $('#fsStatus').val(item.status || 'AUTO');
        $('#fsHdCodes').val(item.hd_codes_text || '');
        renderQuickPickUnits();
    });

    $('#fleetSettingForm').on('submit', async function(e) {
        e.preventDefault();
        const $btn = $('#btnSaveFleetSetting').prop('disabled', true);
        try {
            const res = await fetch(`{{ route('frontend.speed-performance.fleet-settings.save') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken()
                },
                body: JSON.stringify({
                    id: $('#fsId').val() || null,
                    fleet_date: $('#filterDate').val(),
                    shift: $('#filterShift').val(),
                    pc_code: $('#fsPcCode').val(),
                    posisi: $('#fsPosisi').val(),
                    status: $('#fsStatus').val(),
                    hd_codes: $('#fsHdCodes').val()
                })
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal menyimpan');

            let warnMsg = '';
            if (json.unmatched_codes && json.unmatched_codes.length > 0) {
                warnMsg = `<br><strong>Belum cocok di DB:</strong> ${escapeHtml(json.unmatched_codes.join(', '))}`;
            }
            showFleetFeedback('success', `${escapeHtml(json.message)}${warnMsg}`);
            resetFleetForm();
            await loadModalFleetSettings();
            loadFleetPerformance();
        } catch (err) {
            showFleetFeedback('danger', escapeHtml(err.message));
        } finally {
            $btn.prop('disabled', false);
        }
    });

    $(document).on('click', '.btn-delete-fleet', async function() {
        const id = $(this).data('id');
        const pc = $(this).data('pc');
        if (!confirm(`Hapus settingan fleet ${pc}?`)) return;
        try {
            const url = `{{ url('/speed-performance/fleet-settings') }}/${id}`;
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken()
                }
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal menghapus');
            showFleetFeedback('success', escapeHtml(json.message));
            await loadModalFleetSettings();
            loadFleetPerformance();
        } catch (err) {
            showFleetFeedback('danger', escapeHtml(err.message));
        }
    });

    $('#btnCopyFleetFromDate').on('click', async function() {
        const $btn = $(this).prop('disabled', true);
        try {
            const res = await fetch(`{{ route('frontend.speed-performance.fleet-settings.copy') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken()
                },
                body: JSON.stringify({
                    source_date: $('#copySourceDate').val(),
                    source_shift: $('#copySourceShift').val(),
                    target_date: $('#filterDate').val(),
                    target_shift: $('#filterShift').val()
                })
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal menyalin');
            showFleetFeedback('success', escapeHtml(json.message));
            await loadModalFleetSettings();
            loadFleetPerformance();
        } catch (err) {
            showFleetFeedback('warning', escapeHtml(err.message));
        } finally {
            $btn.prop('disabled', false);
        }
    });

    $('#btnRunBulkImport').on('click', async function() {
        const $btn = $(this).prop('disabled', true);
        try {
            const fd = new FormData();
            fd.append('fleet_date', $('#filterDate').val());
            fd.append('shift', $('#filterShift').val());
            fd.append('raw_text', $('#bulkImportText').val());
            const fileInput = document.getElementById('bulkImportFile');
            if (fileInput && fileInput.files && fileInput.files[0]) {
                fd.append('csv_file', fileInput.files[0]);
            }

            const res = await fetch(`{{ route('frontend.speed-performance.fleet-settings.import') }}`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken()
                },
                body: fd
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Import gagal');

            let extra = '';
            if (json.unmatched_codes && json.unmatched_codes.length > 0) {
                extra += `<br><strong>Belum cocok di DB:</strong> ${escapeHtml(json.unmatched_codes.join(', '))}`;
            }
            showFleetFeedback('success', `${escapeHtml(json.message)}${extra}`);
            $('#bulkImportText').val('');
            if (fileInput) fileInput.value = '';
            await loadModalFleetSettings();
            loadFleetPerformance();
        } catch (err) {
            showFleetFeedback('danger', escapeHtml(err.message));
        } finally {
            $btn.prop('disabled', false);
        }
    });

    // ---- Threshold Warna Modal ----
    $('#btnOpenThresholdModal').on('click', function() {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('thresholdModal')).show();
    });

    $('#thresholdForm').on('submit', async function(e) {
        e.preventDefault();
        try {
            const res = await fetch(`{{ route('frontend.speed-performance.fleet-thresholds.save') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken()
                },
                body: JSON.stringify({
                    good_min: $('#thGoodMin').val(),
                    warn_min: $('#thWarnMin').val()
                })
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal menyimpan threshold');

            bootstrap.Modal.getOrCreateInstance(document.getElementById('thresholdModal')).hide();
            loadFleetPerformance();
        } catch (err) {
            alert(err.message);
        }
    });

    // ---- Export Per PC ----
    $('#btnExportFleet').on('click', function() {
        $('#exportLoading').css('display', 'flex');
        const form = $('<form>', {
            action: "{{ route('frontend.speed-performance.fleet-export') }}",
            method: 'POST'
        });
        const customDeviceIds = getFleetSidebarDeviceIdsParam();
        const sidebarSearchVal = $('#deviceSearch').val() ? $('#deviceSearch').val().trim() : '';
        const fleetSearchVal = $('#fleetSearchInput').val() ? $('#fleetSearchInput').val().trim() : '';
        const fields = {
            _token: csrfToken(),
            date: $('#filterDate').val(),
            shift: $('#filterShift').val(),
            fleet_status: $('#fleetStatusFilter').val(),
            posisi: $('#fleetPositionFilter').val(),
            location: $('#locationFilter').val(),
            series: $('#seriesFilter').val(),
            device_ids: customDeviceIds.length > 0 ? customDeviceIds.join(',') : '',
            color: $('#fleetColorFilter').val(),
            color_window: $('#fleetColorWindowTarget').val(),
            search: fleetSearchVal || sidebarSearchVal
        };
        $.each(fields, function(k, v) {
            $('<input>').attr({ type: 'hidden', name: k, value: v || '' }).appendTo(form);
        });
        form.appendTo('body').submit();
        setTimeout(() => {
            $('#exportLoading').hide();
            form.remove();
        }, 1800);
    });

    // Initial load: only active tab (Per PC / Fleet) runs so there is zero double computation
    loadFleetPerformance();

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

    // ---- Sidebar Filter Logic (Location, Series & Device Search) ----
    function filterTree() {
        let location = $('#locationFilter').val();
        let series = $('#seriesFilter').val();
        let deviceSearch = $('#deviceSearch').val() ? $('#deviceSearch').val().toLowerCase().trim() : '';

        // Jika semua filter kosong → tampilkan SEMUA
        if (!location && !series && !deviceSearch) {
            $('.tree-child').attr('style', 'display: flex !important').css({ 'background-color': '', 'padding': '', 'border-radius': '', 'margin': '' });
            $('.tree-item').attr('style', 'display: list-item !important');
            $('.tree-parent').attr('style', 'display: flex !important');
            
            // Reset children containers
            $('.tree-view > .tree-item > .tree-children > .tree-item > .tree-children').each(function() {
                let $children = $(this);
                let $parent = $children.prev('.tree-parent');
                if ($parent.hasClass('open')) {
                    $children.css('display', 'block');
                } else {
                    $children.css('display', '');
                }
            });
            
            // Reset group counters
            $('.tree-view > .tree-item > .tree-children > .tree-item').each(function() {
                let $groupItem = $(this);
                let total = $groupItem.find('> .tree-children > .tree-child').length;
                let $counter = $groupItem.find('> .tree-parent .group-count');
                $counter.html(`(${total}|<span style="color: #16a34a; font-weight: 700;">${total}</span>)`);
            });
            
            // Update master counter
            let totalDevices = $('.tree-child').length;
            let $masterCounter = $('.tree-view > .tree-item > .tree-parent .group-count').eq(0);
            $masterCounter.html(`(${totalDevices}|<span style="color: #16a34a; font-weight: 700;">${totalDevices}</span>)`);
            
            return;
        }

        let totalMatches = 0;
        let normQuery = deviceSearch ? deviceSearch.replace(/[\s\.-]/g, '') : '';
        
        // Show/hide devices based on matching filter
        $('.tree-child').each(function() {
            let $treeChild = $(this);
            let deviceName = ($treeChild.data('device-name') || $treeChild.find('span').text()).toLowerCase();
            let deviceId = ($treeChild.data('device-id') || '').toString().toLowerCase();
            let normDevName = deviceName.replace(/[\s\.-]/g, '');
            let normDevId = deviceId.replace(/[\s\.-]/g, '');
            let deviceLocation = $treeChild.data('location') || '';
            let deviceSeries = $treeChild.data('series') || '';
            let shouldShow = true;

            // Check device search match (name or id)
            if (deviceSearch) {
                let nameOrIdMatches = deviceName.includes(deviceSearch) || deviceId.includes(deviceSearch) || normDevName.includes(normQuery) || normDevId.includes(normQuery);
                if (!nameOrIdMatches) {
                    shouldShow = false;
                }
            }
            
            // Check location match
            if (location && shouldShow) {
                let normLoc = location.trim().toUpperCase().replace(/[\s\.-]/g, '');
                let normDevLoc = deviceLocation.trim().toUpperCase().replace(/[\s\.-]/g, '');
                if (normDevLoc !== normLoc && !normDevLoc.includes(normLoc)) {
                    shouldShow = false;
                }
            }
            
            // Check series match  
            if (series && shouldShow) {
                let normalizedSelected = series.trim().toUpperCase().replace(/[\s\.-]/g, '');
                let normalizedDevice = deviceSeries.trim().toUpperCase().replace(/[\s\.-]/g, '');
                
                if (normalizedSelected === 'VOLVO' || normalizedSelected === 'DTVOLVO') {
                    if (!normalizedDevice.includes('VOLVO')) {
                        shouldShow = false;
                    }
                } else {
                    if (normalizedDevice !== normalizedSelected && !normalizedDevice.includes(normalizedSelected)) {
                        shouldShow = false;
                    }
                }
            }
            
            if (shouldShow) {
                $treeChild.attr('style', 'display: flex !important');
                if (deviceSearch) {
                    $treeChild.css({ 'background-color': '#dbeafe', 'padding': '8px 12px', 'border-radius': '6px', 'margin': '2px 0' });
                } else {
                    $treeChild.css({ 'background-color': '', 'padding': '', 'border-radius': '', 'margin': '' });
                }
                totalMatches++;
            } else {
                $treeChild.attr('style', 'display: none !important');
            }
        });
        
        // Hide/show groups based on visible devices
        let visibleGroups = 0;
        $('.tree-view > .tree-item > .tree-children > .tree-item').each(function() {
            let $groupItem = $(this);
            let $groupParent = $groupItem.find('> .tree-parent');
            let $groupChildren = $groupItem.find('> .tree-children');
            let $devices = $groupChildren.find('> .tree-child');
            let visibleCount = 0;
            
            $devices.each(function() {
                let style = $(this).attr('style') || '';
                if (style.includes('display: flex')) {
                    visibleCount++;
                }
            });
            
            if (visibleCount > 0) {
                $groupItem.attr('style', 'display: list-item !important');
                $groupParent.attr('style', 'display: flex !important');
                
                // Auto-expand groups when searching
                if (deviceSearch) {
                    $groupParent.addClass('open');
                    $groupChildren.attr('style', 'display: block !important');
                } else {
                    if ($groupParent.hasClass('open')) {
                        $groupChildren.attr('style', 'display: block !important');
                    } else {
                        $groupChildren.css('display', '');
                    }
                }
                
                // Update group counter
                let $counter = $groupParent.find('.group-count');
                $counter.html(`(${visibleCount}|<span style="color: #16a34a; font-weight: 700;">${visibleCount}</span>)`);
                
                visibleGroups++;
            } else {
                $groupItem.attr('style', 'display: none !important');
                $groupParent.removeClass('open');
                $groupChildren.attr('style', 'display: none !important');
            }
        });

        // Expand ALL GPE parent when searching
        let $masterParent = $('.tree-view > .tree-item').eq(0);
        if (deviceSearch && totalMatches > 0) {
            $masterParent.attr('style', 'display: list-item !important');
            $masterParent.find('> .tree-parent').addClass('open');
            $masterParent.find('> .tree-children').attr('style', 'display: block !important');
        }
        
        // Update master ALL GPE counter
        let $masterCounter = $('.tree-view > .tree-item > .tree-parent .group-count').eq(0);
        $masterCounter.html(`(${totalMatches}|<span style="color: #16a34a; font-weight: 700;">${totalMatches}</span>)`);
    }

    $('#locationFilter, #seriesFilter').on('change', function() {
        // Close all sub-groups (collapse them) when filter changes
        $('.tree-view > .tree-item > .tree-children > .tree-item > .tree-parent').removeClass('open');
        $('.tree-view > .tree-item > .tree-children > .tree-item > .tree-children').slideUp(200);
        
        filterTree();
        triggerReload(); // trigger table reload for server-side
    });

    $('#deviceSearch').on('input', function() {
        filterTree();
        triggerReload();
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
        'op_malam': [18,19,20,21,22,23],
        'op_dini_hari': [0,1,2,3,4,5,6],
        'op_pagi': [7,8,9,10,11],
        'op_siang': [12,13,14,15,16,17]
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

    // ---- Export ----
    function doExport(exportType) {
        $('#exportLoading').css('display', 'flex');
        
        let formData = {
            _token: '{{ csrf_token() }}',
            export_type: exportType,
            location: $('#locationFilter').val(),
            series: $('#seriesFilter').val(),
            date: $('#filterDate').val(),
            shift: $('#filterShift').val(),
            hour: $('#filterHour').val(),
            search_keyword: (table && table.search) ? table.search() : ''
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
});
</script>
@endsection
