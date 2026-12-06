<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'store_name', 'value' => 'Toserba Absensi Mini', 'group' => 'general'],
            ['key' => 'late_tolerance_minutes', 'value' => '10', 'group' => 'attendance'],
            ['key' => 'checkin_window_before_minutes', 'value' => '60', 'group' => 'attendance'],
            ['key' => 'checkout_window_after_minutes', 'value' => '240', 'group' => 'attendance'],
        ];

        foreach ($settings as $setting) {
            Setting::setValue($setting['key'], $setting['value'], $setting['group']);
        }
    }
}
