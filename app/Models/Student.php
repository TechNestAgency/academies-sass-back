<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Student extends Model
{
    protected $fillable = [
        'academy_id',
        'name',
        'email',
        'phone',
        'country',
        'currency',
        'date_birth',
        'level',
        'package_number',
        'hour_rate',
        'status',
        'subscription_type',
    ];

    protected $casts = [
        'date_birth' => 'date',
        'hour_rate' => 'decimal:2',
    ];


    /**
     * Get the academy that owns the student
     */
    public function academy(): BelongsTo
    {
        return $this->belongsTo(Academy::class);
    }

    /**
     * Get the timetables for the student
     */
    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class);
    }

    /**
     * Get the attendance records for the student
     */
    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get the lessons for the student
     */
    public function lessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_student');
    }

    /**
     * Get the teachers assigned to the student
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'teacher_student')
            ->withPivot(['subject', 'notes', 'is_active', 'assigned_at', 'unassigned_at'])
            ->withTimestamps();
    }

    /**
     * Get the teachers assigned to the student through timetables (legacy)
     */
    public function timetableTeachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'timetables')
            ->withPivot(['day_of_week', 'start_time', 'end_time', 'subject', 'notes', 'is_recurring', 'start_date', 'end_date', 'is_active'])
            ->withTimestamps();
    }
}
