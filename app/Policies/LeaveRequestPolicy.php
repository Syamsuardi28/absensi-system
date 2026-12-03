<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $this->teacherCanManage($user, $leaveRequest);
        }

        return $leaveRequest->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function approve(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->status->value !== 'pending') {
            return false;
        }

        return $this->canManage($user, $leaveRequest);
    }

    public function reject(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->status->value !== 'pending') {
            return false;
        }

        return $this->canManage($user, $leaveRequest);
    }

    public function viewPending(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'teacher']);
    }

    private function canManage(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && $this->teacherCanManage($user, $leaveRequest);
    }

    private function teacherCanManage(User $user, LeaveRequest $leaveRequest): bool
    {
        $teacher = $user->teacher;
        $classId = $leaveRequest->user?->student?->class_id;

        return $teacher !== null && $classId !== null && $teacher->teachesClass($classId);
    }
}
