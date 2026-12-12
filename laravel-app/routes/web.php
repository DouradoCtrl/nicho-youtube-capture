<?php

use App\Http\Controllers\CompetitorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\NicheController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/discover', [DiscoveryController::class, 'index'])->name('discover.index');
Route::get('/niches', [NicheController::class, 'index'])->name('niches.index');
Route::get('/niches/{niche}', [NicheController::class, 'show'])->name('niches.show');
Route::get('/competitors', [CompetitorController::class, 'index'])->name('competitors.index');
Route::get('/competitors/{channel}', [CompetitorController::class, 'show'])->name('competitors.show');
