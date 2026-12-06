<?php

namespace App\Services;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DepartmentService
{
    public function assignMember(Department $department, User $user): void
    {
        $alreadyActive = DB::table('department_user')
            ->where('department_id', $department->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->exists();

        if ($alreadyActive) {
            return;
        }

        DB::table('department_user')->insert([
            'department_id' => $department->id,
            'user_id' => $user->id,
            'is_active' => true,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
    }

    public function unassignMember(Department $department, User $user): void
    {
        DB::table('department_user')
            ->where('department_id', $department->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'unassigned_at' => now(),
            ]);
    }
}
