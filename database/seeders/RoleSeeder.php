<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Farmer',
                'slug' => 'farmer',
                'description' => 'Pengguna yang menjual hasil pertanian.',
            ],
            [
                'name' => 'Buyer',
                'slug' => 'buyer',
                'description' => 'Pengguna yang membeli hasil pertanian.',
            ],
            [
                'name' => 'Reseller',
                'slug' => 'reseller',
                'description' => 'Pengguna yang membeli dan menjual kembali hasil pertanian.',
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Pengelola platform PANEMU.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }
    }
}
