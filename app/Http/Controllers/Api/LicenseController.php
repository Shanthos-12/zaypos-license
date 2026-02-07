<?php

namespace App\Http\Controllers\Api;
use App\Models\License;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function verify(Request $request)
    {
        if ($request->header('X-App-Secret') !== config('license.app_secret')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access.'], 401);
        }

        $request->validate([
            'license_key' => 'required|string',
            'hardware_id' => 'required|string',
        ]);

        $license = License::where('license_key', $request->input('license_key'))->first();

        if (!$license) {
            return response()->json(['status' => 'invalid', 'message' => 'License key not found.'], 404);
        }

        if (!$license->is_active) {
            return response()->json(['status' => 'inactive', 'message' => 'License is inactive.'], 403);
        }

        if (now()->gt($license->expires_at)) {
            return response()->json([
                'status' => 'expired',
                'message' => 'License expired on ' . $license->expires_at->format('Y-m-d'),
            ], 403);
        }

        if (empty($license->hardware_id)) {
            $license->hardware_id = $request->input('hardware_id');
            $license->save();

            return response()->json(['status' => 'success', 'message' => 'License activated and hardware ID bound.'], 200);
        }

        if ($license->hardware_id !== $request->input('hardware_id')) {
            return response()->json([
                'status' => 'hardware_mismatch',
                'message' => 'License activated to a different hardware ID.',
            ], 403);
        }

        // Update last check timestamp
        $license->last_check = now();
        $license->save();

        return response()->json([
            'status' => 'success',
            'message' => 'License is valid.',
            'expires_at' => $license->expires_at->toDateTimeString(),
            'client_name' => $license->client_name,
            'last_check' => $license->last_check->toDateTimeString(),
        ]);
    }
    // ...existing code...

}
