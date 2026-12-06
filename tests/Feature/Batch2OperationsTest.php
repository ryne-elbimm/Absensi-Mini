<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Shift;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Batch2OperationsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_member_cannot_access_batch_2_admin_routes(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('admin.karyawan-akun'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.bagian-kerja'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.shifts.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.shift-jadwal'))->assertForbidden();
    }

    public function test_admin_can_crud_user_reset_password_and_archive(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $depts = Department::query()->take(2)->pluck('id')->all();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'identity_number' => 'MBR701',
            'name' => 'Budi Kasir',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'role' => User::ROLE_MEMBER,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'departments' => $depts,
        ])->assertRedirect();

        $budi = User::query()->where('identity_number', 'MBR701')->firstOrFail();
        $this->assertCount(2, $budi->activeDepartments);

        // Update & change departments: verify old department row stays as history
        $this->actingAs($admin)->put(route('admin.users.update', $budi), [
            'identity_number' => 'MBR701',
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'role' => User::ROLE_MEMBER,
            'departments' => [$depts[0]],
        ])->assertRedirect();

        $budi->refresh();
        $this->assertSame('Budi Santoso', $budi->name);
        $this->assertCount(1, $budi->activeDepartments);

        $historicalInactive = DB::table('department_user')
            ->where('user_id', $budi->id)
            ->where('department_id', $depts[1])
            ->where('is_active', false)
            ->whereNotNull('unassigned_at')
            ->exists();
        $this->assertTrue($historicalInactive);

        // Reset password
        $this->actingAs($admin)->post(route('admin.users.reset-password', $budi), [
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('newpass123', $budi->fresh()->password));

        // Archive & Restore
        $this->actingAs($admin)->patch(route('admin.users.archive', $budi))->assertRedirect();
        $this->assertFalse($budi->fresh()->is_active);
        $this->assertNotNull($budi->fresh()->archived_at);

        $this->actingAs($admin)->patch(route('admin.users.restore', $budi))->assertRedirect();
        $this->assertTrue($budi->fresh()->is_active);
        $this->assertNull($budi->fresh()->archived_at);
    }

    public function test_last_active_admin_is_protected_from_demotion_deactivation_and_archival(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.users.archive', $admin))
            ->assertSessionHasErrors('role');
        $this->assertNull($admin->fresh()->archived_at);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'identity_number' => $admin->identity_number,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_MEMBER,
            ])
            ->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_department_crud_and_member_placement_history(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $member = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.departments.store'), [
            'name' => 'Pengiriman',
            'description' => 'Antar barang',
        ])->assertSessionHas('success');

        $dept = Department::query()->where('name', 'Pengiriman')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.departments.assign-member', $dept), [
            'user_id' => $member->id,
        ])->assertSessionHas('success');

        $this->assertCount(1, $dept->activeUsers()->get());

        $this->actingAs($admin)->delete(route('admin.departments.unassign-member', [$dept, $member]))
            ->assertSessionHas('success');

        $this->assertCount(0, $dept->activeUsers()->get());
        $this->assertCount(1, $dept->users()->get());
    }

    public function test_shift_overnight_calculation_and_historical_schedule_preservation(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $member = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.shifts.store'), [
            'name' => 'Shift Malam Uji',
            'start_time' => '22:00',
            'end_time' => '06:00',
        ])->assertSessionHas('success');

        $shift = Shift::query()->where('name', 'Shift Malam Uji')->firstOrFail();
        $this->assertTrue($shift->is_overnight);

        $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-20',
        ])->assertRedirect(route('admin.shift-jadwal'));

        $schedule = WorkSchedule::query()
            ->where('user_id', $member->id)
            ->whereDate('work_date', '2026-12-20')
            ->firstOrFail();

        $this->assertSame('2026-12-20 22:00:00', $schedule->scheduled_start_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-21 06:00:00', $schedule->scheduled_end_at->format('Y-m-d H:i:s'));

        // Editing shift template must NOT alter existing work_schedule times
        $this->actingAs($admin)->put(route('admin.shifts.update', $shift), [
            'name' => 'Shift Malam Uji',
            'start_time' => '21:00',
            'end_time' => '05:00',
        ])->assertSessionHas('success');

        $schedule->refresh();
        $this->assertSame('2026-12-20 22:00:00', $schedule->scheduled_start_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-21 06:00:00', $schedule->scheduled_end_at->format('Y-m-d H:i:s'));
    }

    public function test_bulk_scheduling_duplicate_prevention_and_historical_protection(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $member1 = User::factory()->create();
        $member2 = User::factory()->create();
        $shift = Shift::query()->where('name', 'Pagi')->firstOrFail();

        // Bulk create for 2 members x 2 days = 4 schedules
        $this->actingAs($admin)->post(route('admin.schedules.store-bulk'), [
            'user_ids' => [$member1->id, $member2->id],
            'shift_id' => $shift->id,
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-23',
        ])->assertRedirect(route('admin.shift-jadwal'));

        $this->assertSame(
            4,
            WorkSchedule::query()->whereIn('user_id', [$member1->id, $member2->id])->count()
        );

        // Duplicate single schedule rejected
        $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'user_id' => $member1->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-22',
        ])->assertSessionHasErrors('work_date');

        // Schedule with attendance cannot be edited or deleted
        $schedule = WorkSchedule::query()->where('user_id', $member1->id)->whereDate('work_date', '2026-12-22')->firstOrFail();
        Attendance::query()->create([
            'work_schedule_id' => $schedule->id,
            'check_in_at' => '2026-12-22 07:05:00',
            'status' => Attendance::STATUS_PRESENT,
            'is_manual_entry' => false,
        ]);

        $this->actingAs($admin)->put(route('admin.schedules.update', $schedule), [
            'shift_id' => $shift->id,
            'work_date' => '2026-12-25',
        ])->assertSessionHasErrors('schedule');

        $this->actingAs($admin)->delete(route('admin.schedules.destroy', $schedule))
            ->assertSessionHasErrors('schedule');
        $this->assertNotNull($schedule->fresh());
    }
}
