<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DevSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenantId = (string) Str::uuid();
        DB::table('tenants')->insert([
            'id' => $tenantId,
            'name' => 'Demo Salon',
            'slug' => 'demo-salon',
            'timezone' => 'Australia/Melbourne',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        User::query()->updateOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'tenant_id' => $tenantId,
            ]
        );

        // Create test services
        $service1Id = (string) Str::uuid();
        $service2Id = (string) Str::uuid();
        DB::table('services')->insert([
            [
                'id' => $service1Id,
                'tenant_id' => $tenantId,
                'name' => 'Haircut',
                'duration_minutes' => 30,
                'price_cents' => 5000,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $service2Id,
                'tenant_id' => $tenantId,
                'name' => 'Haircut + Wash',
                'duration_minutes' => 45,
                'price_cents' => 7500,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Create test staff
        $staff1Id = (string) Str::uuid();
        $staff2Id = (string) Str::uuid();
        DB::table('staff')->insert([
            [
                'id' => $staff1Id,
                'tenant_id' => $tenantId,
                'name' => 'Jane Doe',
                'email' => 'jane@demo.com',
                'phone' => '+61400000001',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $staff2Id,
                'tenant_id' => $tenantId,
                'name' => 'John Smith',
                'email' => 'john@demo.com',
                'phone' => '+61400000002',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Link staff to services
        DB::table('service_staff')->insert([
            [
                'tenant_id' => $tenantId,
                'service_id' => $service1Id,
                'staff_id' => $staff1Id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tenant_id' => $tenantId,
                'service_id' => $service1Id,
                'staff_id' => $staff2Id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tenant_id' => $tenantId,
                'service_id' => $service2Id,
                'staff_id' => $staff1Id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
