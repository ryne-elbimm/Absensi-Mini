<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'storeName' => Setting::getValue('store_name', 'Toserba Absensi Mini'),
            'checkinBefore' => Setting::getValue('checkin_window_before_minutes', '60'),
            'lateTolerance' => Setting::getValue('late_tolerance_minutes', '10'),
            'checkoutAfter' => Setting::getValue('checkout_window_after_minutes', '240'),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Setting::setValue('store_name', trim($data['store_name']), 'general');
        Setting::setValue('checkin_window_before_minutes', $data['checkin_window_before_minutes'], 'attendance');
        Setting::setValue('late_tolerance_minutes', $data['late_tolerance_minutes'], 'attendance');
        Setting::setValue('checkout_window_after_minutes', $data['checkout_window_after_minutes'], 'attendance');

        return back()->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}
