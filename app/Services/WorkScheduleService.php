<?php

namespace App\Services;

use App\Models\Shift;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkScheduleService
{
    /**
     * Compute scheduled_start_at and scheduled_end_at for a given date and shift.
     *
     * @return array{scheduled_start_at: Carbon, scheduled_end_at: Carbon}
     */
    public function calculateWindow(string $workDate, Shift $shift): array
    {
        $start = Carbon::parse("{$workDate} {$shift->start_time}");
        $end = Carbon::parse("{$workDate} {$shift->end_time}");

        if ($shift->is_overnight || $end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return [
            'scheduled_start_at' => $start,
            'scheduled_end_at' => $end,
        ];
    }

    public function createSingle(User $member, Shift $shift, string $workDate, User $admin): WorkSchedule
    {
        $this->ensureActiveMemberAndShift($member, $shift);

        if (WorkSchedule::query()->where('user_id', $member->id)->whereDate('work_date', $workDate)->exists()) {
            throw ValidationException::withMessages([
                'work_date' => "{$member->name} sudah memiliki jadwal pada tanggal {$workDate}.",
            ]);
        }

        $window = $this->calculateWindow($workDate, $shift);

        return WorkSchedule::query()->create([
            'user_id' => $member->id,
            'shift_id' => $shift->id,
            'work_date' => $workDate,
            'scheduled_start_at' => $window['scheduled_start_at'],
            'scheduled_end_at' => $window['scheduled_end_at'],
            'created_by' => $admin->id,
        ]);
    }

    /**
     * Create schedules for multiple members across a date range atomically.
     *
     * @param  list<int>  $userIds
     * @return int Number of schedules created
     */
    public function createBulk(array $userIds, Shift $shift, string $startDate, string $endDate, User $admin): int
    {
        if (! $shift->is_active) {
            throw ValidationException::withMessages([
                'shift_id' => 'Shift yang dipilih sedang nonaktif.',
            ]);
        }

        $members = User::query()
            ->active()
            ->role(User::ROLE_MEMBER)
            ->whereNull('archived_at')
            ->whereIn('id', $userIds)
            ->get();

        if ($members->count() !== count(array_unique($userIds))) {
            throw ValidationException::withMessages([
                'user_ids' => 'Sebagian karyawan yang dipilih tidak aktif atau bukan Member.',
            ]);
        }

        $period = CarbonPeriod::create($startDate, $endDate);
        $dates = collect($period)->map(fn (Carbon $d) => $d->toDateString())->all();

        $conflicts = WorkSchedule::query()
            ->with('user:id,name')
            ->whereIn('user_id', $members->pluck('id'))
            ->whereIn('work_date', $dates)
            ->get();

        if ($conflicts->isNotEmpty()) {
            $first = $conflicts->first();
            throw ValidationException::withMessages([
                'start_date' => "Jadwal ganda terdeteksi: {$first->user->name} sudah terjadwal pada {$first->work_date->format('Y-m-d')}.",
            ]);
        }

        return DB::transaction(function () use ($members, $dates, $shift, $admin) {
            $created = 0;

            foreach ($members as $member) {
                foreach ($dates as $date) {
                    $window = $this->calculateWindow($date, $shift);

                    WorkSchedule::query()->create([
                        'user_id' => $member->id,
                        'shift_id' => $shift->id,
                        'work_date' => $date,
                        'scheduled_start_at' => $window['scheduled_start_at'],
                        'scheduled_end_at' => $window['scheduled_end_at'],
                        'created_by' => $admin->id,
                    ]);

                    $created++;
                }
            }

            return $created;
        });
    }

    public function updateSchedule(WorkSchedule $schedule, Shift $shift, string $workDate): WorkSchedule
    {
        $this->ensureNoHistoricalData($schedule, 'Jadwal yang sudah memiliki absensi, tugas, atau izin tidak dapat diubah.');

        if (! $shift->is_active) {
            throw ValidationException::withMessages([
                'shift_id' => 'Shift yang dipilih sedang nonaktif.',
            ]);
        }

        $duplicate = WorkSchedule::query()
            ->where('user_id', $schedule->user_id)
            ->whereDate('work_date', $workDate)
            ->whereKeyNot($schedule->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'work_date' => 'Karyawan sudah memiliki jadwal lain pada tanggal tersebut.',
            ]);
        }

        $window = $this->calculateWindow($workDate, $shift);

        $schedule->update([
            'shift_id' => $shift->id,
            'work_date' => $workDate,
            'scheduled_start_at' => $window['scheduled_start_at'],
            'scheduled_end_at' => $window['scheduled_end_at'],
        ]);

        return $schedule->refresh();
    }

    public function deleteSchedule(WorkSchedule $schedule): void
    {
        $this->ensureNoHistoricalData($schedule, 'Jadwal yang sudah memiliki absensi, tugas, atau izin tidak dapat dihapus.');
        $schedule->delete();
    }

    public function hasHistoricalData(WorkSchedule $schedule): bool
    {
        return $schedule->attendance()->exists()
            || $schedule->taskAssignments()->exists()
            || $schedule->leaveRequests()->exists();
    }

    private function ensureNoHistoricalData(WorkSchedule $schedule, string $message): void
    {
        if ($this->hasHistoricalData($schedule)) {
            throw ValidationException::withMessages([
                'schedule' => $message,
            ]);
        }
    }

    private function ensureActiveMemberAndShift(User $member, Shift $shift): void
    {
        if (! $member->is_active || $member->archived_at !== null || ! $member->isMember()) {
            throw ValidationException::withMessages([
                'user_id' => 'Karyawan harus berstatus Member aktif.',
            ]);
        }

        if (! $shift->is_active) {
            throw ValidationException::withMessages([
                'shift_id' => 'Shift yang dipilih sedang nonaktif.',
            ]);
        }
    }
}
