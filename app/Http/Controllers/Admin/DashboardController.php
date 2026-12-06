<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->toDateString();

        $activeMembersCount = User::query()
            ->active()
            ->role(User::ROLE_MEMBER)
            ->count();

        $scheduledTodayCount = WorkSchedule::query()
            ->whereDate('work_date', $today)
            ->whereHas('user', fn ($q) => $q->active())
            ->count();

        $presentTodayCount = Attendance::query()
            ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])
            ->whereHas('workSchedule', fn ($q) => $q
                ->whereDate('work_date', $today)
                ->whereHas('user', fn ($uq) => $uq->active()))
            ->count();

        $pendingTasksTodayCount = TaskAssignment::query()
            ->where('status', TaskAssignment::STATUS_PENDING)
            ->whereHas('workSchedule', fn ($q) => $q->whereDate('work_date', $today))
            ->whereHas('user', fn ($q) => $q->active())
            ->count();

        $completedTasksTodayCount = TaskAssignment::query()
            ->where('status', TaskAssignment::STATUS_COMPLETED)
            ->whereHas('workSchedule', fn ($q) => $q->whereDate('work_date', $today))
            ->whereHas('user', fn ($q) => $q->active())
            ->count();

        $pendingLeavesCount = LeaveRequest::query()
            ->where('status', LeaveRequest::STATUS_PENDING)
            ->count();

        $todaySchedules = WorkSchedule::query()
            ->with(['user:id,name,identity_number', 'shift:id,name', 'attendance'])
            ->whereDate('work_date', $today)
            ->whereHas('user', fn ($q) => $q->active())
            ->orderBy('scheduled_start_at')
            ->limit(8)
            ->get();

        $latestPendingLeaves = LeaveRequest::query()
            ->with('user:id,name,identity_number')
            ->where('status', LeaveRequest::STATUS_PENDING)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'activeMembersCount' => $activeMembersCount,
            'scheduledTodayCount' => $scheduledTodayCount,
            'presentTodayCount' => $presentTodayCount,
            'pendingTasksTodayCount' => $pendingTasksTodayCount,
            'completedTasksTodayCount' => $completedTasksTodayCount,
            'pendingLeavesCount' => $pendingLeavesCount,
            'todaySchedules' => $todaySchedules,
            'latestPendingLeaves' => $latestPendingLeaves,
        ]);
    }
}
