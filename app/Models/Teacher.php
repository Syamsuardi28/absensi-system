<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Teacher extends Model
{
    protected $fillable = ['user_id', 'nip'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'teacher_subject')
            ->withTimestamps();
    }

    public function homeroomClass()
    {
        return $this->hasOne(SchoolClass::class, 'homeroom_teacher_id');
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function classIds(): \Illuminate\Support\Collection
    {
        return $this->schedules()
            ->pluck('class_id')
            ->push($this->homeroomClass?->id)
            ->filter()
            ->unique()
            ->values();
    }

    public function teachesClass(int $classId): bool
    {
        return $this->classIds()->contains($classId);
    }

    public function teachesSchedule(int $scheduleId): bool
    {
        return $this->schedules()->whereKey($scheduleId)->exists();
    }
}
