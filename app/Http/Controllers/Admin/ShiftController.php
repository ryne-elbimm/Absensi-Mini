<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShiftRequest;
use App\Http\Requests\Admin\UpdateShiftRequest;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $shifts = Shift::query()
            ->orderByDesc('is_active')
            ->orderBy('start_time')
            ->get();

        return view('admin.shifts.index', [
            'shifts' => $shifts,
        ]);
    }

    public function store(StoreShiftRequest $request): RedirectResponse
    {
        $start = $request->validated('start_time');
        $end = $request->validated('end_time');

        $shift = Shift::query()->create([
            'name' => trim($request->validated('name')),
            'start_time' => $start.':00',
            'end_time' => $end.':00',
            'is_overnight' => $end <= $start,
            'is_active' => true,
        ]);

        return back()->with('success', "Shift {$shift->name} berhasil ditambahkan.");
    }

    public function update(UpdateShiftRequest $request, Shift $shift): RedirectResponse
    {
        $start = $request->validated('start_time');
        $end = $request->validated('end_time');

        $shift->update([
            'name' => trim($request->validated('name')),
            'start_time' => $start.':00',
            'end_time' => $end.':00',
            'is_overnight' => $end <= $start,
        ]);

        return back()->with('success', "Template shift {$shift->name} diperbarui. Jadwal historis tetap dipertahankan.");
    }

    public function toggleActive(Shift $shift): RedirectResponse
    {
        $shift->update(['is_active' => ! $shift->is_active]);
        $label = $shift->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Shift {$shift->name} berhasil {$label}.");
    }
}
