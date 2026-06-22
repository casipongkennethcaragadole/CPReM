<?php

use App\Http\Controllers\PrintController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['message' => 'CPReM API']));

// ── Public routes (no auth) ────────────────────────────────────────────────
Route::get('/qr/equipment/{id}', [PublicController::class, 'equipmentQr'])
    ->name('public.equipment-qr');

// ── Print routes (token-authenticated via query param) ─────────────────────
Route::get('/print/pm-records/{id}', [PrintController::class, 'pmRecord']);
Route::get('/print/reports', [PrintController::class, 'report']);