<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualAttendanceRequest;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\ReviewLeaveRequest;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Http\Requests\Admin\StoreTaskRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateAnnouncementRequest;
use App\Http\Requests\Admin\UpdateTaskRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\DepartmentService;
use App\Services\LeaveRequestService;
use App\Services\ReportService;
use App\Services\TaskManagementService;
use App\Services\UserManagementService;
use App\Services\WorkScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function __construct(
        private UserManagementService $userService,
        private AttendanceService $attendanceService,
        private LeaveRequestService $leaveService,
        private TaskManagementService $taskService,
        private WorkScheduleService $scheduleService,
        private DepartmentService $departmentService,
        private ReportService $reportService,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    public function dashboard()
    {
        $today = today();

        $schedules = WorkSchedule::with('attendance')
            ->whereDate('work_date', $today);

        $present = (clone $schedules)
            ->whereHas('attendance', fn ($q) => $q->whereIn('status', ['present', 'late'])
            )->count();

        return response()->json([
            'members' => User::active()->role(User::ROLE_MEMBER)->count(),
            'schedules_today' => (clone $schedules)->count(),
            'present_today' => $present,
            'pending_tasks' => DB::table('task_assignments')
                ->where('status', 'pending')
                ->whereDate('created_at', $today)
                ->count(),
            'completed_tasks' => DB::table('task_assignments')
                ->where('status', 'completed')
                ->whereDate('created_at', $today)
                ->count(),
            'pending_leaves' => LeaveRequest::where('status', 'pending')->count(),
            'latest_schedules' => WorkSchedule::with([
                'user',
                'shift',
                'attendance',
            ])->whereDate('work_date', $today)
                ->latest()
                ->limit(8)
                ->get(),
            'latest_pending_leaves' => LeaveRequest::with('user')
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | USERS
    |--------------------------------------------------------------------------
    */

    public function users(Request $request)
    {
        $query = User::with('activeDepartments');

        if ($request->filled('q')) {
            $search = $request->q;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->status === 'active') {
            $query->where('is_active', true)->whereNull('archived_at');
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($request->status === 'archived') {
            $query->whereNotNull('archived_at');
        }

        return response()->json(
            $query->latest()->paginate(15)
        );
    }

    public function storeUser(StoreUserRequest $request)
    {
        $data = $request->validated();
        $departments = $data['departments'] ?? [];

        $user = $this->userService->createUser($data, $departments);

        return response()->json([
            'message' => 'Pengguna berhasil ditambahkan.',
            'data' => $user->load('activeDepartments'),
        ], 201);
    }

    public function updateUser(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        $departments = array_key_exists('departments', $data)
            ? ($data['departments'] ?? [])
            : $user->activeDepartments()->pluck('departments.id')->all();

        $updated = $this->userService->updateUser(
            $user,
            $data,
            $departments
        );

        return response()->json([
            'message' => 'Pengguna berhasil diperbarui.',
            'data' => $updated->load('activeDepartments'),
        ]);
    }

    public function resetUserPassword(
        ResetPasswordRequest $request,
        User $user
    ) {
        $this->userService->resetPassword(
            $user,
            $request->validated()['password']
        );

        return response()->json([
            'message' => 'Password berhasil direset.',
        ]);
    }

    public function toggleUserActive(User $user)
    {
        $updated = $this->userService->toggleActive($user);

        return response()->json([
            'message' => 'Status pengguna berhasil diubah.',
            'data' => $updated,
        ]);
    }

    public function archiveUser(User $user)
    {
        $updated = $this->userService->archiveUser($user);

        return response()->json([
            'message' => 'Pengguna berhasil diarsipkan.',
            'data' => $updated,
        ]);
    }

    public function restoreUser(User $user)
    {
        $updated = $this->userService->restoreUser($user);

        return response()->json([
            'message' => 'Pengguna berhasil dipulihkan.',
            'data' => $updated,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ATTENDANCE
    |--------------------------------------------------------------------------
    */

    public function attendance(Request $request)
    {
        $query = WorkSchedule::with([
            'user',
            'shift',
            'attendance',
        ]);

        if ($request->filled('date')) {
            $query->whereDate('work_date', $request->date);
        }

        if ($request->filled('q')) {
            $search = $request->q;

            $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('identity_number', 'like', "%{$search}%")
            );
        }

        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->filled('department_id')) {
            $departmentId = $request->department_id;

            $query->whereHas('user.activeDepartments', fn ($q) => $q->where('departments.id', $departmentId)
            );
        }

        if ($request->filled('status')) {
            $status = $request->status;

            $query->whereHas('attendance', fn ($q) => $q->where('status', $status)
            );
        }

        return response()->json($query->latest('work_date')->paginate(20));
    }

    public function updateAttendance(
        ManualAttendanceRequest $request,
        WorkSchedule $schedule
    ) {
        $attendance = $this->attendanceService->manualUpsert(
            $schedule,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Absensi berhasil diperbarui.',
            'data' => $attendance,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | LEAVE REQUESTS
    |--------------------------------------------------------------------------
    */

    public function leaves(Request $request)
    {
        $query = LeaveRequest::with([
            'user',
            'reviewer',
            'workSchedules.shift',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('q')) {
            $search = $request->q;

            $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('identity_number', 'like', "%{$search}%")
            );
        }

        return response()->json($query->latest()->paginate(15));
    }

    public function reviewLeave(
        ReviewLeaveRequest $request,
        LeaveRequest $leave
    ) {
        $data = $request->validated();

        $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
        ]);

        $reviewed = $request->action === 'approve'
            ? $this->leaveService->approve(
                $leave,
                $request->user(),
                $data['review_note'] ?? null
            )
            : $this->leaveService->reject(
                $leave,
                $request->user(),
                $data['review_note'] ?? null
            );

        return response()->json([
            'message' => 'Pengajuan izin berhasil diproses.',
            'data' => $reviewed,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TASKS
    |--------------------------------------------------------------------------
    */

    public function tasks(Request $request)
    {
        $query = Task::with([
            'shift',
            'departments',
            'creator',
        ])->withCount('assignments');

        if ($request->filled('date')) {
            $query->whereDate('task_date', $request->date);
        }

        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        return response()->json($query->latest('task_date')->paginate(15));
    }

    public function storeTask(StoreTaskRequest $request)
    {
        $data = $request->validated();
        $departments = $data['departments'] ?? [];

        $task = $this->taskService->createAndDistribute(
            $data,
            $departments,
            $request->user()
        );

        return response()->json([
            'message' => 'Tugas berhasil dibuat.',
            'data' => $task->load(['shift', 'departments', 'assignments']),
        ], 201);
    }

    public function updateTask(UpdateTaskRequest $request, Task $task)
    {
        $data = $request->validated();
        $departments = $data['departments'] ?? [];

        $updated = $this->taskService->updateTask(
            $task,
            $data,
            $departments
        );

        return response()->json([
            'message' => 'Tugas berhasil diperbarui.',
            'data' => $updated->load(['shift', 'departments', 'assignments']),
        ]);
    }

    public function redistributeTask(Task $task)
    {
        $total = $this->taskService->distributeForTask($task);

        return response()->json([
            'message' => 'Distribusi tugas berhasil dijalankan.',
            'total_assignments' => $total,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SHIFTS
    |--------------------------------------------------------------------------
    */

    public function shifts()
    {
        return response()->json(
            Shift::withCount('workSchedules')
                ->orderBy('start_time')
                ->get()
        );
    }

    public function storeShift(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:shifts,name'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);

        $data['is_overnight'] = $data['end_time'] <= $data['start_time'];
        $data['is_active'] = true;

        $shift = Shift::create($data);

        return response()->json([
            'message' => 'Shift berhasil ditambahkan.',
            'data' => $shift,
        ], 201);
    }

    public function updateShift(Request $request, Shift $shift)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('shifts', 'name')->ignore($shift->id),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);

        $data['is_overnight'] = $data['end_time'] <= $data['start_time'];

        $shift->update($data);

        return response()->json([
            'message' => 'Shift berhasil diperbarui.',
            'data' => $shift->fresh(),
        ]);
    }

    public function toggleShift(Shift $shift)
    {
        $shift->update(['is_active' => ! $shift->is_active]);

        return response()->json([
            'message' => 'Status shift berhasil diubah.',
            'data' => $shift->fresh(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ANNOUNCEMENTS
    |--------------------------------------------------------------------------
    */

    public function announcements()
    {
        return response()->json(
            Announcement::with('creator')->latest()->paginate(15)
        );
    }

    public function storeAnnouncement(StoreAnnouncementRequest $request)
    {
        $data = $request->validated();

        $announcement = Announcement::create([
            'title' => $data['title'],
            'content' => $data['content'],
            'status' => ($data['publish_now'] ?? false) ? 'published' : 'draft',
            'published_at' => ($data['publish_now'] ?? false) ? now() : null,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Pengumuman berhasil dibuat.',
            'data' => $announcement,
        ], 201);
    }

    public function updateAnnouncement(
        UpdateAnnouncementRequest $request,
        Announcement $announcement
    ) {
        $announcement->update($request->validated());

        return response()->json([
            'message' => 'Pengumuman berhasil diperbarui.',
            'data' => $announcement->fresh(),
        ]);
    }

    public function publishAnnouncement(Announcement $announcement)
    {
        $announcement->update([
            'status' => 'published',
            'published_at' => $announcement->published_at ?? now(),
            'archived_at' => null,
        ]);

        return response()->json([
            'message' => 'Pengumuman berhasil dipublikasikan.',
            'data' => $announcement->fresh(),
        ]);
    }

    public function archiveAnnouncement(Announcement $announcement)
    {
        $announcement->update([
            'status' => 'archived',
            'archived_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pengumuman berhasil diarsipkan.',
            'data' => $announcement->fresh(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTS
    |--------------------------------------------------------------------------
    */

    public function reports(Request $request)
    {
        $filters = $request->only([
            'date_from',
            'date_to',
            'user_id',
            'department_id',
            'shift_id',
        ]);

        $filters['date_from'] ??= now()->startOfMonth()->toDateString();
        $filters['date_to'] ??= today()->toDateString();

        $schedules = $this->reportService
            ->buildScheduleQuery($filters)
            ->paginate(25);

        return response()->json([
            'summary' => $this->reportService->computeSummary($filters),
            'leave_summary' => $this->reportService->computeLeaveSummary($filters),
            'schedules' => $schedules,
            'filters' => $filters,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | WORK SCHEDULES
    |--------------------------------------------------------------------------
    */

    public function schedules(Request $request)
    {
        $query = WorkSchedule::with([
            'user',
            'shift',
            'attendance',
        ]);

        if ($request->filled('date_from')) {
            $query->whereDate('work_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('work_date', '<=', $request->date_to);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        return response()->json($query->orderBy('work_date')->paginate(20));
    }

    public function storeSchedule(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'work_date' => ['required', 'date'],
        ]);

        $member = User::findOrFail($data['user_id']);
        $shift = Shift::findOrFail($data['shift_id']);

        $schedule = $this->scheduleService->createSingle(
            $member,
            $shift,
            $data['work_date'],
            $request->user()
        );

        return response()->json([
            'message' => 'Jadwal berhasil dibuat.',
            'data' => $schedule,
        ], 201);
    }

    public function storeBulkSchedules(Request $request)
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'integer', 'exists:users,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $schedules = $this->scheduleService->createBulk(
            $data['user_ids'],
            $data['shift_id'],
            $data['start_date'],
            $data['end_date'],
            $request->user()
        );

        return response()->json([
            'message' => 'Jadwal massal berhasil dibuat.',
            'data' => $schedules,
        ], 201);
    }

    public function updateSchedule(Request $request, WorkSchedule $schedule)
    {
        $data = $request->validate([
            'shift_id' => ['required', 'exists:shifts,id'],
            'work_date' => ['required', 'date'],
        ]);

        $updated = $this->scheduleService->updateSchedule(
            $schedule,
            Shift::findOrFail($data['shift_id']),
            $data['work_date']
        );

        return response()->json([
            'message' => 'Jadwal berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function deleteSchedule(WorkSchedule $schedule)
    {
        $this->scheduleService->deleteSchedule($schedule);

        return response()->json([
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DEPARTMENTS
    |--------------------------------------------------------------------------
    */

    public function departments()
    {
        return response()->json(
            Department::withCount('activeUsers')->latest()->get()
        );
    }

    public function storeDepartment(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $department = Department::create([
            ...$data,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Departemen berhasil ditambahkan.',
            'data' => $department,
        ], 201);
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('departments', 'name')->ignore($department->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $department->update($data);

        return response()->json([
            'message' => 'Departemen berhasil diperbarui.',
            'data' => $department->fresh(),
        ]);
    }

    public function toggleDepartment(Department $department)
    {
        $department->update([
            'is_active' => ! $department->is_active,
        ]);

        return response()->json([
            'message' => 'Status departemen berhasil diubah.',
            'data' => $department->fresh(),
        ]);
    }

    public function assignDepartmentMember(Request $request, Department $department)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $member = User::findOrFail($data['user_id']);

        $this->departmentService->assignMember($department, $member);

        return response()->json([
            'message' => 'Anggota berhasil dimasukkan ke departemen.',
        ]);
    }

    public function unassignDepartmentMember(Department $department, User $user)
    {
        $this->departmentService->unassignMember($department, $user);

        return response()->json([
            'message' => 'Anggota berhasil dikeluarkan dari departemen.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SETTINGS
    |--------------------------------------------------------------------------
    */

    public function settings()
    {
        return response()->json([
            'store_name' => Setting::getValue('store_name', ''),
            'checkin_window_before_minutes' => (int) Setting::getValue('checkin_window_before_minutes', 60),
            'late_tolerance_minutes' => (int) Setting::getValue('late_tolerance_minutes', 10),
            'checkout_window_after_minutes' => (int) Setting::getValue('checkout_window_after_minutes', 240),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'checkin_window_before_minutes' => ['required', 'integer', 'min:0'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0'],
            'checkout_window_after_minutes' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($data as $key => $value) {
            Setting::setValue($key, $value);
        }

        return response()->json([
            'message' => 'Pengaturan berhasil disimpan.',
            'data' => $data,
        ]);
    }
}
