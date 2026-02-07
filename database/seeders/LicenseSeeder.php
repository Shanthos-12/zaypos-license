<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\License;

class LicenseSeeder extends Seeder
{
    public function run(): void
    {
        // Clear existing test data
        License::where('license_key', 'LIKE', 'TEST-%')->delete();
        
        // Create test licenses
        License::create([
            'license_key' => 'TEST-1234-5678-ABCD',
            'client_name' => 'Test Shop',
            'hardware_id' => null,
            'expires_at' => now()->addYear(),
            'is_active' => true,
        ]);
        
        License::create([
            'license_key' => 'TEST-9999-8888-7777',
            'client_name' => 'Another Test Shop',
            'hardware_id' => null,
            'expires_at' => now()->addMonths(6),
            'is_active' => true,
        ]);
        
        License::create([
            'license_key' => 'TEST-EXPIRED-KEY-1',
            'client_name' => 'Expired License Test',
            'hardware_id' => null,
            'expires_at' => now()->subDays(30),
            'is_active' => false,
        ]);
        
        $this->command->info('✅ Created 3 test licenses');
    }
}
