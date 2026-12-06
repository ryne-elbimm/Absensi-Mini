<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualAttendanceRequest;
use App\Http\Requests\Admin\ReviewLeaveRequest;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceLeaveController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly LeaveRequestService $leaveService,
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'absensi') === 'izin' ? 'izin' : 'absensi';
        $date = $request->query('date', now()->toDateString());
        $search = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');
        $shiftId = $request->query('shift_id');
        $attendanceStatus = $request->query('attendance_status');
        $leaveStatus = $request->query('leave_status');
        $leaveType = $request->query('leave_type');

        $schedules = WorkSchedule::query()
            ->with(['user.activeDepartments:id,name', 'shift:id,name', 'attendance'])
            ->when($date, fn ($q) => $q->whereDate('work_date', $date))
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('identity_number', 'like', "%{$search}%")))
            ->when($departmentId, fn ($q) => $q->whereHas('user.activeDepartments', fn ($dq) => $dq->where('departments.id', $departmentId)))
            ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
            ->when($attendanceStatus === 'none', fn ($q) => $q->doesntHave('attendance'))
            ->when($attendanceStatus && $attendanceStatus !== 'none', fn ($q) => $q->whereHas('attendance', fn ($aq) => $aq->where('status', $attendanceStatus)))
            ->orderBy('scheduled_start_at')
            ->paginate(20, ['*'], 'absensi_page')
            ->withQueryString();

        $leaveRequests = LeaveRequest::query()
            ->with(['user:id,name,identity_number', 'reviewer:id,name'])
            ->when($leaveStatus, fn ($q) => $q->where('status', $leaveStatus))
            ->when($leaveType, fn ($q) => $q->where('type', $leaveType))
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('identity_number', 'like', "%{$search}%")))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'izin_page')
            ->withQueryString();

        $pendingLeavesCount = LeaveRequest::query()->where('status', LeaveRequest::STATUS_PENDING)->count();

        return view('admin.attendance_leave.index', [
            'tab' => $tab,
            'date' => $date,
            'search' => $search,
            'departmentId' => $departmentId,
            'shiftId' => $shiftId,
            'attendanceStatus' => $attendanceStatus,
            'leaveStatus' => $leaveStatus,
            'leaveType' => $leaveType,
            'schedules' => $schedules,
            'leaveRequests' => $leaveRequests,
            'pendingLeavesCount' => $pendingLeavesCount,
            'departments' => Department::query()->active()->orderBy('name')->get(['id', 'name']),
            'shifts' => Shift::query()->orderBy('start_time')->get(['id', 'name']),
        ]);
    }

    public function showAttendance(WorkSchedule $schedule): View
    {
        $schedule->load(['user', 'shift', 'attendance.logs.actor']);

        return view('admin.attendance_leave.attendance_show', [
            'schedule' => $schedule,
        ]);
    }

    public function manualUpsert(ManualAttendanceRequest $request, WorkSchedule $schedule): RedirectResponse
    {
        $this->attendanceService->manualUpsert($schedule, $request->validated(), $request->user());

        return redirect()
            ->route('admin.attendances.show', $schedule)
            ->with('success', 'Catatan absensi berhasil disimpan dan dicatat ke log audit.');
    }

    public function showLeave(LeaveRequest $leave): View
    {
        $leave->load(['user.activeDepartments:id,name', 'reviewer:id,name', 'workSchedules.shift']);

        $affectedSchedules = WorkSchedule::query()
            ->with(['shift', 'attendance'])
            ->where('user_id', $leave->user_id)
            ->whereDate('work_date', '>=', $leave->start_date)
            ->whereDate('work_date', '<=', $leave->end_date)
            ->orderBy('work_date')
            ->get();

        return view('admin.attendance_leave.leave_show', [
            'leave' => $leave,
            'affectedSchedules' => $affectedSchedules,
        ]);
    }

    public function approveLeave(ReviewLeaveRequest $request, LeaveRequest $leave): RedirectResponse
    {
        $this->leaveService->approve($leave, $request->user(), $request->validated('review_note'));

        return redirect()
            ->route('admin.leaves.show', $leave)
            ->with('success', 'Pengajuan izin berhasil disetujui.');
    }

    public function rejectLeave(ReviewLeaveRequest $request, LeaveRequest $leave): RedirectResponse
    {
        $this->leaveService->reject($leave, $request->user(), $request->validated('review_note'));

        return redirect()
            ->route('admin.leaves.show', $leave)
            ->with('success', 'Pengajuan izin telah ditolak.');
    }
}
