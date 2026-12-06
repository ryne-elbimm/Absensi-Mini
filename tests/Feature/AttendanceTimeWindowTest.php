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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttendanceTimeWindowTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_check_in_window_before_open_at_open_before_start_at_cutoff_and_after_cutoff(): void
    {
        Setting::setValue('late_tolerance_minutes', '10', 'attendance');
        Setting::setValue('checkin_window_before_minutes', '60', 'attendance');

        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('10', Setting::getValue('late_tolerance_minutes'));

        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $shift = Shift::query()->where('name', 'Pagi')->firstOrFail(); // 07:00
        $service = app(AttendanceService::class);

        $makeSchedule = function () use ($admin, $shift): WorkSchedule {
            $member = User::factory()->create();

            return WorkSchedule::query()->create([
                'user_id' => $member->id,
                'shift_id' => $shift->id,
                'work_date' => '2026-12-07',
                'scheduled_start_at' => '2026-12-07 07:00:00',
                'scheduled_end_at' => '2026-12-07 14:00:00',
                'created_by' => $admin->id,
            ]);
        };

        // 1. Before opening (05:59) -> rejected
        $s1 = $makeSchedule();
        $stateBefore = $service->getCheckInWindowState($s1, Carbon::parse('2026-12-07 05:59:00', 'Asia/Jakarta'));
        $this->assertSame('not_open', $stateBefore['state']);
        $this->assertFalse($stateBefore['can_check_in']);
        $this->assertSame('Check-in belum dibuka. Tersedia mulai pukul 06:00.', $stateBefore['message']);

        try {
            $service->checkIn($s1->user, $s1, Carbon::parse('2026-12-07 05:59:00', 'Asia/Jakarta'));
            $this->fail('Expected ValidationException before opening window.');
        } catch (ValidationException $e) {
            $this->assertSame('Check-in belum dibuka. Tersedia mulai pukul 06:00.', $e->errors()['attendance'][0]);
        }

        // 2. Exactly at opening (06:00) -> allowed, present
        $s2 = $makeSchedule();
        $att2 = $service->checkIn($s2->user, $s2, Carbon::parse('2026-12-07 06:00:00', 'Asia/Jakarta'));
        $this->assertSame(Attendance::STATUS_PRESENT, $att2->status);

        // 3. Before scheduled start (06:45) -> allowed, present
        $s3 = $makeSchedule();
        $att3 = $service->checkIn($s3->user, $s3, Carbon::parse('2026-12-07 06:45:00', 'Asia/Jakarta'));
        $this->assertSame(Attendance::STATUS_PRESENT, $att3->status);

        // 4. Exactly at late cutoff (07:10) -> allowed, late + warning message on UI state
        $s4 = $makeSchedule();
        $stateLate = $service->getCheckInWindowState($s4, Carbon::parse('2026-12-07 07:10:00', 'Asia/Jakarta'));
        $this->assertSame('late_allowed', $stateLate['state']);
        $this->assertTrue($stateLate['can_check_in']);
        $this->assertSame('Kamu terlambat. Segera lakukan check-in.', $stateLate['message']);

        $att4 = $service->checkIn($s4->user, $s4, Carbon::parse('2026-12-07 07:10:00', 'Asia/Jakarta'));
        $this->assertSame(Attendance::STATUS_LATE, $att4->status);

        // Already checked in state message
        $s4->load('attendance');
        $stateDone = $service->getCheckInWindowState($s4, Carbon::parse('2026-12-07 07:12:00', 'Asia/Jakarta'));
        $this->assertSame('checked_in', $stateDone['state']);
        $this->assertSame('Kamu sudah melakukan check-in hari ini.', $stateDone['message']);

        // 5. One minute after late cutoff (07:11) -> rejected with expired message
        $s5 = $makeSchedule();
        $stateExpired = $service->getCheckInWindowState($s5, Carbon::parse('2026-12-07 07:11:00', 'Asia/Jakarta'));
        $this->assertSame('expired', $stateExpired['state']);
        $this->assertFalse($stateExpired['can_check_in']);
        $this->assertSame(
            'Check-in tidak dapat dilakukan karena sudah melewati batas toleransi keterlambatan pukul 07:10.',
            $stateExpired['message']
        );

        try {
            $service->checkIn($s5->user, $s5, Carbon::parse('2026-12-07 07:11:00', 'Asia/Jakarta'));
            $this->fail('Expected ValidationException after late cutoff.');
        } catch (ValidationException $e) {
            $this->assertSame(
                'Check-in tidak dapat dilakukan karena sudah melewati batas toleransi keterlambatan pukul 07:10.',
                $e->errors()['attendance'][0]
            );
        }
    }

    public function test_different_shift_start_time_and_timezone_normalization(): void
    {
        $admin = User::query()->where('identity_number', 'ADM001')->firstOrFail();
        $siang = Shift::query()->where('name', 'Siang')->firstOrFail(); // 14:00 - 21:00
        $service = app(AttendanceService::class);

        $member = User::factory()->create();
        $schedule = WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $siang->id,
            'work_date' => '2026-12-08',
            'scheduled_start_at' => '2026-12-08 14:00:00',
            'scheduled_end_at' => '2026-12-08 21:00:00',
            'created_by' => $admin->id,
        ]);

        // 07:05 UTC == 14:05 Asia/Jakarta -> must be normalized to 14:05 WIB (late_allowed, NOT not_open!)
        $utcTime = Carbon::parse('2026-12-08 07:05:00', 'UTC');
        $state = $service->getCheckInWindowState($schedule, $utcTime);
        $this->assertSame('late_allowed', $state['state']);
        $this->assertTrue($state['can_check_in']);

        $attendance = $service->checkIn($member, $schedule, $utcTime);
        $this->assertSame(Attendance::STATUS_LATE, $attendance->status);
        $this->assertSame('2026-12-08 14:05:00', $attendance->check_in_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }
}
