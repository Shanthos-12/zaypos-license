<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\License;

class LicenseClientService
{
    protected $serverUrl;
    protected $appSecret;
    protected $timeout;
    protected $retryAttempts;

    public function __construct()
    {
        $this->serverUrl = config('license.server_url');
        $this->appSecret = config('license.app_secret');
        $this->timeout = config('license.timeout', 30);
        $this->retryAttempts = config('license.retry_attempts', 3);
    }

    /**
     * Activate a license key
     *
     * @param string $licenseKey
     * @param string|null $hardwareId
     * @return array
     */
    public function activate(string $licenseKey, ?string $hardwareId = null): array
    {
        try {
            // Get or generate hardware ID
            if (!$hardwareId) {
                $hardwareId = $this->getHardwareId();
            }

            // Send verification request to license server
            $response = $this->verifyWithServer($licenseKey, $hardwareId);

            $isSuccess = ($response['status'] ?? null) === true || ($response['status'] ?? null) === 'success';

            if (!$isSuccess) {
                return [
                    'status' => false,
                    'message' => $response['message'] ?? 'License verification failed',
                    'code' => $response['code'] ?? 'unknown_error',
                ];
            }

            // Store/update license locally
            $license = License::updateOrCreate(
                ['license_key' => $licenseKey],
                [
                    'hardware_id' => $hardwareId,
                    'is_active' => true,
                    'expires_at' => $response['expires_at'] ?? now()->addYear(),
                    'last_check' => now(),
                ]
            );

            return [
                'status' => true,
                'message' => 'License activated successfully',
                'code' => 'success',
                'license' => $license,
            ];

        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'License activation failed: ' . $e->getMessage(),
                'code' => 'exception',
            ];
        }
    }

    /**
     * Verify license with the server
     *
     * @param string $licenseKey
     * @param string $hardwareId
     * @return array
     */
    protected function verifyWithServer(string $licenseKey, string $hardwareId): array
    {
        $attempt = 0;

        while ($attempt < $this->retryAttempts) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withHeaders([
                        'X-App-Secret' => $this->appSecret,
                        'Accept' => 'application/json',
                    ])
                    ->post($this->serverUrl, [
                        'license_key' => $licenseKey,
                        'hardware_id' => $hardwareId,
                        'fingerprint' => $hardwareId,
                    ]);

                if ($response->successful()) {
                    return $response->json();
                }

                // If response has JSON, return it
                if ($response->json()) {
                    return $response->json();
                }

                // Otherwise return error
                return [
                    'status' => false,
                    'message' => 'Server returned status ' . $response->status(),
                    'code' => 'server_error',
                ];

            } catch (\Exception $e) {
                $attempt++;
                
                if ($attempt >= $this->retryAttempts) {
                    return [
                        'status' => false,
                        'message' => 'Connection failed after ' . $this->retryAttempts . ' attempts: ' . $e->getMessage(),
                        'code' => 'connection_error',
                    ];
                }

                // Wait before retrying
                usleep(500000); // 0.5 seconds
            }
        }

        return [
            'status' => false,
            'message' => 'Unknown error occurred',
            'code' => 'unknown_error',
        ];
    }

    /**
     * Check if heartbeat is needed
     *
     * @return bool
     */
    public function needsHeartbeat(): bool
    {
        $license = $this->getActiveLicense();
        
        if (!$license) {
            return true;
        }

        $cacheKey = 'license_heartbeat_' . $license->license_key;
        if (Cache::has($cacheKey)) {
            return false;
        }

        return now()->diffInHours($license->last_check) >= 24;
    }

    /**
     * Send heartbeat to license server
     *
     * @return array
     */
    public function sendHeartbeat(): array
    {
        $license = $this->getActiveLicense();

        if (!$license) {
            return [
                'status' => false,
                'message' => 'No active license found',
                'code' => 'no_license',
            ];
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'X-App-Secret' => $this->appSecret,
                    'Accept' => 'application/json',
                ])
                ->post($this->serverUrl . '/heartbeat', [
                    'license_key' => $license->license_key,
                    'hardware_id' => $license->hardware_id,
                ]);

            if ($response->successful()) {
                $license->last_check = now();
                $license->save();

                // Cache heartbeat for 24 hours
                Cache::put(
                    'license_heartbeat_' . $license->license_key,
                    true,
                    now()->addHours(24)
                );

                return [
                    'status' => true,
                    'message' => 'Heartbeat sent successfully',
                    'code' => 'success',
                ];
            }

            return [
                'status' => false,
                'message' => 'Server error: ' . $response->status(),
                'code' => 'server_error',
            ];

        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Heartbeat failed: ' . $e->getMessage(),
                'code' => 'exception',
            ];
        }
    }

    /**
     * Get active license from database
     *
     * @return License|null
     */
    public function getActiveLicense(): ?License
    {
        return License::where('is_active', true)
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Get license info
     *
     * @return array|null
     */
    public function getLicenseInfo(): ?array
    {
        $license = $this->getActiveLicense();

        if (!$license) {
            return null;
        }

        return [
            'license_key' => $license->license_key,
            'hardware_id' => $license->hardware_id,
            'is_active' => $license->is_active,
            'expires_at' => $license->expires_at?->toDateString(),
            'last_check' => $license->last_check?->toDateTimeString(),
        ];
    }

    /**
     * Get or generate hardware ID
     *
     * @return string
     */
    protected function getHardwareId(): string
    {
        // This should be implemented based on your hardware identification logic
        // For now, return a generated UUID
        $cacheKey = 'app_hardware_id';
        
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $hardwareId = \Illuminate\Support\Str::uuid()->toString();
        Cache::put($cacheKey, $hardwareId, now()->addYear());

        return $hardwareId;
    }
}
