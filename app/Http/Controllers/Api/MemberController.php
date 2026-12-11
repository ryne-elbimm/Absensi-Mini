<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\LeaveRequest;
use App\Models\TaskAssignment;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\LeaveRequestService;
use App\Services\TaskManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MemberController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly LeaveRequestService $leaveService,
        private readonly TaskManagementService $taskService,
    ) {}

    private function ensureMember(Request $request): void
    {
        abort_unless($request->user()?->isMember(), 403, 'Akses khusus Member.');
    }

    public function dashboard(Request $request)
    {
        $this->ensureMember($request);

        $user = $request->user();
        $today = now()->toDateString();

        $schedule = $user->workSchedules()
            ->with(['shift', 'attendance'])
            ->whereDate('work_date', $today)
            ->first();

        $assignments = $schedule
            ? $schedule->taskAssignments()
                ->where('user_id', $user->id)
                ->get()
            : collect();

        $announcement = Announcement::published()
            ->latest('published_at')
            ->first();

        return response()->json([
            'user' => $user,
            'today_schedule' => $schedule,
            'tasks' => [
                'total' => $assignments->count(),
                'completed' => $assignments->where(
                    'status',
                    TaskAssignment::STATUS_COMPLETED
                )->count(),
                'pending' => $assignments->where(
                    'status',
                    TaskAssignment::STATUS_PENDING
                )->count(),
            ],
            'latest_announcement' => $announcement,
            'departments' => $user->activeDepartments()->get(),
        ]);
    }

    public function attendance(Request $request)
    {
        $this->ensureMember($request);

        $user = $request->user();
        $today = now()->toDateString();

        $schedule = WorkSchedule::query()
            ->with(['shift', 'attendance'])
            ->where('user_id', $user->id)
            ->where(function ($query) use ($today) {
                $query->whereDate('work_date', $today)
                    ->orWhere(function ($query) {
                        $query->where('scheduled_start_at', '<=', now())
                            ->where('scheduled_end_at', '>=', now()->subHours(4));
                    });
            })
            ->orderByDesc('work_date')
            ->first();

        $recent = WorkSchedule::query()
            ->with(['shift:id,name', 'attendance'])
            ->where('user_id', $user->id)
            ->orderByDesc('work_date')
            ->limit(7)
            ->get();

        return response()->json([
            'active_schedule' => $schedule,
            'check_in_window' => $schedule
                ? $this->attendanceService->getCheckInWindowState($schedule)
                : null,
            'recent_schedules' => $recent,
        ]);
    }

    public function checkIn(Request $request, WorkSchedule $schedule)
    {
        $this->ensureMember($request);

        abort_unless($schedule->user_id === $request->user()->id, 403);

        $attendance = $this->attendanceService->checkIn(
            $request->user(),
            $schedule
        );

        return response()->json([
            'message' => 'Check-in berhasil.',
            'attendance' => $attendance,
        ]);
    }

    public function checkOut(Request $request, WorkSchedule $schedule)
    {
        $this->ensureMember($request);

        abort_unless($schedule->user_id === $request->user()->id, 403);

        $attendance = $this->attendanceService->checkOut(
            $request->user(),
            $schedule
        );

        return response()->json([
            'message' => 'Check-out berhasil.',
            'attendance' => $attendance,
        ]);
    }

    public function history(Request $request)
    {
        $this->ensureMember($request);

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');

        $schedules = WorkSchedule::query()
            ->with(['shift:id,name,is_overnight', 'attendance'])
            ->where('user_id', $request->user()->id)
            ->where('work_date', 'like', "{$month}%")
            ->orderByDesc('work_date')
            ->paginate(15);

        $leaves = LeaveRequest::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'month' => $month,
            'schedules' => $schedules,
            'leave_requests' => $leaves,
        ]);
    }

    public function leaves(Request $request)
    {
        $this->ensureMember($request);

        $leaves = LeaveRequest::query()
            ->where('user_id', $request->user()->id)
            ->with('reviewer:id,name')
            ->latest()
            ->paginate(15);

        return response()->json($leaves);
    }

    public function storeLeave(Request $request)
    {
        $this->ensureMember($request);

        $validated = $request->validate([
            'type' => ['required', 'in:izin,sakit'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $leave = $this->leaveService->submit(
            $request->user(),
            $validated
        );

        return response()->json([
            'message' => 'Pengajuan izin berhasil dikirim.',
            'leave' => $leave,
        ], 201);
    }

    public function tasks(Request $request)
    {
        $this->ensureMember($request);

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        $schedule = WorkSchedule::query()
            ->with('shift:id,name')
            ->where('user_id', $request->user()->id)
            ->whereDate('work_date', $date)
            ->first();

        $assignments = $schedule
            ? TaskAssignment::query()
                ->with(['task.departments:id,name'])
                ->where('work_schedule_id', $schedule->id)
                ->where('user_id', $request->user()->id)
                ->orderBy('status')
                ->orderBy('id')
                ->get()
            : collect();

        $total = $assignments->count();
        $completed = $assignments->where(
            'status',
            TaskAssignment::STATUS_COMPLETED
        )->count();

        return response()->json([
            'date' => $date,
            'schedule' => $schedule,
            'assignments' => $assignments,
            'total' => $total,
            'completed' => $completed,
            'is_shift_complete' => $total > 0 && $completed === $total,
        ]);
    }

    public function toggleTask(Request $request, TaskAssignment $assignment)
    {
        $this->ensureMember($request);

        Gate::authorize('update', $assignment);

        $updated = $this->taskService->toggleAssignmentStatus(
            $assignment,
            $request->user()
        );

        return response()->json([
            'message' => 'Status tugas berhasil diperbarui.',
            'assignment' => $updated,
        ]);
    }

    public function announcements(Request $request)
    {
        $this->ensureMember($request);

        $announcements = Announcement::published()
            ->with('creator:id,name')
            ->latest('published_at')
            ->paginate(10);

        return response()->json($announcements);
    }
}
