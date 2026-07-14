<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\LicenseManagementController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Services\LicenseClientService;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/home', [HomeController::class, 'index'])
    ->middleware('auth')
    ->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/admin/licenses', [LicenseManagementController::class, 'index'])->name('admin.licenses.index');
    Route::post('/admin/licenses', [LicenseManagementController::class, 'store'])->name('admin.licenses.store');
    Route::post('/admin/licenses/{license}/renew', [LicenseManagementController::class, 'renew'])->name('admin.licenses.renew');
});

// Test route for license client service
Route::get('/test-license', function () {
    $service = app(LicenseClientService::class);
    
    $output = "=== LICENSE SERVER TEST ===\n\n";
    
    // Get a license key from database
    $testLicense = \App\Models\License::first();
    
    if (!$testLicense) {
        return response("<pre>ERROR: No licenses found in database!\n\nRun: php artisan db:seed --class=LicenseSeeder</pre>");
    }
    
    $licenseKey = $testLicense->license_key;
    $output .= "Testing with license key: {$licenseKey}\n\n";
    
    // 1. Test activation
    $output .= "=== Testing License Activation ===\n";
    $result = $service->activate($licenseKey);
    $output .= "Status: " . ($result['status'] ? 'SUCCESS' : 'FAILED') . "\n";
    $output .= "Message: " . $result['message'] . "\n";
    $output .= "Code: " . $result['code'] . "\n\n";
    
    // 2. Check stored license info
    $output .= "=== License Info Stored ===\n";
    $licenseInfo = $service->getLicenseInfo();
    if ($licenseInfo) {
        $output .= "License Key: " . $licenseInfo['license_key'] . "\n";
        $output .= "Hardware ID: " . $licenseInfo['hardware_id'] . "\n";
        $output .= "Active: " . ($licenseInfo['is_active'] ? 'YES' : 'NO') . "\n";
        $output .= "Expires: " . $licenseInfo['expires_at'] . "\n";
        $output .= "Last Check: " . ($licenseInfo['last_check'] ?? 'Never') . "\n";
    } else {
        $output .= "No license info stored\n";
    }
    $output .= "\n";
    
    // 3. Heartbeat status
    $output .= "=== Heartbeat Status ===\n";
    $needsHeartbeat = $service->needsHeartbeat();
    $output .= "Needs Heartbeat: " . ($needsHeartbeat ? "YES" : "NO") . "\n\n";
    
    // 4. Test invalid license
    $output .= "=== Testing Invalid License ===\n";
    $invalidResult = $service->activate('INVALID-KEY-12345');
    $output .= "Status: " . ($invalidResult['status'] ? 'SUCCESS' : 'FAILED') . "\n";
    $output .= "Message: " . $invalidResult['message'] . "\n";
    $output .= "Code: " . $invalidResult['code'] . "\n\n";
    
    // 5. Configuration check
    $output .= "=== Configuration ===\n";
    $output .= "Server URL: " . config('license.server_url') . "\n";
    $output .= "App Secret: " . (strlen(config('license.app_secret')) > 0 ? 'SET (' . strlen(config('license.app_secret')) . ' chars)' : 'NOT SET') . "\n";
    $output .= "Timeout: " . config('license.timeout') . "s\n";
    $output .= "Retry Attempts: " . config('license.retry_attempts') . "\n\n";
    
    $output .= "=== TEST COMPLETE ===\n";
    
    return response("<pre>{$output}</pre>");
});
