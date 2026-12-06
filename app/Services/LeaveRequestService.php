<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveRequestService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(User $member, array $data): LeaveRequest
    {
        $startDate = $data['start_date'];
        $endDate = $data['end_date'];

        $overlapping = LeaveRequest::query()
            ->where('user_id', $member->id)
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();

        if ($overlapping) {
            throw ValidationException::withMessages([
                'start_date' => 'Rentang tanggal pengajuan bertabrakan dengan pengajuan izin yang masih menunggu atau sudah disetujui.',
            ]);
        }

        return LeaveRequest::query()->create([
            'user_id' => $member->id,
            'type' => $data['type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => trim($data['reason']),
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
    }

    public function approve(LeaveRequest $leave, User $admin, ?string $reviewNote = null): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $admin, $reviewNote) {
            $lockedLeave = LeaveRequest::query()->whereKey($leave->id)->lockForUpdate()->firstOrFail();

            if ($lockedLeave->status !== LeaveRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'leave' => 'Hanya pengajuan berstatus Menunggu yang dapat disetujui.',
                ]);
            }

            $overlappingApproved = LeaveRequest::query()
                ->where('user_id', $lockedLeave->user_id)
                ->where('status', LeaveRequest::STATUS_APPROVED)
                ->whereKeyNot($lockedLeave->id)
                ->whereDate('start_date', '<=', $lockedLeave->end_date)
                ->whereDate('end_date', '>=', $lockedLeave->start_date)
                ->exists();

            if ($overlappingApproved) {
                throw ValidationException::withMessages([
                    'leave' => 'Terdapat pengajuan izin lain yang sudah disetujui pada rentang tanggal tersebut.',
                ]);
            }

            $schedules = WorkSchedule::query()
                ->where('user_id', $lockedLeave->user_id)
                ->whereDate('work_date', '>=', $lockedLeave->start_date)
                ->whereDate('work_date', '<=', $lockedLeave->end_date)
                ->lockForUpdate()
                ->get();

            foreach ($schedules as $schedule) {
                $existingAttendance = Attendance::query()
                    ->where('work_schedule_id', $schedule->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingAttendance && ($existingAttendance->check_in_at !== null || in_array($existingAttendance->status, [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_INCOMPLETE], true))) {
                    throw ValidationException::withMessages([
                        'leave' => "Konflik absensi pada tanggal {$schedule->work_date->format('d M Y')}: karyawan sudah tercatat hadir/absen. Selesaikan atau koreksi absensi terlebih dahulu.",
                    ]);
                }
            }

            $lockedLeave->update([
                'status' => LeaveRequest::STATUS_APPROVED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $reviewNote ? trim($reviewNote) : null,
            ]);

            if ($schedules->isNotEmpty()) {
                $lockedLeave->workSchedules()->syncWithoutDetaching($schedules->pluck('id')->all());

                $attendanceStatus = $lockedLeave->type === LeaveRequest::TYPE_SAKIT
                    ? Attendance::STATUS_SICK
                    : Attendance::STATUS_LEAVE;

                foreach ($schedules as $schedule) {
                    Attendance::query()->updateOrCreate(
                        ['work_schedule_id' => $schedule->id],
                        [
                            'status' => $attendanceStatus,
                            'is_manual_entry' => false,
                            'notes' => "Izin disetujui ({$lockedLeave->type}): {$lockedLeave->reason}",
                        ]
                    );
                }
            }

            return $lockedLeave->refresh();
        });
    }

    public function reject(LeaveRequest $leave, User $admin, ?string $reviewNote = null): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $admin, $reviewNote) {
            $lockedLeave = LeaveRequest::query()->whereKey($leave->id)->lockForUpdate()->firstOrFail();

            if ($lockedLeave->status !== LeaveRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'leave' => 'Hanya pengajuan berstatus Menunggu yang dapat ditolak.',
                ]);
            }

            $lockedLeave->update([
                'status' => LeaveRequest::STATUS_REJECTED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $reviewNote ? trim($reviewNote) : null,
            ]);

            return $lockedLeave->refresh();
        });
    }
}
