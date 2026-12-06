<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request): View
    {
        $member = $request->user();
        $today = now()->toDateString();

        // Check active schedule (today or ongoing overnight schedule from yesterday)
        $activeSchedule = WorkSchedule::query()
            ->with(['shift', 'attendance'])
            ->where('user_id', $member->id)
            ->where(function ($q) use ($today) {
                $q->whereDate('work_date', $today)
                    ->orWhere(function ($oq) {
                        $oq->where('scheduled_start_at', '<=', now())
                            ->where('scheduled_end_at', '>=', now()->subHours(4));
                    });
            })
            ->orderByDesc('work_date')
            ->first();

        $checkInWindow = $activeSchedule
            ? $this->attendanceService->getCheckInWindowState($activeSchedule)
            : null;

        $recentSchedules = WorkSchedule::query()
            ->with(['shift:id,name', 'attendance'])
            ->where('user_id', $member->id)
            ->orderByDesc('work_date')
            ->limit(7)
            ->get();

        return view('member.absensi', [
            'activeSchedule' => $activeSchedule,
            'checkInWindow' => $checkInWindow,
            'recentSchedules' => $recentSchedules,
        ]);
    }

    public function checkIn(Request $request, WorkSchedule $schedule): RedirectResponse
    {
        abort_if($schedule->user_id !== $request->user()->id, 403);

        $attendance = $this->attendanceService->checkIn($request->user(), $schedule);

        return back()->with('success', "Check-in berhasil pada {$attendance->check_in_at->format('H:i')}.");
    }

    public function checkOut(Request $request, WorkSchedule $schedule): RedirectResponse
    {
        abort_if($schedule->user_id !== $request->user()->id, 403);

        $attendance = $this->attendanceService->checkOut($request->user(), $schedule);

        return back()->with('success', "Check-out berhasil pada {$attendance->check_out_at->format('H:i')}.");
    }
}
