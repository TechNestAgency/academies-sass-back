<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{
    protected $fillable = [
        'academy_id',
        'teacher_id',
        'student_id',
        'lesson_id',
        'room_id',
        'day_of_week',
        'start_time',
        'end_time',
        'subject',
        'lesson_type',
        'event_type',
        'max_students',
        'notes',
        'color',
        'is_recurring',
        'auto_generate_lessons',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_recurring' => 'boolean',
        'auto_generate_lessons' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the academy that owns the timetable
     */
    public function academy(): BelongsTo
    {
        return $this->belongsTo(Academy::class);
    }

    /**
     * Get the teacher for the timetable
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Get the student for the timetable
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Get the lesson for the timetable
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * Get the room for the timetable
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
