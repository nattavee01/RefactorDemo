<?php

namespace Database\Seeders;

use App\Models\StatusReference;
use Illuminate\Database\Seeder;

class StatusReferenceSeeder extends Seeder
{
    public function run(): void
    {
        StatusReference::firstOrCreate(['id' => 1], ['status_name' => 'รอยืนยันคำสั่งซื้อ']);
        StatusReference::firstOrCreate(['id' => 2], ['status_name' => 'ยืนยันคำสั่งซื้อ']);
    }
}
