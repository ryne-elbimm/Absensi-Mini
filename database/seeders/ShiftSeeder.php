<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        $shifts = [
            ['name' => 'Pagi', 'start_time' => '07:00:00', 'end_time' => '14:00:00', 'is_overnight' => false],
            ['name' => 'Siang', 'start_time' => '14:00:00', 'end_time' => '21:00:00', 'is_overnight' => false],
            ['name' => 'Sore sampai Isya', 'start_time' => '16:00:00', 'end_time' => '20:00:00', 'is_overnight' => false],
            ['name' => 'Malam sampai tengah malam', 'start_time' => '19:00:00', 'end_time' => '23:59:00', 'is_overnight' => false],
            ['name' => 'Tengah malam sampai pagi', 'start_time' => '23:00:00', 'end_time' => '07:00:00', 'is_overnight' => true],
        ];

        foreach ($shifts as $shift) {
            Shift::query()->updateOrCreate(
                ['name' => $shift['name']],
                [
                    'start_time' => $shift['start_time'],
                    'end_time' => $shift['end_time'],
                    'is_overnight' => $shift['is_overnight'],
                    'is_active' => true,
                ]
            );
        }
    }
}
