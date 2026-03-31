<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@oms.local'],
            [
                'first_name' => 'Admin',
                'last_name'  => 'OMS',
                'phone'      => '0000000000',
                'password'   => Hash::make('Admin@1234'),
                'role'       => 'admin',
            ]
        );
    }
}
