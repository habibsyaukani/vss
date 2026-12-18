<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\DashboardController;
use App\Http\Controllers\Frontend\IdleAlarmController;
use App\Http\Controllers\Frontend\DeviceController;
use App\Http\Controllers\Frontend\SpeedController;

Route::middleware(['auth', 'fleet_manager', 'single_session'])->prefix('')->name('frontend.')->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/speed-stats', [DashboardController::class, 'speedStats'])->name('dashboard.speed-stats');

    // Idle Alarm Management (Read-only)
    Route::get('/idle-alarm', [IdleAlarmController::class, 'index'])->name('idle-alarm.index');
    Route::match(['get', 'post'], '/idle-alarm/data', [IdleAlarmController::class, 'data'])->name('idle-alarm.data');
    Route::get('/idle-alarm/{idleAlarm}', [IdleAlarmController::class, 'show'])->name('idle-alarm.show');
    Route::post('/idle-alarm/export', [IdleAlarmController::class, 'export'])->name('idle-alarm.export');
    Route::get('/idle-alarm/export-status/{jobId}', [IdleAlarmController::class, 'checkExportStatus'])->name('idle-alarm.export-status');
    Route::get('/idle-alarm/download-export/{jobId}', [IdleAlarmController::class, 'downloadExport'])->name('idle-alarm.download-export');

    // Speed Management (Coming Soon)
    Route::get('/speed', [SpeedController::class, 'index'])->name('speed.index');
    Route::match(['get', 'post'], '/speed/data', [SpeedController::class, 'getData'])->name('speed.data');
    Route::post('/speed/export', [SpeedController::class, 'export'])->name('speed.export');
    Route::get('/speed/export-status/{jobId}', [SpeedController::class, 'exportStatus'])->name('speed.export-status');
    Route::get('/speed/download-export/{jobId}', [SpeedController::class, 'exportDownload'])->name('speed.export.download');
    
    // Speed Performance
    Route::get('/speed-performance', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'index'])->name('speed-performance.index');
    Route::match(['get', 'post'], '/speed-performance/data', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'getData'])->name('speed-performance.data');
    Route::post('/speed-performance/export', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'export'])->name('speed-performance.export');

    // Speed Performance Per PC / Fleet (Settingan Fleet)
    Route::match(['get', 'post'], '/speed-performance/fleet-data', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'getFleetData'])->name('speed-performance.fleet-data');
    Route::match(['get', 'post'], '/speed-performance/fleet-export', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'exportFleet'])->name('speed-performance.fleet-export');
    Route::get('/speed-performance/fleet-settings', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'listFleetSettings'])->name('speed-performance.fleet-settings.list');
    Route::post('/speed-performance/fleet-settings', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'saveFleetSetting'])->name('speed-performance.fleet-settings.save');
    Route::post('/speed-performance/fleet-settings/import', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'importFleetSettings'])->name('speed-performance.fleet-settings.import');
    Route::post('/speed-performance/fleet-settings/copy', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'copyFleetSettings'])->name('speed-performance.fleet-settings.copy');
    Route::delete('/speed-performance/fleet-settings/{id}', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'deleteFleetSetting'])->name('speed-performance.fleet-settings.delete');
    Route::post('/speed-performance/fleet-thresholds', [App\Http\Controllers\Frontend\SpeedPerformanceController::class, 'saveFleetThresholds'])->name('speed-performance.fleet-thresholds.save');

    // Fleet Tracking & Ritasi Produksi (khusus Administrator)
    Route::middleware('admin')->group(function () {
        Route::get('/fleet-tracking', [App\Http\Controllers\Frontend\FleetTrackingController::class, 'index'])->name('fleet-tracking.index');
        Route::get('/fleet-tracking/dashboard', [App\Http\Controllers\Frontend\FleetTrackingController::class, 'dashboard'])->name('fleet-tracking.dashboard');
        Route::get('/fleet-tracking/live-positions', [App\Http\Controllers\Frontend\FleetTrackingController::class, 'livePositions'])->name('fleet-tracking.live-positions');
        Route::post('/fleet-tracking/upload-mine-plan', [App\Http\Controllers\Frontend\FleetTrackingController::class, 'uploadMinePlan'])->name('fleet-tracking.mine-plan.upload');
        Route::get('/fleet-tracking/mine-plan/{id}', [App\Http\Controllers\Frontend\FleetTrackingController::class, 'serveMinePlanFile'])->name('fleet-tracking.mine-plan.file');
        Route::get('/fleet-tracking/trips/{exca}', [App\Http\Controllers\Frontend\FleetTrackingController::class, 'trips'])->name('fleet-tracking.trips');
        Route::get('/fleet-tracking/export', [App\Http\Controllers\Frontend\FleetTrackingController::class, 'export'])->name('fleet-tracking.export');
    });
    
    // Device Management (Read-only) - Hidden, accessible via direct URL only
    Route::get('/device', [DeviceController::class, 'index'])->name('device.index');
    Route::match(['get', 'post'], '/device/data', [DeviceController::class, 'data'])->name('device.data');
    Route::get('/device/{device}', [DeviceController::class, 'show'])->name('device.show');

    // Logout
    Route::post('/logout', [App\Http\Controllers\FrontendAuthController::class, 'logout'])->name('logout');
});
