<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAccountController extends Controller
{
    public function __construct(private readonly UserManagementService $userService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role', '');
        $status = $request->query('status', 'active');

        $users = User::query()
            ->with('activeDepartments:id,name')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%");
            }))
            ->when(in_array($role, [User::ROLE_ADMIN, User::ROLE_MEMBER], true), fn ($q) => $q->where('role', $role))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true)->whereNull('archived_at'))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false)->whereNull('archived_at'))
            ->when($status === 'archived', fn ($q) => $q->whereNotNull('archived_at'))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'departments' => Department::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->userService->createUser(
            $request->validated(),
            $request->validated('departments', [])
        );

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "Akun {$user->name} ({$user->identity_number}) berhasil dibuat.");
    }

    public function show(User $user): View
    {
        $user->load([
            'activeDepartments:id,name',
            'departments' => fn ($q) => $q->orderByPivot('assigned_at', 'desc'),
            'workSchedules' => fn ($q) => $q->with('shift:id,name')->orderByDesc('work_date')->limit(15),
        ]);

        return view('admin.users.show', [
            'user' => $user,
        ]);
    }

    public function edit(User $user): View
    {
        $user->load('activeDepartments:id');

        return view('admin.users.edit', [
            'user' => $user,
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'selectedDepartmentIds' => $user->activeDepartments->pluck('id')->all(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->updateUser(
            $user,
            $request->validated(),
            $request->validated('departments', [])
        );

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    public function resetPassword(ResetPasswordRequest $request, User $user): RedirectResponse
    {
        $this->userService->resetPassword($user, $request->validated('password'));

        return back()->with('success', "Password untuk {$user->name} berhasil direset.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $updated = $this->userService->toggleActive($user);
        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$updated->name} berhasil {$label}.");
    }

    public function archive(User $user): RedirectResponse
    {
        $this->userService->archiveUser($user);

        return redirect()
            ->route('admin.karyawan-akun')
            ->with('success', "Akun {$user->name} berhasil diarsipkan.");
    }

    public function restore(User $user): RedirectResponse
    {
        $this->userService->restoreUser($user);

        return back()->with('success', "Akun {$user->name} berhasil dipulihkan dan diaktifkan.");
    }
}
