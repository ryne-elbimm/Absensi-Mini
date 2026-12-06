<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Batch4ReportSettingsAndSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_report_counts_and_excel_export_match_filters_and_exclude_future_absences(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['name' => 'Rina Kasir', 'identity_number' => 'MBR880']);
        $shift = Shift::query()->where('name', 'Pagi')->firstOrFail();

        // Past schedule with present attendance
        $pastPresent = WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-11-10',
            'scheduled_start_at' => '2026-11-10 07:00:00',
            'scheduled_end_at' => '2026-11-10 14:00:00',
            'created_by' => $admin->id,
        ]);
        Attendance::query()->create([
            'work_schedule_id' => $pastPresent->id,
            'check_in_at' => '2026-11-10 06:55:00',
            'check_out_at' => '2026-11-10 14:05:00',
            'status' => Attendance::STATUS_PRESENT,
            'is_manual_entry' => false,
        ]);

        // Future schedule (must NOT be counted as absent)
        WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => '2099-01-10',
            'scheduled_start_at' => '2099-01-10 07:00:00',
            'scheduled_end_at' => '2099-01-10 14:00:00',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.laporan', ['date_from' => '2026-11-01', 'date_to' => '2099-12-31', 'user_id' => $member->id]))
            ->assertOk()
            ->assertSee('Rina Kasir')
            ->assertSee('100%');

        $export = $this->actingAs($admin)
            ->get(route('admin.laporan.export', ['date_from' => '2026-11-01', 'date_to' => '2099-12-31', 'user_id' => $member->id]));

        $export->assertOk();
        $export->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $export->assertSee('Rina Kasir', false);
        $export->assertSee('MBR880', false);
    }

    public function test_admin_settings_update_affects_attendance_service_immediately(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $shift = Shift::query()->where('name', 'Pagi')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'store_name' => 'Toserba Maju Jaya',
                'checkin_window_before_minutes' => 30,
                'late_tolerance_minutes' => 20,
                'checkout_window_after_minutes' => 120,
            ])
            ->assertSessionHas('success');

        $this->assertSame('20', Setting::getValue('late_tolerance_minutes'));

        $schedule = WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => '2026-12-28',
            'scheduled_start_at' => '2026-12-28 07:00:00',
            'scheduled_end_at' => '2026-12-28 14:00:00',
            'created_by' => $admin->id,
        ]);

        // With new 20-minute tolerance, 07:15 WIB is still allowed (late)
        $att = app(AttendanceService::class)->checkIn(
            $member,
            $schedule,
            Carbon::parse('2026-12-28 07:15:00', 'Asia/Jakarta')
        );
        $this->assertSame(Attendance::STATUS_LATE, $att->status);
    }

    public function test_member_cannot_access_reports_or_settings(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('admin.laporan'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.laporan.export'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.pengaturan'))->assertForbidden();
        $this->actingAs($member)->put(route('admin.pengaturan.update'), [])->assertForbidden();
    }

    public function test_login_and_layouts_render_single_password_toggle_drawer_and_pwa_manifest(): void
    {
        $loginHtml = $this->get(route('login'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($loginHtml, 'data-password-toggle'));
        $this->assertStringContainsString('login-toserba-bg.jpg', $loginHtml);
        $this->assertStringContainsString('manifest.webmanifest', $loginHtml);

        $admin = User::factory()->admin()->create();
        $adminHtml = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('admin-drawer-open', $adminHtml);
        $this->assertStringContainsString('admin-backdrop', $adminHtml);
        $this->assertStringContainsString('manifest.webmanifest', $adminHtml);
    }
}
