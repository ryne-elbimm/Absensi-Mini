<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\StoreLeaveRequest;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function __construct(private readonly LeaveRequestService $leaveService) {}

    public function index(Request $request): View
    {
        $leaveRequests = LeaveRequest::query()
            ->where('user_id', $request->user()->id)
            ->with('reviewer:id,name')
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('member.izin.index', [
            'leaveRequests' => $leaveRequests,
        ]);
    }

    public function create(): View
    {
        return view('member.izin.create');
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $leave = $this->leaveService->submit($request->user(), $request->validated());

        return redirect()
            ->route('member.izin.show', $leave)
            ->with('success', 'Pengajuan izin berhasil dikirim dan menunggu persetujuan Admin.');
    }

    public function show(LeaveRequest $leave): View
    {
        Gate::authorize('view', $leave);

        $leave->load(['reviewer:id,name', 'workSchedules.shift']);

        return view('member.izin.show', [
            'leave' => $leave,
        ]);
    }
}
