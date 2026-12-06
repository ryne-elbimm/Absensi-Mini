<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $departmentIds
     */
    public function createUser(array $data, array $departmentIds = []): User
    {
        return DB::transaction(function () use ($data, $departmentIds) {
            $user = User::query()->create([
                'identity_number' => trim($data['identity_number']),
                'name' => trim($data['name']),
                'email' => $data['email'] ?: null,
                'phone' => $data['phone'] ?: null,
                'role' => $data['role'],
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'archived_at' => null,
            ]);

            $this->syncDepartmentsPreservingHistory($user, $departmentIds);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $departmentIds
     */
    public function updateUser(User $user, array $data, array $departmentIds = []): User
    {
        return DB::transaction(function () use ($user, $data, $departmentIds) {
            $newRole = $data['role'];

            if ($user->isAdmin() && $newRole !== User::ROLE_ADMIN && $user->is_active) {
                $this->ensureNotLastActiveAdmin($user, 'Tidak dapat menurunkan role Admin aktif terakhir.');
            }

            $user->update([
                'identity_number' => trim($data['identity_number']),
                'name' => trim($data['name']),
                'email' => $data['email'] ?: null,
                'phone' => $data['phone'] ?: null,
                'role' => $newRole,
            ]);

            $this->syncDepartmentsPreservingHistory($user, $departmentIds);

            return $user->refresh();
        });
    }

    public function resetPassword(User $user, string $newPassword): void
    {
        $user->update([
            'password' => Hash::make($newPassword),
        ]);
    }

    public function toggleActive(User $user): User
    {
        if ($user->is_active && $user->isAdmin()) {
            $this->ensureNotLastActiveAdmin($user, 'Admin aktif terakhir tidak dapat dinonaktifkan.');
        }

        $nextActive = ! $user->is_active;

        $user->update([
            'is_active' => $nextActive,
            'archived_at' => $nextActive ? null : $user->archived_at,
        ]);

        return $user->refresh();
    }

    public function archiveUser(User $user): User
    {
        if ($user->isAdmin() && $user->is_active) {
            $this->ensureNotLastActiveAdmin($user, 'Admin aktif terakhir tidak dapat diarsipkan.');
        }

        $user->update([
            'is_active' => false,
            'archived_at' => now(),
        ]);

        return $user->refresh();
    }

    public function restoreUser(User $user): User
    {
        $user->update([
            'is_active' => true,
            'archived_at' => null,
        ]);

        return $user->refresh();
    }

    /**
     * Sync active departments while preserving historical department_user rows.
     *
     * @param  list<int>  $departmentIds
     */
    public function syncDepartmentsPreservingHistory(User $user, array $departmentIds): void
    {
        $targetIds = collect($departmentIds)->map(fn ($id) => (int) $id)->unique()->values();

        $activeRows = DB::table('department_user')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        $activeDeptIds = $activeRows->pluck('department_id')->map(fn ($id) => (int) $id);

        $toDeactivate = $activeDeptIds->diff($targetIds);
        if ($toDeactivate->isNotEmpty()) {
            DB::table('department_user')
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereIn('department_id', $toDeactivate->all())
                ->update([
                    'is_active' => false,
                    'unassigned_at' => now(),
                ]);
        }

        $toInsert = $targetIds->diff($activeDeptIds);
        $now = now();
        foreach ($toInsert as $deptId) {
            DB::table('department_user')->insert([
                'department_id' => $deptId,
                'user_id' => $user->id,
                'is_active' => true,
                'assigned_at' => $now,
                'unassigned_at' => null,
            ]);
        }
    }

    private function ensureNotLastActiveAdmin(User $user, string $message): void
    {
        $otherActiveAdmins = User::query()
            ->active()
            ->role(User::ROLE_ADMIN)
            ->whereNull('archived_at')
            ->whereKeyNot($user->id)
            ->count();

        if ($otherActiveAdmins === 0) {
            throw ValidationException::withMessages([
                'role' => $message,
            ]);
        }
    }
}
