<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lesson extends Model
{
    protected $fillable = [
        'academy_id',
        'teacher_id',
        'room_id',
        'timetable_id',
        'title',
        'description',
        'subject',
        'lesson_type',
        'duration_minutes',
        'price',
        'status',
        'scheduled_at',
        'completed_at',
        'notes',
        'materials',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'price' => 'decimal:2',
        'materials' => 'array',
    ];

    /**
     * Get the academy that owns the lesson
     */
    public function academy(): BelongsTo
    {
        return $this->belongsTo(Academy::class);
    }

    /**
     * Get the teacher that owns the lesson
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Get the students for the lesson
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'lesson_student');
    }

    /**
     * Get the attendance records for the lesson
     */
    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get the room for the lesson
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get the timetable entry for the lesson
     */
    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class);
    }
}
