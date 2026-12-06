<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Evaluate check-in availability and warning message for a work schedule.
     *
     * @return array{state: string, can_check_in: bool, message: ?string, earliest_at: Carbon, late_cutoff_at: Carbon}
     */
    public function getCheckInWindowState(WorkSchedule $schedule, ?Carbon $now = null): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = ($now ?? now())->copy()->timezone($tz);

        $beforeWindow = (int) Setting::getValue('checkin_window_before_minutes', 60);
        $lateTolerance = (int) Setting::getValue('late_tolerance_minutes', 10);

        $startAt = $schedule->scheduled_start_at->copy()->timezone($tz);
        $earliestAllowed = $startAt->copy()->subMinutes($beforeWindow);
        $lateCutoff = $startAt->copy()->addMinutes($lateTolerance);

        $attendance = $schedule->attendance;
        if ($attendance) {
            if (in_array($attendance->status, [Attendance::STATUS_LEAVE, Attendance::STATUS_SICK], true)) {
                return [
                    'state' => 'on_leave',
                    'can_check_in' => false,
                    'message' => 'Anda sedang tercatat izin/sakit untuk jadwal ini.',
                    'earliest_at' => $earliestAllowed,
                    'late_cutoff_at' => $lateCutoff,
                ];
            }

            if ($attendance->check_in_at !== null && $attendance->check_out_at !== null) {
                return [
                    'state' => 'completed',
                    'can_check_in' => false,
                    'message' => 'Kamu sudah melakukan check-in hari ini.',
                    'earliest_at' => $earliestAllowed,
                    'late_cutoff_at' => $lateCutoff,
                ];
            }

            if ($attendance->check_in_at !== null) {
                return [
                    'state' => 'checked_in',
                    'can_check_in' => false,
                    'message' => 'Kamu sudah melakukan check-in hari ini.',
                    'earliest_at' => $earliestAllowed,
                    'late_cutoff_at' => $lateCutoff,
                ];
            }
        }

        if ($now->lessThan($earliestAllowed)) {
            return [
                'state' => 'not_open',
                'can_check_in' => false,
                'message' => "Check-in belum dibuka. Tersedia mulai pukul {$earliestAllowed->format('H:i')}.",
                'earliest_at' => $earliestAllowed,
                'late_cutoff_at' => $lateCutoff,
            ];
        }

        if ($now->greaterThan($lateCutoff)) {
            return [
                'state' => 'expired',
                'can_check_in' => false,
                'message' => "Check-in tidak dapat dilakukan karena sudah melewati batas toleransi keterlambatan pukul {$lateCutoff->format('H:i')}.",
                'earliest_at' => $earliestAllowed,
                'late_cutoff_at' => $lateCutoff,
            ];
        }

        if ($now->greaterThan($startAt)) {
            return [
                'state' => 'late_allowed',
                'can_check_in' => true,
                'message' => 'Kamu terlambat. Segera lakukan check-in.',
                'earliest_at' => $earliestAllowed,
                'late_cutoff_at' => $lateCutoff,
            ];
        }

        return [
            'state' => 'open',
            'can_check_in' => true,
            'message' => null,
            'earliest_at' => $earliestAllowed,
            'late_cutoff_at' => $lateCutoff,
        ];
    }

    public function checkIn(User $member, WorkSchedule $schedule, ?Carbon $now = null): Attendance
    {
        if ($schedule->user_id !== $member->id || ! $member->is_active || $member->archived_at !== null) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda tidak berhak melakukan check-in pada jadwal ini.',
            ]);
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = ($now ?? now())->copy()->timezone($tz);
        $beforeWindow = (int) Setting::getValue('checkin_window_before_minutes', 60);
        $lateTolerance = (int) Setting::getValue('late_tolerance_minutes', 10);

        return DB::transaction(function () use ($member, $schedule, $now, $tz, $beforeWindow, $lateTolerance) {
            $lockedSchedule = WorkSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $hasApprovedLeave = LeaveRequest::query()
                ->where('user_id', $member->id)
                ->where('status', LeaveRequest::STATUS_APPROVED)
                ->whereDate('start_date', '<=', $lockedSchedule->work_date)
                ->whereDate('end_date', '>=', $lockedSchedule->work_date)
                ->exists();

            if ($hasApprovedLeave) {
                throw ValidationException::withMessages([
                    'attendance' => 'Check-in ditolak karena Anda memiliki izin yang sudah disetujui pada tanggal ini.',
                ]);
            }

            $existing = Attendance::query()
                ->where('work_schedule_id', $lockedSchedule->id)
                ->lockForUpdate()
                ->first();

            if ($existing && in_array($existing->status, [Attendance::STATUS_LEAVE, Attendance::STATUS_SICK], true)) {
                throw ValidationException::withMessages([
                    'attendance' => 'Check-in ditolak karena Anda memiliki status izin/sakit pada jadwal ini.',
                ]);
            }

            if ($existing && $existing->check_in_at !== null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Kamu sudah melakukan check-in hari ini.',
                ]);
            }

            $startAt = $lockedSchedule->scheduled_start_at->copy()->timezone($tz);
            $earliestAllowed = $startAt->copy()->subMinutes($beforeWindow);
            $lateCutoff = $startAt->copy()->addMinutes($lateTolerance);

            if ($now->lessThan($earliestAllowed)) {
                throw ValidationException::withMessages([
                    'attendance' => "Check-in belum dibuka. Tersedia mulai pukul {$earliestAllowed->format('H:i')}.",
                ]);
            }

            if ($now->greaterThan($lateCutoff)) {
                throw ValidationException::withMessages([
                    'attendance' => "Check-in tidak dapat dilakukan karena sudah melewati batas toleransi keterlambatan pukul {$lateCutoff->format('H:i')}.",
                ]);
            }

            $status = $now->greaterThan($startAt)
                ? Attendance::STATUS_LATE
                : Attendance::STATUS_PRESENT;

            if ($existing) {
                $existing->update([
                    'check_in_at' => $now,
                    'status' => $status,
                ]);

                return $existing->refresh();
            }

            return Attendance::query()->create([
                'work_schedule_id' => $lockedSchedule->id,
                'check_in_at' => $now,
                'status' => $status,
                'is_manual_entry' => false,
            ]);
        });
    }

    public function checkOut(User $member, WorkSchedule $schedule, ?Carbon $now = null): Attendance
    {
        if ($schedule->user_id !== $member->id || ! $member->is_active || $member->archived_at !== null) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda tidak berhak melakukan check-out pada jadwal ini.',
            ]);
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = ($now ?? now())->copy()->timezone($tz);
        $afterWindow = (int) Setting::getValue('checkout_window_after_minutes', 240);

        return DB::transaction(function () use ($schedule, $now, $tz, $afterWindow) {
            $lockedSchedule = WorkSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $attendance = Attendance::query()
                ->where('work_schedule_id', $lockedSchedule->id)
                ->lockForUpdate()
                ->first();

            if (! $attendance || $attendance->check_in_at === null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Anda harus melakukan check-in terlebih dahulu sebelum check-out.',
                ]);
            }

            if ($attendance->check_out_at !== null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Anda sudah melakukan check-out untuk jadwal ini.',
                ]);
            }

            $endAt = $lockedSchedule->scheduled_end_at->copy()->timezone($tz);
            $latestAllowed = $endAt->copy()->addMinutes($afterWindow);
            if ($now->greaterThan($latestAllowed)) {
                throw ValidationException::withMessages([
                    'attendance' => 'Batas waktu check-out sudah lewat. Catatan check-in Anda tetap tersimpan; hubungi Admin untuk koreksi.',
                ]);
            }

            $attendance->update([
                'check_out_at' => $now,
            ]);

            return $attendance->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function manualUpsert(WorkSchedule $schedule, array $data, User $admin): Attendance
    {
        return DB::transaction(function () use ($schedule, $data, $admin) {
            $attendance = Attendance::query()
                ->where('work_schedule_id', $schedule->id)
                ->lockForUpdate()
                ->first();

            $previousValues = $attendance ? [
                'check_in_at' => $attendance->check_in_at?->toDateTimeString(),
                'check_out_at' => $attendance->check_out_at?->toDateTimeString(),
                'status' => $attendance->status,
                'notes' => $attendance->notes,
            ] : null;

            $payload = [
                'check_in_at' => $data['check_in_at'] ?? null,
                'check_out_at' => $data['check_out_at'] ?? null,
                'status' => $data['status'],
                'is_manual_entry' => true,
                'notes' => $data['notes'] ?? null,
            ];

            if ($attendance) {
                $attendance->update($payload);
                $action = AttendanceLog::ACTION_UPDATE;
            } else {
                $attendance = Attendance::query()->create([
                    'work_schedule_id' => $schedule->id,
                    ...$payload,
                ]);
                $action = AttendanceLog::ACTION_CREATE;
            }

            $attendance->refresh();

            AttendanceLog::query()->create([
                'attendance_id' => $attendance->id,
                'acted_by' => $admin->id,
                'action' => $action,
                'reason' => trim($data['reason']),
                'previous_values' => $previousValues,
                'new_values' => [
                    'check_in_at' => $attendance->check_in_at?->toDateTimeString(),
                    'check_out_at' => $attendance->check_out_at?->toDateTimeString(),
                    'status' => $attendance->status,
                    'notes' => $attendance->notes,
                ],
                'created_at' => now(),
            ]);

            return $attendance;
        });
    }
}
