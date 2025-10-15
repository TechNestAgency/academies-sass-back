<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\Academy;
use App\Models\Teacher;

class LessonService
{
    /**
     * Get all lessons for a user
     */
    public function getAll($user)
    {
        if ($user->hasRole('super_admin')) {
            return Lesson::with(['academy', 'teacher.user', 'students.user'])->get();
        }

        // For academy admins, get lessons for their academies
        $academyIds = Academy::where('owner_id', $user->id)->pluck('id');
        
        return Lesson::whereIn('academy_id', $academyIds)
            ->with(['academy', 'teacher.user', 'students.user'])
            ->get();
    }

    /**
     * Find lesson by ID
     */
    public function findById($id)
    {
        return Lesson::with(['academy', 'teacher.user', 'students.user'])->find($id);
    }

    /**
     * Create a new lesson
     */
    public function create(array $data)
    {
        return Lesson::create($data);
    }

    /**
     * Update lesson
     */
    public function update($id, array $data)
    {
        $lesson = Lesson::find($id);
        
        if (!$lesson) {
            return null;
        }

        $lesson->update($data);
        
        return $lesson->fresh();
    }

    /**
     * Delete lesson
     */
    public function delete($id)
    {
        $lesson = Lesson::find($id);
        
        if (!$lesson) {
            return false;
        }

        return $lesson->delete();
    }

    /**
     * Add student to lesson
     */
    public function addStudent($lessonId, $studentId)
    {
        $lesson = Lesson::find($lessonId);
        
        if (!$lesson) {
            return false;
        }

        // Check if student is already assigned
        if ($lesson->students()->where('student_id', $studentId)->exists()) {
            return false;
        }

        $lesson->students()->attach($studentId);
        
        return true;
    }

    /**
     * Remove student from lesson
     */
    public function removeStudent($lessonId, $studentId)
    {
        $lesson = Lesson::find($lessonId);
        
        if (!$lesson) {
            return false;
        }

        $lesson->students()->detach($studentId);
        
        return true;
    }
}


