<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    public function view(User $user, Classroom $classroom): bool
    {
        return $user->isMemberOf($classroom);
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return $user->isTeacherOf($classroom);
    }

    public function delete(User $user, Classroom $classroom): bool
    {
        return $classroom->owner_id === $user->id;
    }

    public function manageContent(User $user, Classroom $classroom): bool
    {
        return $user->isTeacherOf($classroom);
    }

    public function grade(User $user, Classroom $classroom): bool
    {
        return $user->isTeacherOf($classroom);
    }
}
