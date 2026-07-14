<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LicenseManagementController extends Controller
{
    public function index()
    {
        $licenses = License::query()
            ->latest('id')
            ->paginate(20);

        return view('licenses.index', compact('licenses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:120',
            'expires_at' => 'required|date|after_or_equal:today',
            'max_seats' => 'required|integer|min:1|max:25',
            'customer_notes' => 'nullable|string|max:1000',
        ]);

        $license = License::create([
            'client_name' => $validated['client_name'],
            'expires_at' => $validated['expires_at'],
            'max_seats' => $validated['max_seats'],
            'customer_notes' => $validated['customer_notes'] ?? null,
            'status' => License::STATUS_PENDING,
            'is_active' => true,
            'seats_used' => 0,
            'hardware_id' => null,
            'fingerprint' => null,
            'activated_at' => null,
        ]);

        return redirect()
            ->route('admin.licenses.index')
            ->with('created_key', $license->license_key)
            ->with('success', 'License key created and ready for first activation.');
    }

    public function renew(Request $request, License $license)
    {
        if ($license->status === License::STATUS_REVOKED) {
            return redirect()
                ->route('admin.licenses.index')
                ->withErrors(['renew' => 'Revoked license cannot be renewed.']);
        }

        $validated = $request->validate([
            'mode' => ['required', Rule::in(['extend_year', 'set_date'])],
            'renew_until' => ['nullable', 'date', 'after:today'],
        ]);

        $currentExpiry = $license->expires_at;

        if ($validated['mode'] === 'extend_year') {
            $baseDate = $currentExpiry && $currentExpiry->isFuture()
                ? $currentExpiry->copy()
                : now();

            $newExpiry = $baseDate->addYear()->endOfDay();
        } else {
            if (empty($validated['renew_until'])) {
                return redirect()
                    ->route('admin.licenses.index')
                    ->withErrors(['renew' => 'Please choose a new expiry date.']);
            }

            $newExpiry = now()->parse($validated['renew_until'])->endOfDay();

            if ($currentExpiry && $newExpiry->lessThanOrEqualTo($currentExpiry)) {
                return redirect()
                    ->route('admin.licenses.index')
                    ->withErrors(['renew' => 'New expiry must be later than current expiry date.']);
            }
        }

        $license->expires_at = $newExpiry;
        $license->is_active = true;
        $license->status = License::STATUS_ACTIVE;
        $license->save();

        return redirect()
            ->route('admin.licenses.index')
            ->with('success', 'License renewed successfully. Same key remains valid with updated expiry date.');
    }
}
