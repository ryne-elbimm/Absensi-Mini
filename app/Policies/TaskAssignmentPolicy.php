<?php

namespace App\Policies;

use App\Models\TaskAssignment;
use App\Models\User;

class TaskAssignmentPolicy
{
    public function update(User $user, TaskAssignment $assignment): bool
    {
        return $user->isMember() && $assignment->user_id === $user->id;
    }
}
