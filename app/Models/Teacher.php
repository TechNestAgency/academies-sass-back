<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Teacher extends Model
{
    protected $fillable = [
        'academy_id',
        'user_id',
        'teacher_id',
        'name',
        'email',
        'phone',
        'specialization',
        'bio',
        'qualifications',
        'subjects',
        'grade_levels',
        'teaching_levels',
        'hourly_rate',
        'currency',
        'availability',
        'working_hours',
        'total_lessons_taught',
        'average_rating',
        'total_rating_count',
        'certifications',
        'languages',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'qualifications' => 'array',
        'subjects' => 'array',
        'grade_levels' => 'array',
        'teaching_levels' => 'array',
        'availability' => 'array',
        'working_hours' => 'array',
        'certifications' => 'array',
        'languages' => 'array',
        'hourly_rate' => 'decimal:2',
        'average_rating' => 'decimal:2',
        'is_active' => 'boolean',
    ];


    /**
     * Get the user account for the teacher
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the academy that owns the teacher
     */
    public function academy(): BelongsTo
    {
        return $this->belongsTo(Academy::class);
    }

    /**
     * Get the lessons for the teacher
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * Get the timetables for the teacher
     */
    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class);
    }

    /**
     * Get the students assigned to the teacher
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'teacher_student')
            ->withPivot(['subject', 'notes', 'is_active', 'assigned_at', 'unassigned_at'])
            ->withTimestamps();
    }

    /**
     * Get the students assigned to the teacher through timetables (legacy)
     */
    public function timetableStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'timetables')
            ->withPivot(['day_of_week', 'start_time', 'end_time', 'subject', 'notes', 'is_recurring', 'start_date', 'end_date', 'is_active'])
            ->withTimestamps();
    }
}
