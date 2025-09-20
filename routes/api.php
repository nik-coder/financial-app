<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;

Route::get('/dashboard/overview', [DashboardController::class, 'overview']);
Route::get('/dashboard/revenue-over-time', [DashboardController::class, 'revenueOverTime']);
Route::get('/dashboard/revenue-by-property', [DashboardController::class, 'revenueByProperty']);
Route::get('/dashboard/lost-income', [DashboardController::class, 'lostIncome']);
Route::get('/dashboard/reviews-over-time', [DashboardController::class, 'reviewsOverTime']);
Route::get('/dashboard/lead-time', [DashboardController::class, 'leadTime']);
