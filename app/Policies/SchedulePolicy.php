<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    public function view(User $user, Schedule $schedule): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && $user->teacher?->id === $schedule->teacher_id;
    }

    public function recordSession(User $user, Schedule $schedule): bool
    {
        return $this->view($user, $schedule);
    }
}
