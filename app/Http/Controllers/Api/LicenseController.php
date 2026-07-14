<?php

namespace App\Http\Controllers\Api;

use App\Models\License;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LicenseController extends Controller
{
    public function verify(Request $request)
    {
        if ($request->header('X-App-Secret') !== config('license.app_secret')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access.'], 401);
        }

        $request->validate([
            'license_key' => 'required|string',
            'fingerprint' => 'nullable|string|required_without:hardware_id',
            'hardware_id' => 'nullable|string|required_without:fingerprint',
            'app_version' => 'nullable|string|max:50',
            'os_info' => 'nullable|string|max:255',
        ]);

        $fingerprint = $request->input('fingerprint', $request->input('hardware_id'));
        $license = License::where('license_key', $request->input('license_key'))->first();

        if (!$license) {
            return response()->json(['status' => 'invalid', 'message' => 'License key not found.'], 404);
        }

        if ($license->status === License::STATUS_REVOKED) {
            return response()->json(['status' => 'revoked', 'message' => 'License has been revoked.'], 403);
        }

        if (!$license->is_active) {
            return response()->json(['status' => 'inactive', 'message' => 'License is inactive.'], 403);
        }

        $isSameDevice = $this->isSameDevice($license, $fingerprint);

        if ($license->expires_at && now()->gt($license->expires_at)) {
            $license->status = License::STATUS_EXPIRED;
            $license->save();

            $status = $isSameDevice ? 'expired_same_device' : 'expired_different_device';
            $message = $isSameDevice
                ? 'License expired on ' . $license->expires_at->format('Y-m-d') . '. Admin can renew this same key.'
                : 'License expired and this POS device does not match the registered hardware.';

            return response()->json([
                'status' => $status,
                'message' => $message,
                'expires_at' => $license->expires_at->toDateString(),
                'same_device' => $isSameDevice,
                'can_admin_renew' => true,
            ], 403);
        }

        if (empty($license->fingerprint)) {
            if ($license->seats_used >= $license->max_seats) {
                return response()->json([
                    'status' => 'seat_limit_reached',
                    'message' => 'No remaining seats for this license.',
                ], 403);
            }

            $license->fingerprint = $fingerprint;
            $license->hardware_id = $fingerprint;
            $license->activated_at = $license->activated_at ?? now();
            $license->status = License::STATUS_ACTIVE;
            $license->seats_used = max(1, (int) $license->seats_used);
            $license->last_check = now();
            $license->save();

            return $this->signedSuccessResponse($license, 'License activated and hardware fingerprint bound.');
        }

        if ($license->fingerprint !== $fingerprint) {
            return response()->json([
                'status' => 'fingerprint_mismatch',
                'message' => 'License is bound to different hardware.',
            ], 403);
        }

        $license->status = License::STATUS_ACTIVE;
        $license->last_check = now();
        $license->save();

        return $this->signedSuccessResponse($license, 'License is valid.');
    }

    private function signedSuccessResponse(License $license, string $message)
    {
        $payload = [
            'key' => $license->license_key,
            'client_name' => $license->client_name,
            'fingerprint' => $license->fingerprint,
            'expires_at' => optional($license->expires_at)->toDateString(),
            'max_seats' => (int) $license->max_seats,
            'seats_used' => (int) $license->seats_used,
            'activated_at' => optional($license->activated_at)->toDateTimeString(),
            'last_check' => optional($license->last_check)->toDateTimeString(),
        ];

        $signature = hash_hmac('sha256', json_encode($payload), $this->signingSecret());

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'license_payload' => $payload,
            'signature' => $signature,
            'expires_at' => optional($license->expires_at)->toDateTimeString(),
            'client_name' => $license->client_name,
            'last_check' => optional($license->last_check)->toDateTimeString(),
        ]);
    }

    private function signingSecret(): string
    {
        $key = (string) config('app.key', 'fallback-license-key');

        if (Str::startsWith($key, 'base64:')) {
            $decoded = base64_decode(Str::after($key, 'base64:'), true);

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $key;
    }

    private function isSameDevice(License $license, ?string $fingerprint): bool
    {
        if (empty($fingerprint)) {
            return false;
        }

        if (!empty($license->fingerprint)) {
            return hash_equals((string) $license->fingerprint, (string) $fingerprint);
        }

        if (!empty($license->hardware_id)) {
            return hash_equals((string) $license->hardware_id, (string) $fingerprint);
        }

        return false;
    }

}
