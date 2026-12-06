<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\TaskAssignment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $todaySchedule = $user->workSchedules()
            ->with(['shift', 'attendance'])
            ->whereDate('work_date', $today)
            ->first();

        $pendingTasksCount = $todaySchedule
            ? $todaySchedule->taskAssignments()->where('status', TaskAssignment::STATUS_PENDING)->count()
            : 0;

        $totalTasksCount = $todaySchedule
            ? $todaySchedule->taskAssignments()->count()
            : 0;

        $latestAnnouncement = Announcement::query()
            ->published()
            ->latest('published_at')
            ->first();

        $departments = $user->activeDepartments()->get();

        return view('member.beranda', [
            'user' => $user,
            'todaySchedule' => $todaySchedule,
            'pendingTasksCount' => $pendingTasksCount,
            'totalTasksCount' => $totalTasksCount,
            'latestAnnouncement' => $latestAnnouncement,
            'departments' => $departments,
        ]);
    }
}
