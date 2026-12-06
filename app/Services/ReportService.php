<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function buildScheduleQuery(array $filters): Builder
    {
        return WorkSchedule::query()
            ->with(['user.activeDepartments:id,name', 'shift:id,name,is_overnight', 'attendance'])
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('work_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('work_date', '<=', $filters['date_to']))
            ->when(! empty($filters['user_id']), fn ($q) => $q->where('user_id', $filters['user_id']))
            ->when(! empty($filters['shift_id']), fn ($q) => $q->where('shift_id', $filters['shift_id']))
            ->when(! empty($filters['department_id']), fn ($q) => $q->whereHas(
                'user.activeDepartments',
                fn ($dq) => $dq->where('departments.id', $filters['department_id'])
            ))
            ->orderByDesc('work_date')
            ->orderBy('scheduled_start_at');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float>
     */
    public function computeSummary(array $filters): array
    {
        $schedules = $this->buildScheduleQuery($filters)->get();
        $now = now();

        $present = 0;
        $late = 0;
        $leave = 0;
        $sick = 0;
        $absent = 0;
        $incomplete = 0;
        $upcoming = 0;

        foreach ($schedules as $schedule) {
            $att = $schedule->attendance;

            if ($att) {
                match ($att->status) {
                    Attendance::STATUS_PRESENT => $present++,
                    Attendance::STATUS_LATE => $late++,
                    Attendance::STATUS_LEAVE => $leave++,
                    Attendance::STATUS_SICK => $sick++,
                    Attendance::STATUS_ABSENT => $absent++,
                    Attendance::STATUS_INCOMPLETE => $incomplete++,
                    default => null,
                };

                continue;
            }

            if ($schedule->scheduled_end_at->lessThan($now)) {
                $absent++;
            } else {
                $upcoming++;
            }
        }

        $evaluatedCount = $present + $late + $leave + $sick + $absent + $incomplete;
        $attendanceRate = $evaluatedCount > 0
            ? round((($present + $late) / $evaluatedCount) * 100, 1)
            : 0.0;

        return [
            'total_schedules' => $schedules->count(),
            'evaluated_count' => $evaluatedCount,
            'present' => $present,
            'late' => $late,
            'leave' => $leave,
            'sick' => $sick,
            'absent' => $absent,
            'incomplete' => $incomplete,
            'upcoming' => $upcoming,
            'attendance_rate' => $attendanceRate,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{pending: int, approved: int, rejected: int}
     */
    public function computeLeaveSummary(array $filters): array
    {
        $query = LeaveRequest::query()
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('end_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('start_date', '<=', $filters['date_to']))
            ->when(! empty($filters['user_id']), fn ($q) => $q->where('user_id', $filters['user_id']));

        return [
            'pending' => (clone $query)->where('status', LeaveRequest::STATUS_PENDING)->count(),
            'approved' => (clone $query)->where('status', LeaveRequest::STATUS_APPROVED)->count(),
            'rejected' => (clone $query)->where('status', LeaveRequest::STATUS_REJECTED)->count(),
        ];
    }

    public function buildExcelXml(Collection $schedules): string
    {
        $escape = fn (?string $val): string => htmlspecialchars((string) ($val ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $rowsXml = '';
        $headers = ['Tanggal Kerja', 'NIP', 'Nama Karyawan', 'Bagian Kerja', 'Shift', 'Check-in', 'Check-out', 'Status'];
        $rowsXml .= '<Row>';
        foreach ($headers as $h) {
            $rowsXml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">'.$escape($h).'</Data></Cell>';
        }
        $rowsXml .= '</Row>';

        $now = now();
        foreach ($schedules as $sched) {
            $att = $sched->attendance;
            $status = $att?->status ?? ($sched->scheduled_end_at->lessThan($now) ? 'absent' : 'terjadwal');
            $depts = $sched->user->activeDepartments->pluck('name')->implode(', ') ?: '-';

            $cells = [
                $sched->work_date->format('Y-m-d'),
                $sched->user->identity_number,
                $sched->user->name,
                $depts,
                $sched->shift->name,
                $att?->check_in_at?->format('Y-m-d H:i') ?? '-',
                $att?->check_out_at?->format('Y-m-d H:i') ?? '-',
                ucfirst($status),
            ];

            $rowsXml .= '<Row>';
            foreach ($cells as $cell) {
                $rowsXml .= '<Cell><Data ss:Type="String">'.$escape($cell).'</Data></Cell>';
            }
            $rowsXml .= '</Row>';
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Styles>
  <Style ss:ID="Header">
   <Font ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#00652C" ss:Pattern="Solid"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="Laporan Absensi">
  <Table>{$rowsXml}</Table>
 </Worksheet>
</Workbook>
XML;
    }
}
