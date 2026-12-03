<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $group->teacher_id === $user->id || $group->isEnrolled($user);
    }

    public function manage(User $user, Group $group): bool
    {
        return $user->isTeacher() && $group->teacher_id === $user->id;
    }
}
