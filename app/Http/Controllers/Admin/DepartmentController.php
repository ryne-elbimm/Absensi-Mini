<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDepartmentRequest;
use App\Http\Requests\Admin\UpdateDepartmentRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\DepartmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(private readonly DepartmentService $departmentService) {}

    public function index(): View
    {
        $departments = Department::query()
            ->withCount('activeUsers')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.departments.index', [
            'departments' => $departments,
        ]);
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $department = Department::query()->create([
            'name' => trim($request->validated('name')),
            'description' => $request->validated('description'),
            'is_active' => true,
        ]);

        return back()->with('success', "Bagian kerja {$department->name} berhasil ditambahkan.");
    }

    public function show(Department $department): View
    {
        $activeMembers = $department->activeUsers()
            ->orderBy('name')
            ->get();

        $activeMemberIds = $activeMembers->pluck('id')->all();

        $availableMembers = User::query()
            ->active()
            ->role(User::ROLE_MEMBER)
            ->whereNull('archived_at')
            ->whereNotIn('id', $activeMemberIds)
            ->orderBy('name')
            ->get();

        $history = $department->users()
            ->orderByPivot('assigned_at', 'desc')
            ->limit(25)
            ->get();

        return view('admin.departments.show', [
            'department' => $department,
            'activeMembers' => $activeMembers,
            'availableMembers' => $availableMembers,
            'history' => $history,
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update([
            'name' => trim($request->validated('name')),
            'description' => $request->validated('description'),
        ]);

        return back()->with('success', "Bagian kerja {$department->name} berhasil diperbarui.");
    }

    public function toggleActive(Department $department): RedirectResponse
    {
        $department->update(['is_active' => ! $department->is_active]);
        $label = $department->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Bagian kerja {$department->name} berhasil {$label}.");
    }

    public function assignMember(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()->active()->role(User::ROLE_MEMBER)->findOrFail($data['user_id']);
        $this->departmentService->assignMember($department, $user);

        return back()->with('success', "{$user->name} ditempatkan di bagian {$department->name}.");
    }

    public function unassignMember(Department $department, User $user): RedirectResponse
    {
        $this->departmentService->unassignMember($department, $user);

        return back()->with('success', "{$user->name} dilepas dari bagian {$department->name} (riwayat tetap tersimpan).");
    }
}
