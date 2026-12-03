<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class UserPolicy
{
    public function scan(User $actor, User $target, ?Schedule $schedule = null): bool
    {
        if ($target->status?->value !== 'active') {
            return false;
        }

        if ($actor->id === $target->id) {
            if (! $schedule) {
                return true;
            }

            return $target->isStudent()
                && $target->student?->class_id === $schedule->class_id;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        if (! $actor->isTeacher() || ! $target->isStudent() || ! $target->student) {
            return false;
        }

        $teacher = $actor->teacher;

        if (! $teacher) {
            return false;
        }

        if ($schedule) {
            return $schedule->teacher_id === $teacher->id
                && $target->student->class_id === $schedule->class_id;
        }

        return $teacher->classIds()->contains($target->student->class_id);
    }
}
