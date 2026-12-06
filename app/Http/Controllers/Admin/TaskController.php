<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTaskRequest;
use App\Http\Requests\Admin\UpdateTaskRequest;
use App\Models\Department;
use App\Models\Shift;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Services\TaskManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private readonly TaskManagementService $taskService) {}

    public function index(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $shiftId = $request->query('shift_id');

        $tasks = Task::query()
            ->with(['shift:id,name', 'departments:id,name'])
            ->withCount([
                'assignments as total_assignments_count',
                'assignments as completed_assignments_count' => fn ($q) => $q->where('status', TaskAssignment::STATUS_COMPLETED),
            ])
            ->when($date, fn ($q) => $q->whereDate('task_date', $date))
            ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
            ->orderByDesc('task_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'date' => $date,
            'shiftId' => $shiftId,
            'shifts' => Shift::query()->orderBy('start_time')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('admin.tasks.create', [
            'shifts' => Shift::query()->active()->orderBy('start_time')->get(),
            'departments' => Department::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $task = $this->taskService->createAndDistribute(
            $request->validated(),
            $request->validated('departments'),
            $request->user()
        );

        return redirect()
            ->route('admin.tasks.show', $task)
            ->with('success', 'Tugas berhasil dibuat dan didistribusikan ke Member yang sesuai.');
    }

    public function show(Task $task): View
    {
        $task->load([
            'shift',
            'departments',
            'creator:id,name',
            'assignments' => fn ($q) => $q->with(['user:id,name,identity_number', 'workSchedule'])->orderBy('status'),
        ]);

        $total = $task->assignments->count();
        $completed = $task->assignments->where('status', TaskAssignment::STATUS_COMPLETED)->count();

        return view('admin.tasks.show', [
            'task' => $task,
            'total' => $total,
            'completed' => $completed,
            'pending' => $total - $completed,
        ]);
    }

    public function edit(Task $task): View
    {
        $task->load('departments:id');

        return view('admin.tasks.edit', [
            'task' => $task,
            'shifts' => Shift::query()->active()->orderBy('start_time')->get(),
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'selectedDepartmentIds' => $task->departments->pluck('id')->all(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $this->taskService->updateTask(
            $task,
            $request->validated(),
            $request->validated('departments')
        );

        return redirect()
            ->route('admin.tasks.show', $task)
            ->with('success', 'Tugas berhasil diperbarui.');
    }

    public function redistribute(Task $task): RedirectResponse
    {
        $added = $this->taskService->distributeForTask($task);

        return back()->with('success', "Sinkronisasi selesai: {$added} assignment baru ditambahkan.");
    }
}
