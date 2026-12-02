<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\EstimateController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::resource('projects.estimates.bills', BillController::class)->only(['create', 'store', 'show', 'update'])->scoped();
    Route::resource('projects', ProjectController::class)->except('destroy');
    Route::resource('projects.estimates', EstimateController::class)->only(['create', 'store', 'show', 'edit', 'update'])->scoped();
});
