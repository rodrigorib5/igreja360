<?php

use App\Http\Controllers\Admin\ChurchController;
use App\Http\Controllers\Admin\ChurchFeatureController;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureSuperAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('churches', [ChurchController::class, 'index'])->name('churches.index');
        Route::put('churches/{church}/features', [ChurchFeatureController::class, 'update'])->name('churches.features.update');
    });
