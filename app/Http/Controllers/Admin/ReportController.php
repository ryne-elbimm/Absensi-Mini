<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Shift;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request): View
    {
        $filters = [
            'date_from' => $request->query('date_from', now()->startOfMonth()->toDateString()),
            'date_to' => $request->query('date_to', now()->toDateString()),
            'user_id' => $request->query('user_id'),
            'department_id' => $request->query('department_id'),
            'shift_id' => $request->query('shift_id'),
        ];

        $schedules = $this->reportService->buildScheduleQuery($filters)
            ->paginate(25)
            ->withQueryString();

        return view('admin.reports.index', [
            'filters' => $filters,
            'schedules' => $schedules,
            'summary' => $this->reportService->computeSummary($filters),
            'leaveSummary' => $this->reportService->computeLeaveSummary($filters),
            'members' => User::query()->role(User::ROLE_MEMBER)->orderBy('name')->get(['id', 'name', 'identity_number']),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'shifts' => Shift::query()->orderBy('start_time')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request): Response
    {
        $filters = [
            'date_from' => $request->query('date_from', now()->startOfMonth()->toDateString()),
            'date_to' => $request->query('date_to', now()->toDateString()),
            'user_id' => $request->query('user_id'),
            'department_id' => $request->query('department_id'),
            'shift_id' => $request->query('shift_id'),
        ];

        $schedules = $this->reportService->buildScheduleQuery($filters)->get();
        $xml = $this->reportService->buildExcelXml($schedules);
        $filename = "laporan-absensi-{$filters['date_from']}-sd-{$filters['date_to']}.xls";

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
