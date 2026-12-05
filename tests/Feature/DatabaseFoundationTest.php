<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeded_admin_and_base_data_exist(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('password', $admin->password));

        $this->assertSame(5, Department::query()->count());
        $this->assertSame(5, Shift::query()->count());
        $this->assertSame('15', Setting::getValue('late_tolerance_minutes'));
    }

    public function test_eloquent_relationships_and_constraints_work(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $otherMember = User::factory()->create();

        $kasir = Department::query()->where('name', 'Kasir')->firstOrFail();
        $shift = Shift::query()->where('name', 'Tengah malam sampai pagi')->firstOrFail();

        $member->departments()->attach($kasir->id, [
            'is_active' => true,
            'assigned_at' => now(),
        ]);
        $this->assertCount(1, $member->activeDepartments);

        $schedule = WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-10',
            'scheduled_start_at' => '2026-12-10 23:00:00',
            'scheduled_end_at' => '2026-12-11 07:00:00',
            'created_by' => $admin->id,
        ]);

        $attendance = Attendance::query()->create([
            'work_schedule_id' => $schedule->id,
            'check_in_at' => '2026-12-10 23:05:00',
            'status' => Attendance::STATUS_PRESENT,
            'is_manual_entry' => false,
        ]);

        $log = AttendanceLog::query()->create([
            'attendance_id' => $attendance->id,
            'acted_by' => $admin->id,
            'action' => AttendanceLog::ACTION_UPDATE,
            'reason' => 'Verifikasi uji relasi',
            'previous_values' => ['status' => 'present'],
            'new_values' => ['status' => 'present'],
            'created_at' => now(),
        ]);

        $this->assertTrue($attendance->workSchedule->is($schedule));
        $this->assertCount(1, $attendance->logs);
        $this->assertTrue($log->actor->is($admin));

        $leave = LeaveRequest::query()->create([
            'user_id' => $member->id,
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-12-12',
            'end_date' => '2026-12-13',
            'reason' => 'Keperluan keluarga',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
        $leave->workSchedules()->attach($schedule->id);
        $this->assertCount(1, $leave->workSchedules);

        $task = Task::query()->create([
            'title' => 'Tutup kasir',
            'shift_id' => $shift->id,
            'task_date' => '2026-12-10',
            'created_by' => $admin->id,
        ]);
        $task->departments()->attach($kasir->id);

        $assignment = TaskAssignment::query()->create([
            'task_id' => $task->id,
            'work_schedule_id' => $schedule->id,
            'user_id' => $member->id,
            'status' => TaskAssignment::STATUS_PENDING,
        ]);
        $this->assertTrue($assignment->workSchedule->is($schedule));

        $announcement = Announcement::query()->create([
            'title' => 'Info Toko',
            'content' => 'Jaga kerapihan rak.',
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => now(),
            'created_by' => $admin->id,
        ]);
        $this->assertSame(1, Announcement::query()->published()->whereKey($announcement->id)->count());

        // Verify composite FK prevents mismatched user_id on task_assignments
        $task2 = Task::query()->create([
            'title' => 'Cek stok',
            'shift_id' => $shift->id,
            'task_date' => '2026-12-10',
            'created_by' => $admin->id,
        ]);

        $this->expectException(QueryException::class);
        TaskAssignment::query()->create([
            'task_id' => $task2->id,
            'work_schedule_id' => $schedule->id,
            'user_id' => $otherMember->id,
            'status' => TaskAssignment::STATUS_PENDING,
        ]);
    }

    public function test_unique_constraints_prevent_duplicates(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $shift = Shift::query()->firstOrFail();

        $schedule = WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-15',
            'scheduled_start_at' => '2026-12-15 07:00:00',
            'scheduled_end_at' => '2026-12-15 14:00:00',
            'created_by' => $admin->id,
        ]);

        $this->expectException(QueryException::class);
        WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-15',
            'scheduled_start_at' => '2026-12-15 07:00:00',
            'scheduled_end_at' => '2026-12-15 14:00:00',
            'created_by' => $admin->id,
        ]);
    }
}
