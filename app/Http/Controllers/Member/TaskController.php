<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\TaskAssignment;
use App\Models\WorkSchedule;
use App\Services\TaskManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private readonly TaskManagementService $taskService) {}

    public function index(Request $request): View
    {
        $member = $request->user();
        $date = $request->query('date', now()->toDateString());

        $schedule = WorkSchedule::query()
            ->with('shift:id,name')
            ->where('user_id', $member->id)
            ->whereDate('work_date', $date)
            ->first();

        $assignments = $schedule
            ? TaskAssignment::query()
                ->with(['task.departments:id,name'])
                ->where('work_schedule_id', $schedule->id)
                ->where('user_id', $member->id)
                ->orderBy('status')
                ->orderBy('id')
                ->get()
            : collect();

        $total = $assignments->count();
        $completed = $assignments->where('status', TaskAssignment::STATUS_COMPLETED)->count();

        return view('member.tugas', [
            'date' => $date,
            'schedule' => $schedule,
            'assignments' => $assignments,
            'total' => $total,
            'completed' => $completed,
            'isShiftComplete' => $total > 0 && $completed === $total,
        ]);
    }

    public function toggle(Request $request, TaskAssignment $assignment): RedirectResponse
    {
        Gate::authorize('update', $assignment);

        $updated = $this->taskService->toggleAssignmentStatus($assignment, $request->user());
        $label = $updated->status === TaskAssignment::STATUS_COMPLETED ? 'Selesai' : 'Belum selesai';

        return back()->with('success', "Tugas ditandai sebagai {$label}.");
    }
}
