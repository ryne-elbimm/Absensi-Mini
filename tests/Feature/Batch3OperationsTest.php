<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Batch3OperationsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_attendance_check_in_check_out_idor_and_manual_correction_logs(): void
    {
        Carbon::setTestNow('2026-12-06 07:05:00');

        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $member1 = User::factory()->create();
        $member2 = User::factory()->create();
        $shift = Shift::query()->where('name', 'Pagi')->firstOrFail(); // 07:00 - 14:00

        $schedule = WorkSchedule::query()->create([
            'user_id' => $member1->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-06',
            'scheduled_start_at' => '2026-12-06 07:00:00',
            'scheduled_end_at' => '2026-12-06 14:00:00',
            'created_by' => $admin->id,
        ]);

        // Check-out before check-in is rejected
        $this->actingAs($member1)
            ->post(route('member.absensi.check-out', $schedule))
            ->assertSessionHasErrors('attendance');

        // Member2 cannot check-in on Member1's schedule (IDOR)
        $this->actingAs($member2)
            ->post(route('member.absensi.check-in', $schedule))
            ->assertForbidden();

        // Check-in succeeds
        $this->actingAs($member1)
            ->post(route('member.absensi.check-in', $schedule))
            ->assertSessionHas('success');

        $attendance = Attendance::query()->where('work_schedule_id', $schedule->id)->firstOrFail();
        $this->assertSame(Attendance::STATUS_LATE, $attendance->status);

        // Duplicate check-in is rejected
        $this->actingAs($member1)
            ->post(route('member.absensi.check-in', $schedule))
            ->assertSessionHasErrors('attendance');

        // Check-out succeeds
        Carbon::setTestNow('2026-12-06 14:05:00');
        $this->actingAs($member1)
            ->post(route('member.absensi.check-out', $schedule))
            ->assertSessionHas('success');

        $this->assertNotNull($attendance->fresh()->check_out_at);

        // Admin manual correction writes audit log
        $this->actingAs($admin)
            ->post(route('admin.attendances.manual', $schedule), [
                'status' => Attendance::STATUS_LATE,
                'check_in_at' => '2026-12-06 07:25',
                'check_out_at' => '2026-12-06 14:05',
                'notes' => 'Koreksi jam masuk',
                'reason' => 'Penyesuaian catatan toko',
            ])
            ->assertRedirect(route('admin.attendances.show', $schedule));

        $this->assertSame(Attendance::STATUS_LATE, $attendance->fresh()->status);
        $this->assertSame(1, AttendanceLog::query()->where('attendance_id', $attendance->id)->where('acted_by', $admin->id)->count());

        Carbon::setTestNow();
    }

    public function test_leave_request_lifecycle_conflicts_and_idor(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $member1 = User::factory()->create();
        $member2 = User::factory()->create();
        $shift = Shift::query()->where('name', 'Pagi')->firstOrFail();

        $sched1 = WorkSchedule::query()->create([
            'user_id' => $member1->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-10',
            'scheduled_start_at' => '2026-12-10 07:00:00',
            'scheduled_end_at' => '2026-12-10 14:00:00',
            'created_by' => $admin->id,
        ]);

        // Member submits leave request
        $this->actingAs($member1)->post(route('member.izin.store'), [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'reason' => 'Urusan keluarga',
        ])->assertRedirect();

        $leave = LeaveRequest::query()->where('user_id', $member1->id)->firstOrFail();
        $this->assertSame(LeaveRequest::STATUS_PENDING, $leave->status);
        $this->assertNull($sched1->fresh()->attendance); // Pending does not alter attendance

        // Overlapping leave request is rejected
        $this->actingAs($member1)->post(route('member.izin.store'), [
            'type' => LeaveRequest::TYPE_SAKIT,
            'start_date' => '2026-12-11',
            'end_date' => '2026-12-12',
            'reason' => 'Sakit demam',
        ])->assertSessionHasErrors('start_date');

        // Member2 cannot view Member1's leave request
        $this->actingAs($member2)->get(route('member.izin.show', $leave))->assertForbidden();

        // Admin approves leave -> maps leave_request_schedules & sets attendance to leave
        $this->actingAs($admin)->post(route('admin.leaves.approve', $leave), [
            'review_note' => 'Disetujui',
        ])->assertRedirect();

        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->fresh()->status);
        $this->assertTrue($leave->workSchedules()->where('work_schedules.id', $sched1->id)->exists());
        $this->assertSame(Attendance::STATUS_LEAVE, $sched1->fresh()->attendance->status);

        // Leave conflicting with existing attendance cannot be approved
        $sched2 = WorkSchedule::query()->create([
            'user_id' => $member1->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-15',
            'scheduled_start_at' => '2026-12-15 07:00:00',
            'scheduled_end_at' => '2026-12-15 14:00:00',
            'created_by' => $admin->id,
        ]);
        Attendance::query()->create([
            'work_schedule_id' => $sched2->id,
            'check_in_at' => '2026-12-15 07:02:00',
            'status' => Attendance::STATUS_PRESENT,
            'is_manual_entry' => false,
        ]);

        $this->actingAs($member1)->post(route('member.izin.store'), [
            'type' => LeaveRequest::TYPE_SAKIT,
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-15',
            'reason' => 'Sakit',
        ])->assertRedirect();

        $conflictLeave = LeaveRequest::query()->where('user_id', $member1->id)->whereDate('start_date', '2026-12-15')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.leaves.approve', $conflictLeave))
            ->assertSessionHasErrors('leave');
        $this->assertSame(LeaveRequest::STATUS_PENDING, $conflictLeave->fresh()->status);
        $this->assertSame(Attendance::STATUS_PRESENT, $sched2->fresh()->attendance->status);

        // Admin can reject leave
        $this->actingAs($admin)->post(route('admin.leaves.reject', $conflictLeave), [
            'review_note' => 'Sudah hadir pada tanggal tersebut',
        ])->assertRedirect();
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $conflictLeave->fresh()->status);
    }

    public function test_task_auto_distribution_deduplication_individual_progress_and_history(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $member1 = User::factory()->create();
        $member2 = User::factory()->create();
        $depts = Department::query()->take(2)->pluck('id')->all();
        $shift = Shift::query()->where('name', 'Pagi')->firstOrFail();

        // Member1 belongs to BOTH targeted departments; Member2 belongs to 1
        foreach ($depts as $deptId) {
            DB::table('department_user')->insert([
                'department_id' => $deptId,
                'user_id' => $member1->id,
                'is_active' => true,
                'assigned_at' => now(),
            ]);
        }
        DB::table('department_user')->insert([
            'department_id' => $depts[0],
            'user_id' => $member2->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $sched1 = WorkSchedule::query()->create([
            'user_id' => $member1->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-18',
            'scheduled_start_at' => '2026-12-18 07:00:00',
            'scheduled_end_at' => '2026-12-18 14:00:00',
            'created_by' => $admin->id,
        ]);
        $sched2 = WorkSchedule::query()->create([
            'user_id' => $member2->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-18',
            'scheduled_start_at' => '2026-12-18 07:00:00',
            'scheduled_end_at' => '2026-12-18 14:00:00',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('admin.tasks.store'), [
            'title' => 'Bersihkan Rak Depan',
            'description' => 'Rapikan produk',
            'shift_id' => $shift->id,
            'task_date' => '2026-12-18',
            'departments' => $depts,
        ])->assertRedirect();

        $task = Task::query()->where('title', 'Bersihkan Rak Depan')->firstOrFail();

        // Member1 gets ONLY 1 assignment despite belonging to 2 targeted departments
        $this->assertSame(1, TaskAssignment::query()->where('task_id', $task->id)->where('user_id', $member1->id)->count());
        $this->assertSame(2, TaskAssignment::query()->where('task_id', $task->id)->whereIn('user_id', [$member1->id, $member2->id])->count());

        $assign1 = TaskAssignment::query()->where('task_id', $task->id)->where('user_id', $member1->id)->firstOrFail();
        $assign2 = TaskAssignment::query()->where('task_id', $task->id)->where('user_id', $member2->id)->firstOrFail();

        $this->assertSame(TaskAssignment::STATUS_PENDING, $assign1->status);

        // Member2 cannot toggle Member1's assignment
        $this->actingAs($member2)->patch(route('member.tugas.toggle', $assign1))->assertForbidden();

        // Member1 completes own task -> Member2's assignment remains pending
        $this->actingAs($member1)->patch(route('member.tugas.toggle', $assign1))->assertSessionHas('success');
        $this->assertSame(TaskAssignment::STATUS_COMPLETED, $assign1->fresh()->status);
        $this->assertSame(TaskAssignment::STATUS_PENDING, $assign2->fresh()->status);

        // Redistribute prevents duplicates
        $this->actingAs($admin)->post(route('admin.tasks.redistribute', $task))->assertSessionHas('success');
        $this->assertSame(2, TaskAssignment::query()->where('task_id', $task->id)->whereIn('user_id', [$member1->id, $member2->id])->count());

        // Changing department later preserves historical assignment
        DB::table('department_user')->where('user_id', $member1->id)->update(['is_active' => false, 'unassigned_at' => now()]);
        $this->assertSame(TaskAssignment::STATUS_COMPLETED, $assign1->fresh()->status);
    }

    public function test_announcements_visibility_for_admin_and_member(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $member = User::factory()->create();

        // Draft announcement
        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Draf Rahasia',
            'content' => 'Belum terbit',
            'publish_now' => false,
        ])->assertRedirect(route('admin.pengumuman'));

        $draft = Announcement::query()->where('title', 'Draf Rahasia')->firstOrFail();

        // Member cannot access draft
        $this->actingAs($member)->get(route('member.pengumuman.show', $draft))->assertNotFound();

        // Admin publishes
        $this->actingAs($admin)->patch(route('admin.announcements.publish', $draft))->assertSessionHas('success');
        $this->actingAs($member)->get(route('member.pengumuman.show', $draft))->assertOk();

        // Admin archives -> Member cannot access archived
        $this->actingAs($admin)->patch(route('admin.announcements.archive', $draft))->assertSessionHas('success');
        $this->actingAs($member)->get(route('member.pengumuman.show', $draft))->assertNotFound();
    }
}
