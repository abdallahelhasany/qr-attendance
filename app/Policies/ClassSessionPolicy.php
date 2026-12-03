<?php

namespace App\Policies;

use App\Models\ClassSession;
use App\Models\User;

class ClassSessionPolicy
{
    public function view(User $user, ClassSession $session): bool
    {
        return $session->group->teacher_id === $user->id || $session->group->isEnrolled($user);
    }

    public function manage(User $user, ClassSession $session): bool
    {
        return $user->isTeacher() && $session->group->teacher_id === $user->id;
    }
}
