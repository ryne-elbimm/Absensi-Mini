<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkStoreWorkScheduleRequest;
use App\Http\Requests\Admin\StoreWorkScheduleRequest;
use App\Http\Requests\Admin\UpdateWorkScheduleRequest;
use App\Models\Department;
use App\Models\Shift;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\WorkScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    public function __construct(private readonly WorkScheduleService $scheduleService) {}

    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from', now()->startOfWeek()->toDateString());
        $dateTo = $request->query('date_to', now()->endOfWeek()->toDateString());
        $userId = $request->query('user_id');
        $shiftId = $request->query('shift_id');
        $departmentId = $request->query('department_id');

        $schedules = WorkSchedule::query()
            ->with(['user.activeDepartments:id,name', 'shift:id,name,is_overnight'])
            ->withExists(['attendance', 'taskAssignments', 'leaveRequests'])
            ->when($dateFrom, fn ($q) => $q->whereDate('work_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('work_date', '<=', $dateTo))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
            ->when($departmentId, fn ($q) => $q->whereHas('user.activeDepartments', fn ($dq) => $dq->where('departments.id', $departmentId)))
            ->orderBy('work_date')
            ->orderBy('scheduled_start_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'userId' => $userId,
            'shiftId' => $shiftId,
            'departmentId' => $departmentId,
            'members' => User::query()->active()->role(User::ROLE_MEMBER)->orderBy('name')->get(['id', 'name', 'identity_number']),
            'shifts' => Shift::query()->orderBy('start_time')->get(['id', 'name']),
            'departments' => Department::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.create', [
            'members' => User::query()->active()->role(User::ROLE_MEMBER)->whereNull('archived_at')->with('activeDepartments:id,name')->orderBy('name')->get(),
            'shifts' => Shift::query()->active()->orderBy('start_time')->get(),
        ]);
    }

    public function store(StoreWorkScheduleRequest $request): RedirectResponse
    {
        $member = User::query()->findOrFail($request->validated('user_id'));
        $shift = Shift::query()->findOrFail($request->validated('shift_id'));

        $this->scheduleService->createSingle(
            $member,
            $shift,
            $request->validated('work_date'),
            $request->user()
        );

        return redirect()
            ->route('admin.shift-jadwal')
            ->with('success', "Jadwal {$member->name} berhasil ditambahkan.");
    }

    public function storeBulk(BulkStoreWorkScheduleRequest $request): RedirectResponse
    {
        $shift = Shift::query()->findOrFail($request->validated('shift_id'));

        $count = $this->scheduleService->createBulk(
            $request->validated('user_ids'),
            $shift,
            $request->validated('start_date'),
            $request->validated('end_date'),
            $request->user()
        );

        return redirect()
            ->route('admin.shift-jadwal')
            ->with('success', "{$count} jadwal kerja berhasil dibuat.");
    }

    public function show(WorkSchedule $schedule): View
    {
        $schedule->load(['user.activeDepartments:id,name', 'shift', 'creator:id,name', 'attendance', 'taskAssignments.task']);

        return view('admin.schedules.show', [
            'schedule' => $schedule,
            'hasHistoricalData' => $this->scheduleService->hasHistoricalData($schedule),
        ]);
    }

    public function edit(WorkSchedule $schedule): View
    {
        $schedule->load(['user', 'shift']);

        return view('admin.schedules.edit', [
            'schedule' => $schedule,
            'shifts' => Shift::query()->active()->orderBy('start_time')->get(),
            'hasHistoricalData' => $this->scheduleService->hasHistoricalData($schedule),
        ]);
    }

    public function update(UpdateWorkScheduleRequest $request, WorkSchedule $schedule): RedirectResponse
    {
        $shift = Shift::query()->findOrFail($request->validated('shift_id'));

        $this->scheduleService->updateSchedule($schedule, $shift, $request->validated('work_date'));

        return redirect()
            ->route('admin.shift-jadwal')
            ->with('success', 'Jadwal kerja berhasil diperbarui.');
    }

    public function destroy(WorkSchedule $schedule): RedirectResponse
    {
        $this->scheduleService->deleteSchedule($schedule);

        return redirect()
            ->route('admin.shift-jadwal')
            ->with('success', 'Jadwal kerja berhasil dihapus.');
    }
}
