<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskManagementService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $departmentIds
     */
    public function createAndDistribute(array $data, array $departmentIds, User $admin): Task
    {
        return DB::transaction(function () use ($data, $departmentIds, $admin) {
            $task = Task::query()->create([
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'shift_id' => $data['shift_id'],
                'task_date' => $data['task_date'],
                'created_by' => $admin->id,
            ]);

            $uniqueDeptIds = collect($departmentIds)->map(fn ($id) => (int) $id)->unique()->values()->all();
            $task->departments()->sync($uniqueDeptIds);

            $this->distributeForTask($task, $uniqueDeptIds);

            return $task;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $departmentIds
     */
    public function updateTask(Task $task, array $data, array $departmentIds): Task
    {
        return DB::transaction(function () use ($task, $data, $departmentIds) {
            $hasCompletedAssignments = $task->assignments()
                ->where('status', TaskAssignment::STATUS_COMPLETED)
                ->exists();

            $targetChanged = (int) $task->shift_id !== (int) $data['shift_id']
                || $task->task_date->toDateString() !== $data['task_date'];

            if ($hasCompletedAssignments && $targetChanged) {
                throw ValidationException::withMessages([
                    'shift_id' => 'Shift atau tanggal tugas tidak dapat diubah karena sudah ada Member yang menyelesaikan tugas ini.',
                ]);
            }

            $task->update([
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'shift_id' => $data['shift_id'],
                'task_date' => $data['task_date'],
            ]);

            $uniqueDeptIds = collect($departmentIds)->map(fn ($id) => (int) $id)->unique()->values()->all();
            $task->departments()->sync($uniqueDeptIds);

            $this->distributeForTask($task, $uniqueDeptIds);

            return $task->refresh();
        });
    }

    /**
     * Distribute task to matching active Members without duplicating multi-department matches.
     *
     * @param  list<int>|null  $departmentIds
     */
    public function distributeForTask(Task $task, ?array $departmentIds = null): int
    {
        $deptIds = $departmentIds ?? $task->departments()->pluck('departments.id')->all();

        if (empty($deptIds)) {
            return 0;
        }

        $matchingSchedules = WorkSchedule::query()
            ->where('shift_id', $task->shift_id)
            ->whereDate('work_date', $task->task_date->toDateString())
            ->whereHas('user', function ($uq) use ($deptIds) {
                $uq->active()
                    ->role(User::ROLE_MEMBER)
                    ->whereNull('archived_at')
                    ->whereHas('activeDepartments', fn ($dq) => $dq->whereIn('departments.id', $deptIds));
            })
            ->get();

        $createdCount = 0;

        foreach ($matchingSchedules as $schedule) {
            $assignment = TaskAssignment::query()->firstOrCreate(
                [
                    'task_id' => $task->id,
                    'work_schedule_id' => $schedule->id,
                ],
                [
                    'user_id' => $schedule->user_id,
                    'status' => TaskAssignment::STATUS_PENDING,
                ]
            );

            if ($assignment->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        return $createdCount;
    }

    public function toggleAssignmentStatus(TaskAssignment $assignment, User $member): TaskAssignment
    {
        if ($assignment->user_id !== $member->id) {
            throw ValidationException::withMessages([
                'assignment' => 'Anda tidak berhak mengubah tugas milik karyawan lain.',
            ]);
        }

        $nextStatus = $assignment->status === TaskAssignment::STATUS_COMPLETED
            ? TaskAssignment::STATUS_PENDING
            : TaskAssignment::STATUS_COMPLETED;

        $assignment->update([
            'status' => $nextStatus,
            'completed_at' => $nextStatus === TaskAssignment::STATUS_COMPLETED ? now() : null,
        ]);

        return $assignment->refresh();
    }
}
