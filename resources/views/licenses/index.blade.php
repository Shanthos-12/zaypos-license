<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>License Manager</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900">
<div class="max-w-7xl mx-auto p-6 space-y-6">
    <h1 class="text-2xl font-semibold">Centralized License Manager</h1>

    @if(session('success'))
        <div class="rounded border border-green-300 bg-green-50 p-3 text-green-800">
            <p>{{ session('success') }}</p>
            @if(session('created_key'))
                <p class="mt-1 font-semibold">Generated Key: {{ session('created_key') }}</p>
            @endif
        </div>
    @endif

    @if($errors->any())
        <div class="rounded border border-red-300 bg-red-50 p-3 text-red-800">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rounded bg-white shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Create License Key</h2>
        <form method="POST" action="{{ route('admin.licenses.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1">Company Name</label>
                <input name="client_name" value="{{ old('client_name') }}" required class="w-full border rounded px-3 py-2" />
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Expires At</label>
                <input type="date" name="expires_at" value="{{ old('expires_at') }}" required class="w-full border rounded px-3 py-2" />
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Max Seats</label>
                <input type="number" min="1" max="25" name="max_seats" value="{{ old('max_seats', 1) }}" required class="w-full border rounded px-3 py-2" />
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Notes</label>
                <input name="customer_notes" value="{{ old('customer_notes') }}" class="w-full border rounded px-3 py-2" />
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="bg-black text-white px-4 py-2 rounded">Create Unique License</button>
            </div>
        </form>
    </section>

    <section class="rounded bg-white shadow p-6 overflow-x-auto">
        <h2 class="text-lg font-semibold mb-4">Issued Licenses</h2>
        <table class="min-w-full text-sm">
            <thead>
            <tr class="border-b bg-gray-50">
                <th class="text-left p-2">Key</th>
                <th class="text-left p-2">Company</th>
                <th class="text-left p-2">Status</th>
                <th class="text-left p-2">Fingerprint / Hardware</th>
                <th class="text-left p-2">Seats</th>
                <th class="text-left p-2">Activated At</th>
                <th class="text-left p-2">Expires At</th>
                <th class="text-left p-2">Last Check</th>
                <th class="text-left p-2">Renew</th>
            </tr>
            </thead>
            <tbody>
            @forelse($licenses as $license)
                <tr class="border-b">
                    <td class="p-2 font-mono">{{ $license->license_key }}</td>
                    <td class="p-2">{{ $license->client_name }}</td>
                    <td class="p-2 uppercase">
                        @if($license->status === 'active')
                            <span class="inline-block rounded bg-green-100 text-green-800 px-2 py-1 text-xs">ACTIVE</span>
                        @elseif($license->status === 'expired')
                            <span class="inline-block rounded bg-red-100 text-red-800 px-2 py-1 text-xs">EXPIRED</span>
                        @elseif($license->status === 'revoked')
                            <span class="inline-block rounded bg-gray-200 text-gray-800 px-2 py-1 text-xs">REVOKED</span>
                        @else
                            <span class="inline-block rounded bg-yellow-100 text-yellow-800 px-2 py-1 text-xs">{{ strtoupper($license->status) }}</span>
                        @endif
                    </td>
                    <td class="p-2">{{ $license->fingerprint ?? $license->hardware_id ?? 'Unbound' }}</td>
                    <td class="p-2">{{ $license->seats_used }}/{{ $license->max_seats }}</td>
                    <td class="p-2">{{ optional($license->activated_at)->toDateTimeString() ?? '-' }}</td>
                    <td class="p-2">{{ optional($license->expires_at)->toDateTimeString() ?? '-' }}</td>
                    <td class="p-2">{{ optional($license->last_check)->toDateTimeString() ?? '-' }}</td>
                    <td class="p-2 min-w-[280px]">
                        @if($license->status === 'revoked')
                            <span class="text-xs text-gray-500">Revoked cannot be renewed</span>
                        @else
                            <form method="POST" action="{{ route('admin.licenses.renew', $license) }}" class="flex flex-col gap-2">
                                @csrf
                                <input
                                    type="date"
                                    name="renew_until"
                                    min="{{ now()->addDay()->toDateString() }}"
                                    value="{{ optional($license->expires_at)->isFuture() ? optional($license->expires_at)->addYear()->toDateString() : now()->addYear()->toDateString() }}"
                                    class="border rounded px-2 py-1"
                                />
                                <div class="flex gap-2">
                                    <button type="submit" name="mode" value="set_date" class="bg-blue-600 text-white px-2 py-1 rounded text-xs">Set New Expiry</button>
                                    <button type="submit" name="mode" value="extend_year" class="bg-black text-white px-2 py-1 rounded text-xs">+1 Year</button>
                                </div>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="p-4 text-center text-gray-500">No licenses created yet.</td>
                </tr>
            @endforelse
            </tbody>
        </table>

        <div class="mt-4">{{ $licenses->links() }}</div>
    </section>
</div>
</body>
</html>
