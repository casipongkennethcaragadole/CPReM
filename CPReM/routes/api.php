<?php

use App\Http\Controllers\Api\AccountableOfficerController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChecklistTemplateController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\EquipmentTypeController;
use App\Http\Controllers\Api\OfficeController;
use App\Http\Controllers\Api\PmRecordController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────────────────────────
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/equipment-types/{slug}/checklist-template',
    [ChecklistTemplateController::class, 'byEquipmentType']);

// PM Record print view (HTML page, token verified inside controller)
Route::get('/pm-records/{pmRecord}/print',
    [\App\Http\Controllers\PmRecordPrintController::class, 'print'])
    ->name('pm-records.print');

// ── Authenticated ─────────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::get  ('/me',              [AuthController::class, 'me']);
        Route::post ('/logout',          [AuthController::class, 'logout']);
        Route::post ('/logout-all',      [AuthController::class, 'logoutAll']);
        Route::post ('/change-password', [AuthController::class, 'changePassword']);
    });

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Reports
    Route::get('/reports', [ReportController::class, 'index']);

    // Equipment types
    Route::apiResource('equipment-types', EquipmentTypeController::class);

    // Checklist Templates management
    Route::apiResource('checklist-templates', ChecklistTemplateController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    // Offices
    Route::apiResource('offices', OfficeController::class);

    // Users
    Route::apiResource('users', UserController::class);

    // Accountable Officers
    Route::apiResource('accountable-officers', AccountableOfficerController::class);

    // Equipment
    Route::apiResource('equipment', EquipmentController::class);

    // PM Records — per equipment history
    Route::get(
        'equipment/{equipment}/pm-records',
        [PmRecordController::class, 'byEquipment']
    )->name('equipment.pm-records.index');

    // PM Records — acknowledge
    Route::post(
        'pm-records/{pm_record}/acknowledge',
        [PmRecordController::class, 'acknowledge']
    )->name('pm-records.acknowledge');

    // PM Records — full CRUD
    Route::apiResource('pm-records', PmRecordController::class)
        ->only(['index', 'store', 'show', 'update']);
});