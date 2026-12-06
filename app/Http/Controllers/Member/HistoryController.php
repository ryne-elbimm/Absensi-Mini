<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $member = $request->user();
        $month = $request->query('month', now()->format('Y-m'));

        $schedules = WorkSchedule::query()
            ->with(['shift:id,name,is_overnight', 'attendance'])
            ->where('user_id', $member->id)
            ->when($month, fn ($q) => $q->where('work_date', 'like', "{$month}%"))
            ->orderByDesc('work_date')
            ->paginate(15, ['*'], 'absensi_page')
            ->withQueryString();

        $leaveRequests = LeaveRequest::query()
            ->where('user_id', $member->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('member.riwayat', [
            'month' => $month,
            'schedules' => $schedules,
            'leaveRequests' => $leaveRequests,
        ]);
    }
}
