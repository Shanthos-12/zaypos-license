<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LicenseController;

Route::prefix('license')->group(function () {
    Route::post('/verify', [LicenseController::class, 'verify']);
});
