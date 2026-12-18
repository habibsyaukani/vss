@extends('frontend.layouts.app')

@section('title', 'Fleet Tracking & Ritasi Produksi — G-VAMS')

@section('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<style>
    :root {
        --gv-slate: #0F172A;
        --gv-blue: #2563EB;
        --gv-emerald: #059669;
        --gv-danger: #E11D48;
        --gv-warn: #D97706;
        --gv-muted: #475569;
    }

    .ft-header-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    .ft-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ft-title-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(37, 99, 235, 0.1);
        color: var(--gv-blue);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .ft-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }
    @media (max-width: 1200px) {
        .ft-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .ft-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    .ft-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        border-left: 4px solid var(--gv-slate);
        box-shadow: 0 2px 4px rgba(15, 23, 42, 0.03);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .ft-kpi-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(15, 23, 42, 0.06);
    }
    .ft-kpi-card.kpi-blue { border-left-color: var(--gv-blue); }
    .ft-kpi-card.kpi-emerald { border-left-color: var(--gv-emerald); }
    .ft-kpi-card.kpi-warn { border-left-color: var(--gv-warn); }
    .ft-kpi-card.kpi-slate { border-left-color: var(--gv-slate); }
    .ft-kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .ft-kpi-value {
        font-size: 24px;
        font-weight: 800;
        color: var(--gv-slate);
        line-height: 1.15;
    }
    .ft-kpi-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 4px;
    }

    .ft-panel-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .ft-panel-header {
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .ft-map-wrap {
        position: relative;
        width: 100%;
        height: 540px;
        background: #0f172a;
    }
    #fleetMap {
        width: 100%;
        height: 100%;
        z-index: 1;
    }
    .ft-map-coords {
        position: absolute;
        left: 12px;
        bottom: 12px;
        z-index: 800;
        background: rgba(15, 23, 42, 0.88);
        color: #f8fafc;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11.5px;
        padding: 5px 10px;
        border-radius: 6px;
        border: 1px solid rgba(255, 255, 255, 0.16);
        pointer-events: none;
    }
    .ft-focus-banner {
        position: absolute;
        top: 12px;
        left: 52px;
        right: 12px;
        z-index: 800;
        background: rgba(15, 23, 42, 0.92);
        color: #ffffff;
        border-radius: 8px;
        padding: 8px 12px;
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border: 1px solid rgba(59, 130, 246, 0.5);
        font-size: 12px;
    }

    .ft-right-stack {
        display: flex;
        flex-direction: column;
        gap: 14px;
        height: 100%;
    }
    .ft-live-feed-list {
        max-height: 205px;
        overflow-y: auto;
    }
    .ft-feed-item {
        padding: 8px 12px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 12px;
        cursor: pointer;
        transition: background 0.12s ease;
    }
    .ft-feed-item:hover {
        background: #f8fafc;
    }

    .phase-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .phase-LOADING   { background: #dbeafe; color: #1d4ed8; }
    .phase-HAULING   { background: #dcfce7; color: #15803d; }
    .phase-DUMPING   { background: #ffedd5; color: #c2410c; }
    .phase-RETURNING { background: #e0f2fe; color: #0369a1; }
    .phase-IDLE      { background: #f1f5f9; color: #475569; }

    .ft-od-wrap {
        max-height: 170px;
        overflow-y: auto;
    }
    .ft-chart-wrap {
        height: 165px;
        padding: 8px 12px 10px;
        position: relative;
    }

    .ft-hauler-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 2px 7px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.12s ease;
        text-decoration: none;
    }
    .ft-hauler-pill:hover {
        background: #dbeafe;
        border-color: #2563EB;
        color: #1d4ed8;
    }
    .ft-hauler-pill .rit-count {
        background: #0F172A;
        color: #ffffff;
        border-radius: 4px;
        padding: 0 5px;
        font-size: 10px;
        font-weight: 700;
    }

    .ft-area-kop-row td {
        padding: 9px 14px !important;
        border-top: 2px solid #cbd5e1 !important;
        border-bottom: 1px solid #cbd5e1 !important;
    }

    .ft-board-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
        gap: 14px;
        padding: 16px;
    }
    .ft-fleet-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .leaflet-exca-badge {
        background: #0F172A;
        color: #ffffff;
        border: 2px solid #f59e0b;
        border-radius: 6px;
        padding: 2px 7px;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(0,0,0,0.45);
    }
    .leaflet-unit-wrap {
        position: relative;
        width: 34px;
        height: 34px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .leaflet-unit-arrow {
        width: 26px;
        height: 26px;
        border-radius: 999px;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.55);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.25s linear;
    }
    .leaflet-unit-label {
        position: absolute;
        top: -13px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(15, 23, 42, 0.92);
        color: #ffffff;
        font-size: 9px;
        font-weight: 800;
        padding: 0 4px;
        border-radius: 3px;
        white-space: nowrap;
        pointer-events: none;
        border: 1px solid rgba(255,255,255,0.28);
    }

    .ft-sidebar-box {
        padding: 14px 16px;
        color: #e2e8f0;
        font-size: 12px;
    }
    .ft-sidebar-heading {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #94a3b8;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .ft-zone-pill {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 5px 8px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.06);
        margin-bottom: 5px;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .ft-zone-pill:hover {
        background: rgba(37, 99, 235, 0.35);
    }

    .ft-toast-container {
        position: fixed;
        right: 18px;
        bottom: 18px;
        z-index: 2000;
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-width: 360px;
    }
</style>
@endsection

@section('sidebar')
<div class="ft-sidebar-box">
    <div class="ft-sidebar-heading"><i class="fas fa-shield-alt me-1"></i> Akses Area</div>
    <div class="mb-3">
        @if($canManageAllMcc ?? false)
            <span class="badge bg-primary w-100 py-2 text-start px-2">
                <i class="fas fa-layer-group me-1"></i> Admin / Fleet Manager (Semua Pit)
            </span>
        @else
            <span class="badge bg-info text-dark w-100 py-2 text-start px-2">
                <i class="fas fa-lock me-1"></i> {{ $currentMccLabel ?? 'Tim MCC' }}
            </span>
        @endif
    </div>

    <div class="ft-sidebar-heading"><i class="fas fa-dumpster me-1"></i> Disposal Referensi</div>
    @foreach(($referenceZones['disposal_zones'] ?? []) as $wdKey => $wd)
        <div class="ft-zone-pill btn-jump-zone" data-lat="{{ $wd['lat'] }}" data-lng="{{ $wd['lng'] }}" data-label="{{ $wd['label'] }}">
            <span class="fw-semibold">{{ $wd['label'] }}</span>
            <span class="badge bg-warning text-dark">150m</span>
        </div>
    @endforeach

    <div class="ft-sidebar-heading mt-3"><i class="fas fa-digging me-1"></i> Front / Loading Pit Selatan</div>
    @foreach(($referenceZones['front_zones'] ?? []) as $fKey => $fZone)
        <div class="ft-zone-pill btn-jump-zone" data-lat="{{ $fZone['lat'] }}" data-lng="{{ $fZone['lng'] }}" data-label="{{ $fKey }} (Tujuan {{ $fZone['default_disposal'] }})">
            <span>{{ $fKey }}</span>
            <span class="text-info small">{{ $fZone['default_disposal'] }}</span>
        </div>
    @endforeach
</div>
@endsection

@section('content')
<div class="page-fade">
    <!-- Top Header & Controls -->
    <div class="ft-header-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="ft-title-wrap">
                <div class="ft-title-icon"><i class="fas fa-map-marked-alt"></i></div>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h4 class="fw-bold mb-0 text-dark">Fleet Tracking &amp; Ritasi Produksi</h4>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="fas fa-satellite-dish me-1"></i> Live GPS Tracking Aktif
                        </span>
                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle" id="ftSyncBadge" style="display:none;">
                            <i class="fas fa-spinner fa-spin me-1"></i> Sinkronisasi latar belakang...
                        </span>
                        @if(!($canManageAllMcc ?? false) && !empty($currentMccLabel))
                            <span class="badge bg-primary">{{ $currentMccLabel }}</span>
                        @endif
                    </div>
                    <div class="text-muted small">
                        Pit Area &bull; Kec. Kaubun, Kab. Kutai Timur (WITA) &bull;
                        Pembaruan: <strong id="ftUpdatedAt">-</strong>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <input type="date" id="ftFilterDate" class="form-control form-control-sm" style="width: 145px;" value="{{ $defaultDate }}">
                <select id="ftFilterShift" class="form-select form-select-sm fw-semibold" style="width: 195px;">
                    <option value="1" {{ ($defaultShift ?? '1') === '1' ? 'selected' : '' }}>Shift 1 (07:00 - 19:00)</option>
                    <option value="2" {{ ($defaultShift ?? '1') === '2' ? 'selected' : '' }}>Shift 2 (19:00 - 07:00)</option>
                </select>
                @if($canManageAllMcc ?? false)
                    <select id="ftMccAreaFilter" class="form-select form-select-sm fw-semibold" style="width: 170px;">
                        <option value="">Semua Area MCC</option>
                        @foreach(($mccAreaOptions ?? []) as $areaKey => $areaLabel)
                            <option value="{{ $areaKey }}">{{ $areaLabel }}</option>
                        @endforeach
                    </select>
                @endif
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnFtRefresh">
                    <i class="fas fa-sync-alt me-1"></i> Refresh
                </button>
                <button type="button" class="btn btn-dark btn-sm fw-semibold" id="btnOpenMinePlanModal">
                    <i class="fas fa-map me-1"></i> Update Map PDF
                </button>
            </div>
        </div>
    </div>

    <!-- Empty Settingan Notice (decoupled background tracking reminder) -->
    <div class="alert alert-warning border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" id="ftEmptySettingNotice" style="display: none !important; border-radius: 10px;">
        <div class="small">
            <i class="fas fa-info-circle me-1"></i>
            <strong>Belum ada Settingan Fleet untuk tanggal &amp; shift ini.</strong>
            Mesin latar belakang tetap mencatat ritasi per unit (<strong id="ftBackgroundRitCount">0</strong> rit SAH terdeteksi). Begitu Settingan Fleet di-upload di menu <strong>Speed Performance &rarr; Per PC</strong>, seluruh ritasi langsung tampil otomatis.
        </div>
    </div>

    <!-- 5 KPI Cards -->
    <div class="ft-kpi-grid">
        <div class="ft-kpi-card kpi-blue">
            <div class="ft-kpi-label">Total Ritase Sah</div>
            <div class="ft-kpi-value text-primary" id="kpiTotalRit">0</div>
            <div class="ft-kpi-sub" id="kpiShiftSub">Shift 1</div>
        </div>
        <div class="ft-kpi-card kpi-emerald">
            <div class="ft-kpi-label">Estimasi Volume (BCM)</div>
            <div class="ft-kpi-value text-success" id="kpiTotalBcm">0</div>
            <div class="ft-kpi-sub">Sesuai kapasitas vessel unit</div>
        </div>
        <div class="ft-kpi-card kpi-warn">
            <div class="ft-kpi-label">Avg Cycle Time</div>
            <div class="ft-kpi-value" style="color: #d97706;" id="kpiAvgCycle">0.0</div>
            <div class="ft-kpi-sub">Menit / ritase sah</div>
        </div>
        <div class="ft-kpi-card kpi-slate">
            <div class="ft-kpi-label">Rata-Rata Jarak</div>
            <div class="ft-kpi-value" id="kpiAvgDist">0.00</div>
            <div class="ft-kpi-sub">Km hauling per siklus</div>
        </div>
        <div class="ft-kpi-card kpi-slate">
            <div class="ft-kpi-label">Status Armada</div>
            <div class="ft-kpi-value" style="font-size: 20px;" id="kpiFleetStatus">0 EX / 0 HD / 0 BD</div>
            <div class="ft-kpi-sub" id="kpiActiveHaulers">0 unit aktif terlacak GPS</div>
        </div>
    </div>

    <!-- Split Layout: 8 Col Map + 4 Col Real-Time Panel -->
    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="ft-panel-card h-100">
                <div class="ft-panel-header">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-bold small text-dark"><i class="fas fa-layer-group text-primary me-1"></i> Peta Tambang &amp; Live Tracking</span>
                        <span class="badge bg-light text-dark border" id="minePlanSelatanBadge">Selatan: -</span>
                        <span class="badge bg-light text-dark border" id="minePlanUtaraBadge">Utara: -</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-check form-switch mb-0 small">
                            <input class="form-check-input" type="checkbox" id="togglePdfLayer" checked>
                            <label class="form-check-label fw-semibold" for="togglePdfLayer">Layer PDF</label>
                        </div>
                        <div class="d-flex align-items-center gap-1 small">
                            <span class="text-muted">Opasitas:</span>
                            <input type="range" id="pdfOpacitySlider" min="0.10" max="1.00" step="0.05" value="0.90" style="width: 82px;">
                        </div>
                        <button type="button" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold" id="btnToggleLive" data-live="1">
                            <i class="fas fa-play-circle me-1"></i> Live: Aktif
                        </button>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-warning py-0 px-2 fw-semibold text-dark" id="btnFocusSelatan" title="Fokus ke Area Pit Selatan">
                                &#127919; Selatan
                            </button>
                            <button type="button" class="btn btn-outline-warning py-0 px-2 fw-semibold text-dark" id="btnFocusUtara" title="Fokus ke Area Pit Utara">
                                &#127919; Utara
                            </button>
                        </div>
                    </div>
                </div>
                <div class="ft-map-wrap">
                    <div id="fleetMap"></div>
                    <div class="ft-focus-banner" id="fleetFocusBanner">
                        <div id="fleetFocusBannerText">-</div>
                        <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" id="btnClearFleetFocus">Tutup Fokus</button>
                    </div>
                    <div class="ft-map-coords" id="mapCursorCoords">Lat: 1.038295, Lng: 117.689613</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ft-right-stack">
                <!-- Live Vehicle Feed -->
                <div class="ft-panel-card">
                    <div class="ft-panel-header">
                        <span class="fw-bold small text-dark"><i class="fas fa-truck-moving text-success me-1"></i> Pergerakan Unit Aktif</span>
                        <span class="badge bg-primary" id="movingVehiclesCount">0 unit</span>
                    </div>
                    <div class="px-2 py-1 bg-light border-bottom d-flex flex-wrap gap-1 justify-content-between" id="livePhaseSummaryBar" style="font-size: 10.5px;"></div>
                    <div class="ft-live-feed-list" id="liveVehiclesFeed">
                        <div class="text-center text-muted small py-3">Memuat status unit GPS...</div>
                    </div>
                </div>

                <!-- OD Matrix -->
                <div class="ft-panel-card">
                    <div class="ft-panel-header">
                        <span class="fw-bold small text-dark"><i class="fas fa-route text-primary me-1"></i> Matriks Produksi Asal &rarr; Tujuan</span>
                    </div>
                    <div class="ft-od-wrap">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Front</th>
                                    <th>Disposal</th>
                                    <th class="text-end">Rit</th>
                                    <th class="text-end">Est. BCM</th>
                                </tr>
                            </thead>
                            <tbody id="odMatrixBody">
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada ritasi</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Hourly Chart -->
                <div class="ft-panel-card">
                    <div class="ft-panel-header">
                        <span class="fw-bold small text-dark"><i class="fas fa-chart-bar text-primary me-1"></i> Grafik Ritase Per Jam</span>
                    </div>
                    <div class="ft-chart-wrap">
                        <canvas id="hourlyRitasiChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Detail Section (Dual-View Toggle + Slice Pagination) -->
    <div class="ft-panel-card">
        <div class="ft-panel-header">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <input type="text" id="ftSearchInput" class="form-control form-control-sm" style="width: 215px;" placeholder="Cari EXCA / Front / No HD...">
                <select id="ftPosisiFilter" class="form-select form-select-sm" style="width: 165px;">
                    <option value="">Semua Lokasi Front</option>
                </select>
                <select id="ftStatusFilter" class="form-select form-select-sm" style="width: 135px;">
                    <option value="ALL">Status: ALL</option>
                    <option value="RFU">RFU</option>
                    <option value="BD">BD</option>
                </select>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnFtResetFilters">Reset</button>
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-primary fw-semibold" id="btnViewTable"><i class="fas fa-table me-1"></i> Tabel Detail</button>
                <button type="button" class="btn btn-outline-primary fw-semibold" id="btnViewBoard"><i class="fas fa-th-large me-1"></i> Papan Armada</button>
            </div>
        </div>

        <div id="ftDetailTableWrap" class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width: 42px;">#</th>
                        <th style="min-width: 130px;">EXCA / PC</th>
                        <th>FRONT &amp; TUJUAN</th>
                        <th style="width: 85px;">STATUS</th>
                        <th style="min-width: 260px;">HAULER &amp; RITASE</th>
                        <th class="text-end">RIT SAH</th>
                        <th class="text-end">EST. BCM</th>
                        <th class="text-end">CYCLE (MNT)</th>
                        <th class="text-end">JARAK (KM)</th>
                        <th class="text-end" style="width: 170px;">AKSI</th>
                    </tr>
                </thead>
                <tbody id="ftFleetTableBody">
                    <tr><td colspan="10" class="text-center text-muted py-4">Memuat data Fleet Tracking...</td></tr>
                </tbody>
            </table>
        </div>

        <div id="ftBoardViewWrap" style="display: none;">
            <div class="ft-board-grid" id="ftBoardGrid"></div>
        </div>

        <div class="px-3 py-2 bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted">Tampilkan</span>
                <select id="ftPageSize" class="form-select form-select-sm" style="width: 78px;">
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                    <option value="300">300</option>
                    <option value="500">500</option>
                </select>
                <span class="text-muted" id="ftPageInfo">Menampilkan 0–0 dari 0 fleet</span>
            </div>
            <div class="d-flex gap-1" id="ftPageControls"></div>
        </div>
    </div>
</div>

<!-- Modal 1: Drill-Down Log Rit -->
<div class="modal fade" id="tripLogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="tripLogModalTitle">Log Ritasi</h5>
                    <div class="small text-muted" id="tripLogModalSub">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>UNIT</th>
                                <th>FRONT</th>
                                <th>DISPOSAL</th>
                                <th>MULAI LOADING</th>
                                <th>SELESAI LOADING</th>
                                <th>DUMPING / SAH</th>
                                <th class="text-end">JARAK (KM)</th>
                                <th class="text-end">CYCLE (MNT)</th>
                                <th class="text-end">AVG SPEED</th>
                                <th class="text-end">BCM</th>
                                <th class="text-center">STATUS</th>
                            </tr>
                        </thead>
                        <tbody id="tripLogBody">
                            <tr><td colspan="12" class="text-center text-muted py-4">Memuat log ritasi...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Update Map PDF / Gambar Mine Plan (Pit Selatan & Pit Utara) -->
<div class="modal fade" id="minePlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-map text-primary me-1"></i> Update Map PDF / Mine Plan (Selatan &amp; Utara)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 px-3 small mb-3">
                    <i class="fas fa-bolt me-1"></i> File PDF otomatis dikonversi ringan sekali saat upload agar semua user langsung menampilkan layer peta secara instan tanpa loading lama.
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <div class="border rounded p-2 bg-light small">
                            <div class="fw-bold text-success mb-1"><i class="fas fa-layer-group me-1"></i> Layer Pit Selatan Aktif</div>
                            <div class="text-muted" id="modalPlanSelatanStatus">Belum diunggah</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-2 bg-light small">
                            <div class="fw-bold text-primary mb-1"><i class="fas fa-layer-group me-1"></i> Layer Pit Utara Aktif</div>
                            <div class="text-muted" id="modalPlanUtaraStatus">Belum diunggah</div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">1. Pilih Area Peta</label>
                        <select id="minePlanAreaInput" class="form-select form-select-sm fw-semibold">
                            <option value="SELATAN">Pit Selatan (SELATAN &amp; JO SELATAN)</option>
                            <option value="UTARA">Pit Utara (UTARA)</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">2. Pilih File Peta (.pdf, .png, .jpg, .jpeg)</label>
                        <input type="file" id="minePlanFileInput" class="form-control form-control-sm" accept=".pdf,.png,.jpg,.jpeg">
                    </div>
                </div>

                <div class="border rounded p-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-dark">Batas Koordinat Overlay (Lat / Lng WGS84)</span>
                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="btnAutoFillAreaBounds">
                            <i class="fas fa-crosshairs me-1"></i> Auto-Isi dari GPS Pit
                        </button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-0">SW Lat (Selatan)</label>
                            <input type="number" step="0.000001" id="boundsSwLat" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-0">SW Lng (Barat)</label>
                            <input type="number" step="0.000001" id="boundsSwLng" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-0">NE Lat (Utara)</label>
                            <input type="number" step="0.000001" id="boundsNeLat" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-0">NE Lng (Timur)</label>
                            <input type="number" step="0.000001" id="boundsNeLng" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <span class="small text-muted me-auto" id="minePlanUploadProgress"></span>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnUploadMinePlan">
                    <i class="fas fa-upload me-1"></i> Upload &amp; Terapkan Peta
                </button>
            </div>
        </div>
    </div>
</div>

<div class="ft-toast-container" id="ftToastContainer"></div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
<script>
$(document).ready(function() {
    const CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
    const CAN_MANAGE_ALL_MCC = @json($canManageAllMcc ?? false);
    const USER_MCC_AREA = @json($currentMccArea ?? null);
    const MCC_AREA_LABELS = @json($mccAreaOptions ?? ['UTARA' => 'MCC Utara', 'SELATAN' => 'MCC Selatan', 'JO SELATAN' => 'MCC JO Selatan']);
    const DEFAULT_REF_ZONES = @json($referenceZones ?? []);

    if (typeof pdfjsLib !== 'undefined') {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
    }

    const UTARA_DEFAULT_BOUNDS = [[1.064500, 117.671560], [1.116000, 117.715000]];
    const SELATAN_DEFAULT_BOUNDS = DEFAULT_REF_ZONES.map_bounds || [[1.012388, 117.671560], [1.064203, 117.707667]];

    let mapInstance = null;
    let pdfOverlayLayers = { SELATAN: null, UTARA: null };
    let boundsRectLayers = { SELATAN: null, UTARA: null };
    let loadedPlanIds = { SELATAN: null, UTARA: null };
    let activeBoundsFocus = { SELATAN: SELATAN_DEFAULT_BOUNDS, UTARA: UTARA_DEFAULT_BOUNDS };

    let clusterLayerGroup = null;
    let routeLayerGroup = null;
    let trailLayerGroup = null;
    let vehicleLayerGroup = null;
    let vehicleAnimMap = new Map();
    let animFrameId = null;
    let hourlyChartInstance = null;

    let dashboardCache = null;
    let focusedExcaCode = null;
    let currentViewMode = 'table';
    let currentPage = 1;
    let pageSize = 50;
    let liveEnabled = true;
    let liveTimer = null;
    let livePosTimer = null;
    let syncFollowupTimer = null;
    let filterDebounce = null;
    let initialFocusApplied = false;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showToast(message, type = 'info') {
        const bgMap = {
            success: 'bg-success text-white',
            danger: 'bg-danger text-white',
            warning: 'bg-warning text-dark',
            info: 'bg-dark text-white'
        };
        const cls = bgMap[type] || bgMap.info;
        const id = 'toast_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        const html = `
            <div id="${id}" class="toast align-items-center ${cls} border-0 shadow" role="alert">
                <div class="d-flex">
                    <div class="toast-body small fw-semibold">${escapeHtml(message)}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>`;
        $('#ftToastContainer').append(html);
        const el = document.getElementById(id);
        const toast = new bootstrap.Toast(el, { delay: 3800 });
        toast.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    }

    function getSelectedMccArea() {
        return CAN_MANAGE_ALL_MCC ? ($('#ftMccAreaFilter').val() || '') : (USER_MCC_AREA || '');
    }

    function getAreaVisual(areaCode) {
        const k = String(areaCode || 'UMUM').toUpperCase();
        if (k === 'UTARA') return { label: MCC_AREA_LABELS['UTARA'] || 'MCC Utara', bg: '#eff6ff', border: '#2563EB', badge: 'bg-primary text-white' };
        if (k === 'SELATAN') return { label: MCC_AREA_LABELS['SELATAN'] || 'MCC Selatan', bg: '#ecfdf5', border: '#059669', badge: 'bg-success text-white' };
        if (k === 'JO SELATAN') return { label: MCC_AREA_LABELS['JO SELATAN'] || 'MCC JO Selatan', bg: '#fffbeb', border: '#D97706', badge: 'bg-warning text-dark' };
        return { label: 'Data Lama (Umum)', bg: '#f1f5f9', border: '#475569', badge: 'bg-secondary text-white' };
    }

    function focusMapBounds(boundsArr) {
        if (!mapInstance) return;
        const b = L.latLngBounds(boundsArr || DEFAULT_REF_ZONES.map_bounds || [[1.012388, 117.671560], [1.064203, 117.707667]]);
        mapInstance.invalidateSize();
        mapInstance.fitBounds(b, { padding: [24, 24], maxZoom: 16 });
    }

    function initMap() {
        const initCenter = DEFAULT_REF_ZONES.map_center || [1.038295, 117.689613];
        mapInstance = L.map('fleetMap', {
            center: initCenter,
            zoom: 14,
            minZoom: 11,
            maxZoom: 19,
            zoomSnap: 0.5
        });

        // Pane ordering per spec
        mapInstance.getPane('tilePane').style.zIndex = 200;
        const pdfPane = mapInstance.createPane('pdfMinePlanPane');
        pdfPane.style.zIndex = 350;
        pdfPane.style.pointerEvents = 'none';
        mapInstance.getPane('overlayPane').style.zIndex = 400;
        mapInstance.getPane('markerPane').style.zIndex = 600;

        const esriSatellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxNativeZoom: 17,
            maxZoom: 19,
            attribution: 'Esri World Imagery'
        }).addTo(mapInstance);

        const osmMap = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxNativeZoom: 19,
            maxZoom: 19,
            attribution: 'OpenStreetMap'
        });

        L.control.layers({ 'Satelit Esri': esriSatellite, 'Peta Jalan (OSM)': osmMap }, {}, { position: 'topright' }).addTo(mapInstance);

        clusterLayerGroup = L.layerGroup().addTo(mapInstance);
        routeLayerGroup = L.layerGroup().addTo(mapInstance);
        trailLayerGroup = L.layerGroup().addTo(mapInstance);
        vehicleLayerGroup = L.layerGroup().addTo(mapInstance);

        boundsRectLayers.SELATAN = L.rectangle(SELATAN_DEFAULT_BOUNDS, {
            color: '#f59e0b',
            weight: 2,
            dashArray: '6, 6',
            fill: false,
            interactive: false
        }).addTo(mapInstance);

        boundsRectLayers.UTARA = L.rectangle(UTARA_DEFAULT_BOUNDS, {
            color: '#3b82f6',
            weight: 2,
            dashArray: '6, 6',
            fill: false,
            interactive: false
        });

        mapInstance.on('mousemove', function(e) {
            $('#mapCursorCoords').text(`Lat: ${e.latlng.lat.toFixed(6)}, Lng: ${e.latlng.lng.toFixed(6)}`);
        });

        focusMapBounds(SELATAN_DEFAULT_BOUNDS);
        setTimeout(() => { if (mapInstance) mapInstance.invalidateSize(); }, 300);

        if (typeof ResizeObserver !== 'undefined') {
            const mapEl = document.getElementById('fleetMap');
            if (mapEl) {
                new ResizeObserver(() => {
                    if (mapInstance) mapInstance.invalidateSize();
                }).observe(mapEl);
            }
        }
    }

    async function renderPdfToCanvas(pdfSource, maxDim = 2200, onProgress = null) {
        if (typeof pdfjsLib === 'undefined') {
            throw new Error('Library PDF.js belum termuat.');
        }
        if (onProgress) onProgress('Membaca struktur PDF...');
        const loadingTask = pdfjsLib.getDocument(pdfSource);
        const pdf = await loadingTask.promise;
        const page = await pdf.getPage(1);
        const baseVp = page.getViewport({ scale: 1 });
        const maxSide = Math.max(baseVp.width || 1, baseVp.height || 1);
        const scale = Math.max(0.6, Math.min(2.0, maxDim / maxSide));
        const viewport = page.getViewport({ scale });

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { alpha: true });
        canvas.width = Math.max(1, Math.round(viewport.width));
        canvas.height = Math.max(1, Math.round(viewport.height));

        if (onProgress) onProgress(`Merender gambar peta (${canvas.width}x${canvas.height}px)...`);
        await page.render({ canvasContext: ctx, viewport }).promise;
        return canvas;
    }

    async function renderPdfUrlToDataUrl(url, onProgress = null) {
        const canvas = await renderPdfToCanvas({ url, withCredentials: true }, 2000, onProgress);
        return canvas.toDataURL('image/webp', 0.88);
    }

    async function renderPdfFileToBlob(file, onProgress = null) {
        const buffer = await file.arrayBuffer();
        const canvas = await renderPdfToCanvas({ data: new Uint8Array(buffer) }, 2200, onProgress);
        const baseName = String(file.name || 'mine_plan').replace(/\.[^.]+$/, '');
        return new Promise((resolve) => {
            canvas.toBlob((blob) => {
                if (blob && blob.size > 0) {
                    resolve({ blob, filename: `${baseName}.webp` });
                } else {
                    canvas.toBlob((pngBlob) => {
                        resolve({ blob: pngBlob, filename: `${baseName}.png` });
                    }, 'image/png');
                }
            }, 'image/webp', 0.88);
        });
    }

    function updateAreaBoundsRect(areaKey, bounds) {
        if (!mapInstance || !bounds) return;
        const rect = boundsRectLayers[areaKey];
        if (rect) {
            rect.setBounds(bounds);
            if (areaKey === 'UTARA' && !mapInstance.hasLayer(rect)) {
                rect.addTo(mapInstance);
            }
        }
    }

    async function renderMinePlans(minePlans, focusArea = null) {
        if (!mapInstance) return;
        const plans = minePlans || {};
        const opacity = $('#togglePdfLayer').is(':checked') ? parseFloat($('#pdfOpacitySlider').val() || 0.90) : 0;

        for (const areaKey of ['SELATAN', 'UTARA']) {
            const plan = plans[areaKey] || null;
            const defaultBounds = areaKey === 'UTARA'
                ? (dashboardCache?.suggestedBounds?.UTARA || UTARA_DEFAULT_BOUNDS)
                : (dashboardCache?.suggestedBounds?.SELATAN || SELATAN_DEFAULT_BOUNDS);

            const badgeSel = areaKey === 'SELATAN' ? '#minePlanSelatanBadge' : '#minePlanUtaraBadge';
            const modalSel = areaKey === 'SELATAN' ? '#modalPlanSelatanStatus' : '#modalPlanUtaraStatus';
            const areaLabel = areaKey === 'SELATAN' ? 'Selatan' : 'Utara';

            if (!plan) {
                $(badgeSel).text(`${areaLabel}: Belum ada`);
                $(modalSel).text('Belum diunggah');
                activeBoundsFocus[areaKey] = defaultBounds;
                if (pdfOverlayLayers[areaKey]) {
                    mapInstance.removeLayer(pdfOverlayLayers[areaKey]);
                    pdfOverlayLayers[areaKey] = null;
                }
                if (areaKey === 'UTARA' && boundsRectLayers.UTARA && mapInstance.hasLayer(boundsRectLayers.UTARA)) {
                    mapInstance.removeLayer(boundsRectLayers.UTARA);
                }
                loadedPlanIds[areaKey] = null;
                continue;
            }

            const bounds = plan.bounds || defaultBounds;
            activeBoundsFocus[areaKey] = bounds;
            updateAreaBoundsRect(areaKey, bounds);
            $(badgeSel).text(`${areaLabel}: ${plan.file_name} (${plan.updated_at || '-'})`);
            $(modalSel).text(`${plan.file_name} (${plan.updated_at || '-'})`);

            const needsRender = (focusArea === areaKey) || (loadedPlanIds[areaKey] !== plan.id) || !pdfOverlayLayers[areaKey];
            if (!needsRender) {
                pdfOverlayLayers[areaKey].setOpacity(opacity);
                continue;
            }

            try {
                let imageUrl = plan.has_rendered && plan.rendered_url ? plan.rendered_url : plan.file_url;
                if (!plan.has_rendered && plan.file_ext === 'pdf' && typeof pdfjsLib !== 'undefined') {
                    $(badgeSel).text(`${areaLabel}: Merender PDF...`);
                    imageUrl = await renderPdfUrlToDataUrl(plan.file_url);
                    $(badgeSel).text(`${areaLabel}: ${plan.file_name} (${plan.updated_at || '-'})`);
                }

                if (pdfOverlayLayers[areaKey]) {
                    mapInstance.removeLayer(pdfOverlayLayers[areaKey]);
                }

                pdfOverlayLayers[areaKey] = L.imageOverlay(imageUrl, bounds, {
                    pane: 'pdfMinePlanPane',
                    opacity: opacity
                }).addTo(mapInstance);

                loadedPlanIds[areaKey] = plan.id;
            } catch (err) {
                console.error(`Error rendering Mine Plan ${areaKey}:`, err);
                showToast(`Gagal merender peta ${areaLabel}: ${err?.message || 'error tidak diketahui'}`, 'warning');
            }
        }

        if (focusArea && activeBoundsFocus[focusArea]) {
            focusMapBounds(activeBoundsFocus[focusArea]);
            initialFocusApplied = true;
        } else if (!initialFocusApplied) {
            initialFocusApplied = true;
            if (plans.SELATAN) {
                focusMapBounds(activeBoundsFocus.SELATAN);
            } else if (plans.UTARA) {
                focusMapBounds(activeBoundsFocus.UTARA);
            }
        }
    }

    function renderMapLayers() {
        if (!mapInstance || !dashboardCache) return;
        clusterLayerGroup.clearLayers();
        routeLayerGroup.clearLayers();

        const zones = dashboardCache.referenceZones || DEFAULT_REF_ZONES;
        const disposalZones = zones.disposal_zones || {};

        // 1. Disposal Circles (150m)
        Object.keys(disposalZones).forEach(wdKey => {
            const wd = disposalZones[wdKey];
            L.circle([wd.lat, wd.lng], {
                radius: wd.radius_m || 150,
                color: '#f59e0b',
                weight: 2,
                fillColor: '#fbbf24',
                fillOpacity: 0.16
            }).bindTooltip(`${wd.label} (Radius ${wd.radius_m || 150}m)`).addTo(clusterLayerGroup);

            L.marker([wd.lat, wd.lng], {
                icon: L.divIcon({
                    className: '',
                    html: `<span class="badge bg-warning text-dark border border-dark shadow-sm" style="font-size:10px;">${escapeHtml(wdKey)}</span>`,
                    iconAnchor: [20, 10]
                })
            }).addTo(clusterLayerGroup);
        });

        // 2. EXCA Clusters & Routes
        const fleets = dashboardCache.computedFleets || [];
        fleets.forEach(fleet => {
            const isDimmed = focusedExcaCode && focusedExcaCode !== fleet.exca_code;
            const c = fleet.cluster || {};
            if (c.lat && c.lng) {
                L.circle([c.lat, c.lng], {
                    radius: c.radius_m || 75,
                    color: fleet.status === 'BD' ? '#e11d48' : '#2563eb',
                    weight: isDimmed ? 1 : 2,
                    opacity: isDimmed ? 0.35 : 0.9,
                    fillColor: fleet.status === 'BD' ? '#f43f5e' : '#3b82f6',
                    fillOpacity: isDimmed ? 0.06 : 0.18
                }).addTo(clusterLayerGroup);

                const badgeHtml = `<div class="leaflet-exca-badge" style="opacity:${isDimmed ? 0.45 : 1};">${escapeHtml(fleet.exca_code)} [${fleet.total_rit}]</div>`;
                const excaMarker = L.marker([c.lat, c.lng], {
                    icon: L.divIcon({ className: '', html: badgeHtml, iconAnchor: [38, 12] })
                }).bindPopup(`
                    <div class="small">
                        <strong>${escapeHtml(fleet.exca_code)}</strong> (${escapeHtml(fleet.mcc_area_label)})<br>
                        Front: <strong>${escapeHtml(fleet.front_name)}</strong> &rarr; ${escapeHtml(fleet.target_disposal)}<br>
                        Rit Sah: <strong>${fleet.total_rit}</strong> | Est. BCM: <strong>${Number(fleet.total_bcm).toLocaleString()}</strong>
                    </div>
                `).addTo(clusterLayerGroup);

                excaMarker.on('click', () => focusFleetOnMap(fleet.exca_code));

                if (fleet.disposal_lat && fleet.disposal_lng) {
                    L.polyline([[c.lat, c.lng], [fleet.disposal_lat, fleet.disposal_lng]], {
                        color: isDimmed ? '#94a3b8' : '#10b981',
                        weight: focusedExcaCode === fleet.exca_code ? 4 : 2,
                        dashArray: '6, 6',
                        opacity: isDimmed ? 0.25 : 0.8
                    }).addTo(routeLayerGroup);
                }
            }
        });

        // 3. Live Moving Haulers (Gojek-style smooth animation & directional arrow)
        syncVehicleMarkers(dashboardCache.movingVehicles || []);
    }

    const PHASE_COLOR_MAP = {
        LOADING: '#2563eb',
        HAULING: '#16a34a',
        DUMPING: '#ea580c',
        RETURNING: '#0284c7',
        IDLE: '#64748b'
    };

    function computeBearing(lat1, lng1, lat2, lng2) {
        const toRad = d => (d * Math.PI) / 180;
        const toDeg = r => (r * 180) / Math.PI;
        const dLon = toRad(lng2 - lng1);
        const y = Math.sin(dLon) * Math.cos(toRad(lat2));
        const x = Math.cos(toRad(lat1)) * Math.sin(toRad(lat2)) -
                  Math.sin(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.cos(dLon);
        return (toDeg(Math.atan2(y, x)) + 360) % 360;
    }

    function buildVehicleMarkerHtml(v, bearing, isDimmed) {
        const bg = PHASE_COLOR_MAP[v.phase] || PHASE_COLOR_MAP.IDLE;
        const shortNum = escapeHtml(String(v.hd_code || '').slice(-4));
        const op = isDimmed ? 0.35 : 1;
        const rot = Math.round(bearing || 0);
        return `
            <div class="leaflet-unit-wrap" style="opacity:${op};">
                <div class="leaflet-unit-label">${shortNum}</div>
                <div class="leaflet-unit-arrow" style="background:${bg}; transform:rotate(${rot}deg);">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none">
                        <path d="M12 2L19 20L12 16L5 20L12 2Z" fill="#ffffff"/>
                    </svg>
                </div>
            </div>`;
    }

    function buildVehiclePopupHtml(v) {
        return `
            <div class="small">
                <strong>Unit ${escapeHtml(v.hd_code)}</strong> (${escapeHtml(v.exca_code)})<br>
                Fase: <strong>${escapeHtml(v.phase)}</strong> (${v.speed_kmh} km/h)<br>
                Rit Sah: <strong>${v.rit_count}</strong> | GPS: ${escapeHtml(v.gps_time || '-')}
            </div>`;
    }

    function updateMarkerVisualDom(state, v, bearing, isDimmed) {
        const el = state.marker.getElement();
        const bg = PHASE_COLOR_MAP[v.phase] || PHASE_COLOR_MAP.IDLE;
        const op = isDimmed ? 0.35 : 1;
        const rot = Math.round(bearing || 0);
        if (el) {
            const wrap = el.querySelector('.leaflet-unit-wrap');
            const arrow = el.querySelector('.leaflet-unit-arrow');
            if (wrap) wrap.style.opacity = String(op);
            if (arrow) {
                arrow.style.background = bg;
                arrow.style.transform = `rotate(${rot}deg)`;
            }
        } else {
            state.marker.setIcon(L.divIcon({
                className: '',
                html: buildVehicleMarkerHtml(v, rot, isDimmed),
                iconSize: [34, 34],
                iconAnchor: [17, 17]
            }));
        }
        state.marker.setPopupContent(buildVehiclePopupHtml(v));
    }

    function syncVehicleMarkers(vehicles) {
        if (!mapInstance || !vehicleLayerGroup || !trailLayerGroup) return;
        const activeIds = new Set();
        const nowTs = performance.now();
        let needsAnim = false;

        (vehicles || []).forEach(v => {
            if (!v.lat || !v.lng) return;
            const id = String(v.hd_code || '');
            if (!id) return;
            activeIds.add(id);

            const isDimmed = focusedExcaCode && focusedExcaCode !== v.exca_code;
            const bg = PHASE_COLOR_MAP[v.phase] || PHASE_COLOR_MAP.IDLE;
            const lat = Number(v.lat);
            const lng = Number(v.lng);
            const trail = Array.isArray(v.trail) ? v.trail : [];
            const trailLatLngs = trail.length >= 2
                ? trail.map(p => [Number(p.lat), Number(p.lng)])
                : [[lat, lng]];

            const existing = vehicleAnimMap.get(id);
            if (!existing) {
                let bearing = Number(v.direction || 0);
                let startLat = lat;
                let startLng = lng;
                if (trailLatLngs.length >= 2) {
                    const prevPt = trailLatLngs[trailLatLngs.length - 2];
                    if (!bearing) {
                        bearing = computeBearing(prevPt[0], prevPt[1], lat, lng);
                    }
                    if (Number(v.speed_kmh || 0) > 1) {
                        startLat = prevPt[0];
                        startLng = prevPt[1];
                    }
                }

                const trailLine = L.polyline(trailLatLngs, {
                    color: bg,
                    weight: 3,
                    opacity: isDimmed ? 0.15 : 0.65,
                    dashArray: '4, 6',
                    interactive: false
                }).addTo(trailLayerGroup);

                const marker = L.marker([startLat, startLng], {
                    icon: L.divIcon({
                        className: '',
                        html: buildVehicleMarkerHtml(v, bearing, isDimmed),
                        iconSize: [34, 34],
                        iconAnchor: [17, 17]
                    }),
                    zIndexOffset: Number(v.speed_kmh || 0) > 0 ? 500 : 100
                }).bindPopup(buildVehiclePopupHtml(v)).addTo(vehicleLayerGroup);

                const moved = Math.abs(lat - startLat) > 1e-6 || Math.abs(lng - startLng) > 1e-6;
                if (moved) needsAnim = true;

                vehicleAnimMap.set(id, {
                    marker,
                    trailLine,
                    currentLat: startLat,
                    currentLng: startLng,
                    startLat,
                    startLng,
                    targetLat: lat,
                    targetLng: lng,
                    animStart: nowTs,
                    animDuration: 6000,
                    animating: moved,
                    bearing,
                    data: v
                });
            } else {
                const prevLat = existing.currentLat;
                const prevLng = existing.currentLng;
                const moved = Math.abs(lat - existing.targetLat) > 1e-6 || Math.abs(lng - existing.targetLng) > 1e-6;

                let bearing = Number(v.direction || 0);
                if (!bearing && (Math.abs(lat - prevLat) > 1e-5 || Math.abs(lng - prevLng) > 1e-5)) {
                    bearing = computeBearing(prevLat, prevLng, lat, lng);
                } else if (!bearing && trailLatLngs.length >= 2) {
                    const p1 = trailLatLngs[trailLatLngs.length - 2];
                    const p2 = trailLatLngs[trailLatLngs.length - 1];
                    if (Math.abs(p2[0] - p1[0]) > 1e-5 || Math.abs(p2[1] - p1[1]) > 1e-5) {
                        bearing = computeBearing(p1[0], p1[1], p2[0], p2[1]);
                    } else {
                        bearing = existing.bearing;
                    }
                } else if (!bearing) {
                    bearing = existing.bearing;
                }

                existing.bearing = bearing;
                existing.data = v;
                existing.marker.setZIndexOffset(Number(v.speed_kmh || 0) > 0 ? 500 : 100);
                updateMarkerVisualDom(existing, v, bearing, isDimmed);

                if (trailLatLngs.length >= 2) {
                    existing.trailLine.setLatLngs(trailLatLngs);
                }
                existing.trailLine.setStyle({
                    color: bg,
                    opacity: isDimmed ? 0.15 : 0.65
                });

                if (moved) {
                    existing.startLat = existing.currentLat;
                    existing.startLng = existing.currentLng;
                    existing.targetLat = lat;
                    existing.targetLng = lng;
                    existing.animStart = nowTs;
                    existing.animDuration = 12000;
                    existing.animating = true;
                    needsAnim = true;
                }
            }
        });

        for (const [id, st] of vehicleAnimMap.entries()) {
            if (!activeIds.has(id)) {
                vehicleLayerGroup.removeLayer(st.marker);
                trailLayerGroup.removeLayer(st.trailLine);
                vehicleAnimMap.delete(id);
            }
        }

        if (needsAnim && liveEnabled && !animFrameId) {
            startVehicleAnimationLoop();
        }
    }

    function startVehicleAnimationLoop() {
        if (animFrameId) return;
        const step = (ts) => {
            if (!liveEnabled) {
                animFrameId = null;
                return;
            }
            let anyAnimating = false;
            for (const st of vehicleAnimMap.values()) {
                if (!st.animating) continue;
                const t = Math.min(1, (ts - st.animStart) / st.animDuration);
                const ease = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
                const curLat = st.startLat + (st.targetLat - st.startLat) * ease;
                const curLng = st.startLng + (st.targetLng - st.startLng) * ease;
                st.currentLat = curLat;
                st.currentLng = curLng;
                st.marker.setLatLng([curLat, curLng]);
                if (t >= 1) {
                    st.animating = false;
                } else {
                    anyAnimating = true;
                }
            }
            if (anyAnimating) {
                animFrameId = requestAnimationFrame(step);
            } else {
                animFrameId = null;
            }
        };
        animFrameId = requestAnimationFrame(step);
    }

    function focusFleetOnMap(excaCode) {
        if (!dashboardCache) return;
        const fleet = (dashboardCache.computedFleets || []).find(f => f.exca_code === excaCode);
        if (!fleet) return;

        focusedExcaCode = excaCode;
        $('#fleetFocusBannerText').html(
            `<strong>Fokus Fleet ${escapeHtml(fleet.exca_code)}</strong> &mdash; ${escapeHtml(fleet.front_name)} &rarr; ${escapeHtml(fleet.target_disposal)} | <strong>${fleet.total_rit} Rit</strong> (${Number(fleet.total_bcm).toLocaleString()} BCM)`
        );
        $('#fleetFocusBanner').css('display', 'flex');

        renderMapLayers();

        const points = [];
        if (fleet.cluster && fleet.cluster.lat && fleet.cluster.lng) {
            points.push([fleet.cluster.lat, fleet.cluster.lng]);
        }
        if (fleet.disposal_lat && fleet.disposal_lng) {
            points.push([fleet.disposal_lat, fleet.disposal_lng]);
        }
        (fleet.haulers || []).forEach(h => {
            if (h.last_lat && h.last_lng) {
                points.push([h.last_lat, h.last_lng]);
            }
        });

        if (points.length >= 2) {
            mapInstance.fitBounds(L.latLngBounds(points).pad(0.25), { maxZoom: 16 });
        } else if (points.length === 1) {
            mapInstance.setView(points[0], 16);
        } else {
            showToast(`Koordinat GPS unit pada ${excaCode} belum tersedia.`, 'warning');
        }
    }

    function renderLiveFeed() {
        const vehicles = (dashboardCache && dashboardCache.movingVehicles) ? dashboardCache.movingVehicles : [];
        $('#movingVehiclesCount').text(`${vehicles.length} unit`);
        const $feed = $('#liveVehiclesFeed');
        $feed.empty();

        const counts = { HAULING: 0, RETURNING: 0, LOADING: 0, DUMPING: 0, IDLE: 0 };
        vehicles.forEach(v => {
            const p = String(v.phase || 'IDLE').toUpperCase();
            counts[p] = (counts[p] || 0) + 1;
        });
        $('#livePhaseSummaryBar').html(`
            <span class="text-success fw-bold">Hauling: ${counts.HAULING}</span>
            <span class="text-info fw-bold">Return: ${counts.RETURNING}</span>
            <span class="text-primary fw-bold">Load: ${counts.LOADING}</span>
            <span style="color:#c2410c;" class="fw-bold">Dump: ${counts.DUMPING}</span>
            <span class="text-muted fw-semibold">Idle: ${counts.IDLE}</span>
        `);

        if (vehicles.length === 0) {
            $feed.html('<div class="text-center text-muted small py-3">Belum ada posisi GPS unit aktif pada shift ini.</div>');
            return;
        }

        vehicles.forEach(v => {
            $feed.append(`
                <div class="ft-feed-item btn-jump-unit" data-lat="${v.lat}" data-lng="${v.lng}">
                    <div>
                        <div class="fw-bold text-dark">${escapeHtml(v.hd_code)} <span class="text-muted fw-normal">(${escapeHtml(v.exca_code)})</span></div>
                        <div class="text-muted" style="font-size:11px;">${escapeHtml(v.front_name)} &rarr; ${escapeHtml(v.disposal_name)} &bull; ${v.rit_count} rit &bull; ${escapeHtml(v.gps_time || '-')}</div>
                    </div>
                    <div class="text-end">
                        <span class="phase-badge phase-${escapeHtml(v.phase)}">${escapeHtml(v.phase)}</span>
                        <div class="fw-semibold ${Number(v.speed_kmh) > 0 ? 'text-success' : 'text-dark'}" style="font-size:11px;">${v.speed_kmh} km/h</div>
                    </div>
                </div>
            `);
        });
    }

    function renderOdMatrix() {
        const rows = (dashboardCache && dashboardCache.odMatrix) ? dashboardCache.odMatrix : [];
        const $tbody = $('#odMatrixBody');
        $tbody.empty();

        if (rows.length === 0) {
            $tbody.append('<tr><td colspan="4" class="text-center text-muted py-3">Belum ada siklus ritasi selesai</td></tr>');
            return;
        }

        rows.forEach(r => {
            $tbody.append(`
                <tr>
                    <td class="fw-semibold">${escapeHtml(r.front_name)}</td>
                    <td><span class="badge bg-light text-dark border">${escapeHtml(r.disposal_name)}</span></td>
                    <td class="text-end fw-bold text-primary">${r.rit_count}</td>
                    <td class="text-end fw-semibold text-success">${Number(r.est_bcm).toLocaleString()}</td>
                </tr>
            `);
        });
    }

    function renderHourlyChart() {
        const stats = (dashboardCache && dashboardCache.hourlyStats) ? dashboardCache.hourlyStats : [];
        const labels = stats.map(s => s.label);
        const values = stats.map(s => s.rit_count);

        const ctx = document.getElementById('hourlyRitasiChart').getContext('2d');
        if (hourlyChartInstance) {
            hourlyChartInstance.data.labels = labels;
            hourlyChartInstance.data.datasets[0].data = values;
            hourlyChartInstance.update();
            return;
        }

        hourlyChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Rit Sah / Jam',
                    data: values,
                    backgroundColor: '#2563EB',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
                    x: { ticks: { font: { size: 10 } } }
                }
            }
        });
    }

    function renderPaginationControls(total, totalPages) {
        const $controls = $('#ftPageControls');
        $controls.empty();
        if (totalPages <= 1) return;

        const $prev = $('<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2">Prev</button>');
        $prev.prop('disabled', currentPage <= 1).on('click', () => { currentPage--; renderDetailSection(); });
        $controls.append($prev);

        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || Math.abs(p - currentPage) <= 1) {
                const $b = $(`<button type="button" class="btn btn-sm py-0 px-2 ${p === currentPage ? 'btn-primary' : 'btn-outline-secondary'}">${p}</button>`);
                $b.on('click', () => { currentPage = p; renderDetailSection(); });
                $controls.append($b);
            }
        }

        const $next = $('<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2">Next</button>');
        $next.prop('disabled', currentPage >= totalPages).on('click', () => { currentPage++; renderDetailSection(); });
        $controls.append($next);
    }

    function renderDetailSection() {
        const fleets = (dashboardCache && dashboardCache.computedFleets) ? dashboardCache.computedFleets : [];
        const total = fleets.length;
        const shiftLabel = (dashboardCache && dashboardCache.meta && dashboardCache.meta.shift_label) ? dashboardCache.meta.shift_label : '-';

        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * pageSize;
        const pageRows = fleets.slice(startIdx, startIdx + pageSize);

        const $tbody = $('#ftFleetTableBody');
        const $board = $('#ftBoardGrid');
        $tbody.empty();
        $board.empty();

        if (total === 0) {
            $tbody.html('<tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data fleet sesuai filter saat ini.</td></tr>');
            $board.html('<div class="text-center text-muted py-4 w-100">Tidak ada data fleet sesuai filter saat ini.</div>');
            $('#ftPageInfo').text('Menampilkan 0–0 dari 0 fleet');
            $('#ftPageControls').empty();
            return;
        }

        // Pre-compute KOP summary per MCC area
        const areaTotals = {};
        fleets.forEach(f => {
            const k = f.mcc_area || 'UMUM';
            if (!areaTotals[k]) areaTotals[k] = { pc: 0, rit: 0, bcm: 0 };
            areaTotals[k].pc++;
            areaTotals[k].rit += Number(f.total_rit || 0);
            areaTotals[k].bcm += Number(f.total_bcm || 0);
        });

        let lastArea = null;
        pageRows.forEach((f, idx) => {
            const fArea = f.mcc_area || 'UMUM';
            if (fArea !== lastArea) {
                lastArea = fArea;
                const av = getAreaVisual(fArea);
                const at = areaTotals[fArea] || { pc: 0, rit: 0, bcm: 0 };
                $tbody.append(`
                    <tr class="ft-area-kop-row">
                        <td colspan="10" style="background:${av.bg}; border-left:4px solid ${av.border};">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="fw-bold small text-uppercase">
                                    <span class="badge ${av.badge} me-2">${escapeHtml(av.label)}</span>
                                    <span class="text-dark">${escapeHtml(shiftLabel)}</span>
                                </div>
                                <div class="small fw-semibold text-dark">
                                    ${at.pc} EXCA &bull; <span class="text-primary">${at.rit} Rit Sah</span> &bull; <span class="text-success">${Number(at.bcm).toLocaleString()} BCM</span>
                                </div>
                            </div>
                        </td>
                    </tr>
                `);
                $board.append(`
                    <div class="p-2 rounded border" style="grid-column: 1 / -1; background:${av.bg}; border-left:4px solid ${av.border} !important;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                            <div class="fw-bold text-uppercase">
                                <span class="badge ${av.badge} me-2">${escapeHtml(av.label)}</span>
                                <span class="text-dark">${escapeHtml(shiftLabel)}</span>
                            </div>
                            <div class="fw-semibold text-dark">
                                ${at.pc} EXCA &bull; <span class="text-primary">${at.rit} Rit Sah</span> &bull; <span class="text-success">${Number(at.bcm).toLocaleString()} BCM</span>
                            </div>
                        </div>
                    </div>
                `);
            }

            const statusCls = f.status === 'BD' ? 'bg-danger' : 'bg-success';
            const pillsHtml = (f.haulers || []).map(h =>
                `<button type="button" class="ft-hauler-pill btn-open-trips" data-exca="${escapeHtml(f.exca_code)}" data-unit="${escapeHtml(h.hd_code)}" title="Klik lihat log rit unit ${escapeHtml(h.hd_code)}">
                    <span>${escapeHtml(h.hd_code)}</span>
                    <span class="rit-count">${h.rit_count}</span>
                </button>`
            ).join(' ');

            $tbody.append(`
                <tr>
                    <td class="text-muted fw-semibold">${startIdx + idx + 1}</td>
                    <td class="fw-bold text-dark">${escapeHtml(f.exca_code)}</td>
                    <td>
                        <div class="fw-semibold text-dark">${escapeHtml(f.front_name)} &rarr; <span class="text-primary">${escapeHtml(f.target_disposal)}</span></div>
                    </td>
                    <td><span class="badge ${statusCls}">${escapeHtml(f.status)}</span></td>
                    <td><div class="d-flex flex-wrap gap-1">${pillsHtml || '<span class="text-muted">-</span>'}</div></td>
                    <td class="text-end fw-bold text-primary">${f.total_rit}</td>
                    <td class="text-end fw-semibold text-success">${Number(f.total_bcm).toLocaleString()}</td>
                    <td class="text-end">${f.avg_cycle_min !== null ? Number(f.avg_cycle_min).toFixed(1) : '-'}</td>
                    <td class="text-end">${f.avg_dist_km !== null ? Number(f.avg_dist_km).toFixed(2) : '-'}</td>
                    <td class="text-end" style="white-space: nowrap;">
                        <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 btn-focus-map" data-exca="${escapeHtml(f.exca_code)}">
                            &#128506; Peta
                        </button>
                        <button type="button" class="btn btn-outline-dark btn-sm py-1 px-2 btn-open-trips" data-exca="${escapeHtml(f.exca_code)}" data-unit="">
                            Log Rit
                        </button>
                    </td>
                </tr>
            `);

            // Board card
            $board.append(`
                <div class="ft-fleet-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold fs-6 text-dark">${escapeHtml(f.exca_code)}</div>
                            <div class="small text-muted">${escapeHtml(f.mcc_area_label)} &bull; ${escapeHtml(f.front_name)} &rarr; ${escapeHtml(f.target_disposal)}</div>
                        </div>
                        <span class="badge ${statusCls}">${escapeHtml(f.status)}</span>
                    </div>
                    <div class="d-flex justify-content-between bg-light rounded p-2 small">
                        <div><div class="text-muted" style="font-size:10px;">RIT SAH</div><strong class="text-primary fs-6">${f.total_rit}</strong></div>
                        <div><div class="text-muted" style="font-size:10px;">EST. BCM</div><strong class="text-success fs-6">${Number(f.total_bcm).toLocaleString()}</strong></div>
                        <div><div class="text-muted" style="font-size:10px;">CYCLE</div><strong>${f.avg_cycle_min !== null ? Number(f.avg_cycle_min).toFixed(1) + 'm' : '-'}</strong></div>
                    </div>
                    <div class="d-flex flex-wrap gap-1">${pillsHtml || '<span class="text-muted small">Belum ada hauler</span>'}</div>
                    <div class="d-flex justify-content-end gap-2 mt-auto pt-1 border-top">
                        <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 btn-focus-map" data-exca="${escapeHtml(f.exca_code)}">&#128506; Peta</button>
                        <button type="button" class="btn btn-outline-dark btn-sm py-1 px-2 btn-open-trips" data-exca="${escapeHtml(f.exca_code)}" data-unit="">Log Rit</button>
                    </div>
                </div>
            `);
        });

        const endNum = Math.min(startIdx + pageRows.length, total);
        $('#ftPageInfo').text(`Menampilkan ${startIdx + 1}–${endNum} dari ${total} fleet`);
        renderPaginationControls(total, totalPages);
    }

    async function loadDashboard() {
        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.fleet-tracking.dashboard') }}",
                type: 'GET',
                cache: false,
                data: {
                    date: $('#ftFilterDate').val(),
                    shift: $('#ftFilterShift').val(),
                    mcc_area: getSelectedMccArea(),
                    posisi: $('#ftPosisiFilter').val(),
                    status: $('#ftStatusFilter').val(),
                    search: $('#ftSearchInput').val()
                }
            });

            dashboardCache = resp;
            const kpi = resp.kpi || {};
            const meta = resp.meta || {};

            $('#ftUpdatedAt').text(meta.updated_at_wita || '-');
            $('#kpiTotalRit').text(Number(kpi.total_rit || 0).toLocaleString());
            $('#kpiTotalBcm').text(Number(kpi.total_bcm || 0).toLocaleString());
            $('#kpiAvgCycle').text(Number(kpi.avg_cycle_time || 0).toFixed(1));
            $('#kpiAvgDist').text(Number(kpi.avg_dist_km || 0).toFixed(2));
            $('#kpiFleetStatus').text(`${kpi.total_exca || 0} EX / ${kpi.total_haulers || 0} HD / ${kpi.bd_exca || 0} BD`);
            $('#kpiActiveHaulers').text(`${kpi.active_haulers || 0} unit terlacak GPS`);
            $('#kpiShiftSub').text(meta.shift_label || '-');

            if (!meta.has_settings) {
                $('#ftBackgroundRitCount').text(meta.background_rit_total || 0);
                $('#ftEmptySettingNotice').attr('style', 'border-radius: 10px; display: flex !important;');
            } else {
                $('#ftEmptySettingNotice').attr('style', 'border-radius: 10px; display: none !important;');
            }

            // Populate front dropdown preserving current value
            const curPos = $('#ftPosisiFilter').val();
            const $pos = $('#ftPosisiFilter');
            $pos.empty().append('<option value="">Semua Lokasi Front</option>');
            (resp.positions || []).forEach(p => $pos.append(`<option value="${escapeHtml(p)}">${escapeHtml(p)}</option>`));
            if (curPos && (resp.positions || []).includes(curPos)) {
                $pos.val(curPos);
            }

            const minePlans = resp.minePlans || {
                SELATAN: resp.activeMinePlan || null,
                UTARA: null
            };
            await renderMinePlans(minePlans, null);
            renderMapLayers();
            renderLiveFeed();
            renderOdMatrix();
            renderHourlyChart();
            renderDetailSection();

            if (meta.sync_pending) {
                $('#ftSyncBadge').show();
                clearTimeout(syncFollowupTimer);
                syncFollowupTimer = setTimeout(() => {
                    loadDashboard();
                }, 4000);
            } else {
                $('#ftSyncBadge').hide();
            }
        } catch (err) {
            console.error('Error loading Fleet Tracking dashboard:', err);
            showToast(err.responseJSON?.message || 'Gagal memuat data Fleet Tracking.', 'danger');
        }
    }

    async function openTripsModal(excaCode, unitFilter = '') {
        $('#tripLogModalTitle').text(`Log Ritasi — ${excaCode}${unitFilter ? ' (Unit ' + unitFilter + ')' : ''}`);
        $('#tripLogModalSub').text('Memuat...');
        $('#tripLogBody').html('<tr><td colspan="12" class="text-center text-muted py-4">Memuat riwayat siklus...</td></tr>');
        new bootstrap.Modal(document.getElementById('tripLogModal')).show();

        try {
            const resp = await $.ajax({
                url: `/fleet-tracking/trips/${encodeURIComponent(excaCode)}`,
                type: 'GET',
                cache: false,
                data: {
                    date: $('#ftFilterDate').val(),
                    shift: $('#ftFilterShift').val(),
                    unit: unitFilter
                }
            });

            $('#tripLogModalSub').text(`${resp.mcc_area_label || ''} | Front: ${resp.front_name} | ${resp.shift_label}`);
            const trips = resp.trips || [];
            const $body = $('#tripLogBody');
            $body.empty();

            if (trips.length === 0) {
                $body.append('<tr><td colspan="12" class="text-center text-muted py-4">Belum ada siklus ritasi selesai.</td></tr>');
                return;
            }

            trips.forEach((tr, i) => {
                const stBadge = tr.status === 'SAH' ? 'bg-success' : 'bg-danger';
                $body.append(`
                    <tr>
                        <td>${i + 1}</td>
                        <td class="fw-bold">${escapeHtml(tr.hauler_unit)}</td>
                        <td>${escapeHtml(tr.front_name)}</td>
                        <td><span class="badge bg-light text-dark border">${escapeHtml(tr.disposal_name)}</span></td>
                        <td>${escapeHtml(tr.loading_started || '-')}</td>
                        <td>${escapeHtml(tr.loading_ended || '-')}</td>
                        <td class="fw-semibold">${escapeHtml(tr.dumping_at || '-')}</td>
                        <td class="text-end">${Number(tr.dist_km).toFixed(2)}</td>
                        <td class="text-end fw-semibold">${Number(tr.cycle_time_min).toFixed(1)}</td>
                        <td class="text-end">${Number(tr.avg_speed_kmh).toFixed(1)} km/h</td>
                        <td class="text-end fw-bold text-success">${tr.vessel_bcm}</td>
                        <td class="text-center"><span class="badge ${stBadge}">${escapeHtml(tr.status)}</span></td>
                    </tr>
                `);
            });
        } catch (err) {
            $('#tripLogBody').html(`<tr><td colspan="12" class="text-center text-danger py-4">${escapeHtml(err.responseJSON?.message || 'Gagal memuat log ritasi.')}</td></tr>`);
        }
    }

    // Event bindings
    $('#ftFilterDate, #ftFilterShift, #ftMccAreaFilter, #ftPosisiFilter, #ftStatusFilter').on('change', function() {
        currentPage = 1;
        loadDashboard();
    });
    $('#ftSearchInput').on('input', function() {
        clearTimeout(filterDebounce);
        filterDebounce = setTimeout(() => { currentPage = 1; loadDashboard(); }, 300);
    });
    $('#btnFtResetFilters').on('click', function() {
        $('#ftSearchInput').val('');
        $('#ftPosisiFilter').val('');
        $('#ftStatusFilter').val('ALL');
        if (CAN_MANAGE_ALL_MCC) $('#ftMccAreaFilter').val('');
        currentPage = 1;
        loadDashboard();
    });
    $('#btnFtRefresh').on('click', () => loadDashboard());
    $('#ftPageSize').on('change', function() {
        pageSize = parseInt($(this).val(), 10) || 50;
        currentPage = 1;
        renderDetailSection();
    });

    $('#btnViewTable').on('click', function() {
        currentViewMode = 'table';
        $(this).removeClass('btn-outline-primary').addClass('btn-primary');
        $('#btnViewBoard').removeClass('btn-primary').addClass('btn-outline-primary');
        $('#ftBoardViewWrap').hide();
        $('#ftDetailTableWrap').show();
    });
    $('#btnViewBoard').on('click', function() {
        currentViewMode = 'board';
        $(this).removeClass('btn-outline-primary').addClass('btn-primary');
        $('#btnViewTable').removeClass('btn-primary').addClass('btn-outline-primary');
        $('#ftDetailTableWrap').hide();
        $('#ftBoardViewWrap').show();
    });

    $('#togglePdfLayer').on('change', function() {
        const checked = $(this).is(':checked');
        const opacity = checked ? parseFloat($('#pdfOpacitySlider').val() || 0.90) : 0;
        Object.values(pdfOverlayLayers).forEach(layer => {
            if (layer) layer.setOpacity(opacity);
        });
    });
    $('#pdfOpacitySlider').on('input', function() {
        if (!$('#togglePdfLayer').is(':checked')) return;
        const opacity = parseFloat($(this).val() || 0.90);
        Object.values(pdfOverlayLayers).forEach(layer => {
            if (layer) layer.setOpacity(opacity);
        });
    });
    $('#btnFocusSelatan').on('click', () => {
        focusMapBounds(activeBoundsFocus.SELATAN || SELATAN_DEFAULT_BOUNDS);
    });
    $('#btnFocusUtara').on('click', () => {
        focusMapBounds(activeBoundsFocus.UTARA || UTARA_DEFAULT_BOUNDS);
    });
    $('#btnClearFleetFocus').on('click', function() {
        focusedExcaCode = null;
        $('#fleetFocusBanner').hide();
        renderMapLayers();
    });

    $('#btnToggleLive').on('click', function() {
        liveEnabled = !liveEnabled;
        if (liveEnabled) {
            $(this).removeClass('btn-outline-secondary').addClass('btn-outline-success').html('<i class="fas fa-play-circle me-1"></i> Live: Aktif');
            pollLivePositions();
            startVehicleAnimationLoop();
        } else {
            if (animFrameId) {
                cancelAnimationFrame(animFrameId);
                animFrameId = null;
            }
            $(this).removeClass('btn-outline-success').addClass('btn-outline-secondary').html('<i class="fas fa-pause-circle me-1"></i> Live: Jeda');
        }
    });

    $(document).on('click', '.btn-focus-map', function() {
        focusFleetOnMap($(this).data('exca'));
    });
    $(document).on('click', '.btn-open-trips', function() {
        openTripsModal($(this).data('exca'), $(this).data('unit') || '');
    });
    $(document).on('click', '.btn-jump-unit', function() {
        const lat = parseFloat($(this).data('lat'));
        const lng = parseFloat($(this).data('lng'));
        if (!Number.isNaN(lat) && !Number.isNaN(lng) && mapInstance) {
            mapInstance.setView([lat, lng], 16.5);
        }
    });
    $(document).on('click', '.btn-jump-zone', function() {
        const lat = parseFloat($(this).data('lat'));
        const lng = parseFloat($(this).data('lng'));
        const label = $(this).data('label') || '';
        if (!Number.isNaN(lat) && !Number.isNaN(lng) && mapInstance) {
            mapInstance.setView([lat, lng], 16);
            showToast(`Kamera diarahkan ke ${label}`, 'info');
        }
    });

    function fillBoundsInputsForArea(area, forceSuggested = false) {
        const areaKey = String(area || 'SELATAN').toUpperCase() === 'UTARA' ? 'UTARA' : 'SELATAN';
        const planBounds = (!forceSuggested && dashboardCache && dashboardCache.minePlans && dashboardCache.minePlans[areaKey] && dashboardCache.minePlans[areaKey].bounds)
            ? dashboardCache.minePlans[areaKey].bounds
            : null;
        const suggested = (dashboardCache && dashboardCache.suggestedBounds && dashboardCache.suggestedBounds[areaKey])
            ? dashboardCache.suggestedBounds[areaKey]
            : null;
        const b = planBounds || suggested || (areaKey === 'UTARA' ? UTARA_DEFAULT_BOUNDS : SELATAN_DEFAULT_BOUNDS);
        $('#boundsSwLat').val(Number(b[0][0]).toFixed(6));
        $('#boundsSwLng').val(Number(b[0][1]).toFixed(6));
        $('#boundsNeLat').val(Number(b[1][0]).toFixed(6));
        $('#boundsNeLng').val(Number(b[1][1]).toFixed(6));
    }

    $('#minePlanAreaInput').on('change', function() {
        fillBoundsInputsForArea($(this).val(), false);
    });

    $('#btnAutoFillAreaBounds').on('click', function() {
        const area = $('#minePlanAreaInput').val() || 'SELATAN';
        fillBoundsInputsForArea(area, true);
        showToast(`Batas koordinat otomatis diisi untuk Pit ${area === 'UTARA' ? 'Utara' : 'Selatan'}.`, 'info');
    });

    $('#btnOpenMinePlanModal').on('click', function() {
        $('#minePlanFileInput').val('');
        $('#minePlanUploadProgress').text('');
        fillBoundsInputsForArea($('#minePlanAreaInput').val() || 'SELATAN', false);
        new bootstrap.Modal(document.getElementById('minePlanModal')).show();
    });

    $('#btnUploadMinePlan').on('click', async function() {
        const fileEl = document.getElementById('minePlanFileInput');
        const file = fileEl && fileEl.files ? fileEl.files[0] : null;
        if (!file) {
            showToast('Pilih file peta PDF/PNG/JPG terlebih dahulu.', 'warning');
            return;
        }
        const area = $('#minePlanAreaInput').val() || 'SELATAN';
        const fd = new FormData();
        fd.append('mine_plan_file', file);
        fd.append('mcc_area', area);

        const swLat = $('#boundsSwLat').val();
        const swLng = $('#boundsSwLng').val();
        const neLat = $('#boundsNeLat').val();
        const neLng = $('#boundsNeLng').val();
        if (swLat && swLng && neLat && neLng) {
            fd.append('bounds_sw_lat', swLat);
            fd.append('bounds_sw_lng', swLng);
            fd.append('bounds_ne_lat', neLat);
            fd.append('bounds_ne_lng', neLng);
        }

        const $btn = $(this);
        $btn.prop('disabled', true);
        $('#minePlanUploadProgress').text('Menyiapkan upload...');
        try {
            const isPdf = /\.pdf$/i.test(file.name) || file.type === 'application/pdf';
            if (isPdf && typeof pdfjsLib !== 'undefined') {
                const { blob, filename } = await renderPdfFileToBlob(file, (msg) => {
                    $('#minePlanUploadProgress').text(msg);
                });
                if (blob) {
                    fd.append('rendered_preview', blob, filename);
                }
            }

            $('#minePlanUploadProgress').text('Mengunggah file ke server...');
            const resp = await $.ajax({
                url: "{{ route('frontend.fleet-tracking.mine-plan.upload') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                data: fd,
                processData: false,
                contentType: false
            });
            bootstrap.Modal.getInstance(document.getElementById('minePlanModal'))?.hide();
            showToast(resp.message || 'Peta tambang berhasil diunggah.', 'success');
            if (resp.layer) {
                const areaKey = String(resp.layer.mcc_area || area).toUpperCase() === 'UTARA' ? 'UTARA' : 'SELATAN';
                const currentPlans = Object.assign({ SELATAN: null, UTARA: null }, dashboardCache?.minePlans || {});
                currentPlans[areaKey] = resp.layer;
                if (dashboardCache) {
                    dashboardCache.minePlans = currentPlans;
                }
                await renderMinePlans(currentPlans, areaKey);
            }
        } catch (err) {
            let errMsg = 'Gagal mengunggah file peta.';
            if (err.status === 413) {
                errMsg = 'Ukuran file terlalu besar untuk web server (HTTP 413). Pastikan limit Nginx >= 40MB.';
            } else if (err.responseJSON?.errors?.mine_plan_file?.[0]) {
                errMsg = err.responseJSON.errors.mine_plan_file[0];
            } else if (err.responseJSON?.message) {
                errMsg = err.responseJSON.message;
            } else if (err.status) {
                errMsg = `Gagal mengunggah file peta (HTTP ${err.status}).`;
            }
            showToast(errMsg, 'danger');
        } finally {
            $('#minePlanUploadProgress').text('');
            $btn.prop('disabled', false);
        }
    });

    async function pollLivePositions() {
        if (!liveEnabled || !dashboardCache) return;
        try {
            const resp = await $.ajax({
                url: "{{ route('frontend.fleet-tracking.live-positions') }}",
                type: 'GET',
                cache: false,
                data: {
                    date: $('#ftFilterDate').val() || '',
                    shift: $('#ftFilterShift').val() || '1',
                    mcc_area: getSelectedMccArea(),
                    posisi: $('#ftPosisiFilter').val() || '',
                    status: $('#ftStatusFilter').val() || 'ALL',
                    search: $('#ftSearchInput').val() || ''
                }
            });
            if (resp && resp.success) {
                dashboardCache.movingVehicles = resp.vehicles || [];
                syncVehicleMarkers(dashboardCache.movingVehicles);
                renderLiveFeed();
            }
        } catch (e) {
            // Silent retry on next interval
        }
    }

    initMap();
    loadDashboard();
    livePosTimer = setInterval(() => {
        if (liveEnabled) {
            pollLivePositions();
        }
    }, 15000);
    liveTimer = setInterval(() => {
        if (liveEnabled) {
            loadDashboard();
        }
    }, 45000);
});
</script>
@endsection
