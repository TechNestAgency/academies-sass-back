<?php

namespace App\Services;

use App\Models\Timetable;
use App\Models\Lesson;
use App\Models\TeacherAvailability;
use App\Models\AcademicCalendar;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class TimetableService
{
    /**
     * Create a timetable entry with conflict detection
     */
    public function createTimetable(array $data): Timetable
    {
        // Check for conflicts
        $conflicts = $this->detectConflicts($data);
        
        if (!empty($conflicts)) {
            throw new \Exception('Scheduling conflicts detected: ' . json_encode($conflicts));
        }

        DB::beginTransaction();
        try {
            $timetable = Timetable::create($data);

            // Auto-generate lessons if enabled
            if ($data['auto_generate_lessons'] ?? false) {
                $this->generateLessonsFromTimetable($timetable);
            }

            DB::commit();
            return $timetable->load(['teacher', 'student', 'room']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update timetable with conflict detection
     */
    public function updateTimetable(Timetable $timetable, array $data): Timetable
    {
        // Check for conflicts, excluding the current timetable
        $data['exclude_timetable_id'] = $timetable->id;
        $conflicts = $this->detectConflicts($data);
        
        if (!empty($conflicts)) {
            throw new \Exception('Scheduling conflicts detected: ' . json_encode($conflicts));
        }

        DB::beginTransaction();
        try {
            $timetable->update($data);

            // Regenerate lessons if auto-generate is enabled
            if ($timetable->auto_generate_lessons) {
                $this->regenerateLessonsFromTimetable($timetable);
            }

            DB::commit();
            return $timetable->load(['teacher', 'student', 'room']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Detect scheduling conflicts
     */
    public function detectConflicts(array $data): array
    {
        $conflicts = [];
        $academyId = $data['academy_id'];
        $dayOfWeek = $data['day_of_week'];
        $startTime = Carbon::parse($data['start_time'])->format('H:i:s');
        $endTime = Carbon::parse($data['end_time'])->format('H:i:s');
        $excludeId = $data['exclude_timetable_id'] ?? null;

        // Check teacher conflicts
        if (isset($data['teacher_id'])) {
            $teacherConflicts = Timetable::where('academy_id', $academyId)
                ->where('teacher_id', $data['teacher_id'])
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->whereBetween('start_time', [$startTime, $endTime])
                        ->orWhereBetween('end_time', [$startTime, $endTime])
                        ->orWhere(function ($q) use ($startTime, $endTime) {
                            $q->where('start_time', '<=', $startTime)
                              ->where('end_time', '>=', $endTime);
                        });
                })
                ->get();

            if ($teacherConflicts->isNotEmpty()) {
                $conflicts['teacher'] = $teacherConflicts->map(fn($t) => [
                    'id' => $t->id,
                    'subject' => $t->subject,
                    'time' => $t->start_time . ' - ' . $t->end_time,
                ]);
            }
        }

        // Check student conflicts (if individual lesson)
        if (isset($data['student_id']) && ($data['lesson_type'] ?? 'individual') === 'individual') {
            $studentConflicts = Timetable::where('academy_id', $academyId)
                ->where('student_id', $data['student_id'])
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->whereBetween('start_time', [$startTime, $endTime])
                        ->orWhereBetween('end_time', [$startTime, $endTime])
                        ->orWhere(function ($q) use ($startTime, $endTime) {
                            $q->where('start_time', '<=', $startTime)
                              ->where('end_time', '>=', $endTime);
                        });
                })
                ->get();

            if ($studentConflicts->isNotEmpty()) {
                $conflicts['student'] = $studentConflicts->map(fn($t) => [
                    'id' => $t->id,
                    'subject' => $t->subject,
                    'time' => $t->start_time . ' - ' . $t->end_time,
                ]);
            }
        }

        // Check room conflicts
        if (isset($data['room_id'])) {
            $roomConflicts = Timetable::where('academy_id', $academyId)
                ->where('room_id', $data['room_id'])
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->whereBetween('start_time', [$startTime, $endTime])
                        ->orWhereBetween('end_time', [$startTime, $endTime])
                        ->orWhere(function ($q) use ($startTime, $endTime) {
                            $q->where('start_time', '<=', $startTime)
                              ->where('end_time', '>=', $endTime);
                        });
                })
                ->get();

            if ($roomConflicts->isNotEmpty()) {
                $conflicts['room'] = $roomConflicts->map(fn($t) => [
                    'id' => $t->id,
                    'subject' => $t->subject,
                    'time' => $t->start_time . ' - ' . $t->end_time,
                ]);
            }
        }

        // Check teacher availability
        if (isset($data['teacher_id'])) {
            $availabilityCheck = $this->checkTeacherAvailabilityWithFallback(
                $data['teacher_id'],
                $dayOfWeek,
                $startTime,
                $endTime
            );

            if ($availabilityCheck['has_conflict']) {
                $conflicts['teacher_availability'] = $availabilityCheck['message'];
            }
        }

        return $conflicts;
    }

    /**
     * Check if teacher is available at given time with fallback logic
     */
    public function checkTeacherAvailabilityWithFallback(int $teacherId, string $dayOfWeek, string $startTime, string $endTime): array
    {
        // First, check if teacher has any availability records at all
        $hasAnyAvailability = TeacherAvailability::where('teacher_id', $teacherId)->exists();
        
        // If teacher has no availability records, allow the event (they can set availability later)
        if (!$hasAnyAvailability) {
            return [
                'has_conflict' => false,
                'message' => null
            ];
        }
        
        // If teacher has availability records, check if they're available at this time
        $isAvailable = $this->checkTeacherAvailability($teacherId, $dayOfWeek, $startTime, $endTime);
        
        if (!$isAvailable) {
            return [
                'has_conflict' => true,
                'message' => 'Teacher is not available at this time'
            ];
        }
        
        return [
            'has_conflict' => false,
            'message' => null
        ];
    }

    /**
     * Check if teacher is available at given time
     */
    public function checkTeacherAvailability(int $teacherId, string $dayOfWeek, string $startTime, string $endTime): bool
    {
        $availability = TeacherAvailability::where('teacher_id', $teacherId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_available', true)
            ->where('status', 'available')
            ->where('is_recurring', true)
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where('start_time', '<=', $startTime)
                      ->where('end_time', '>=', $endTime);
            })
            ->exists();

        return $availability;
    }

    /**
     * Generate lesson instances from timetable entry
     */
    public function generateLessonsFromTimetable(Timetable $timetable, ?Carbon $untilDate = null): Collection
    {
        $lessons = collect();
        $startDate = Carbon::parse($timetable->start_date);
        $endDate = $untilDate ?? ($timetable->end_date ? Carbon::parse($timetable->end_date) : $startDate->copy()->addMonths(3));
        
        $current = $startDate->copy();
        $dayOfWeek = $timetable->day_of_week;

        // Move to the first occurrence of the day_of_week
        while (strtolower($current->englishDayOfWeek) !== strtolower($dayOfWeek)) {
            $current->addDay();
        }

        while ($current->lte($endDate)) {
            // Check if this date is blocked by academic calendar
            if (!$this->isDateBlocked($timetable->academy_id, $current)) {
                // Check if lesson already exists
                $existingLesson = Lesson::where('timetable_id', $timetable->id)
                    ->whereDate('scheduled_at', $current->toDateString())
                    ->first();

                if (!$existingLesson) {
                    $scheduledAt = $current->copy()
                        ->setTimeFromTimeString($timetable->start_time);

                    $durationMinutes = Carbon::parse($timetable->start_time)
                        ->diffInMinutes(Carbon::parse($timetable->end_time));

                    $lesson = Lesson::create([
                        'academy_id' => $timetable->academy_id,
                        'teacher_id' => $timetable->teacher_id,
                        'room_id' => $timetable->room_id,
                        'timetable_id' => $timetable->id,
                        'title' => $timetable->subject,
                        'subject' => $timetable->subject,
                        'lesson_type' => $timetable->lesson_type,
                        'duration_minutes' => $durationMinutes,
                        'status' => 'scheduled',
                        'scheduled_at' => $scheduledAt,
                        'notes' => $timetable->notes,
                    ]);

                    // Attach student(s) to the lesson
                    if ($timetable->student_id) {
                        $lesson->students()->attach($timetable->student_id);
                    }

                    $lessons->push($lesson);
                }
            }

            // Move to next week
            $current->addWeek();
        }

        return $lessons;
    }

    /**
     * Regenerate lessons from timetable (delete old, create new)
     */
    public function regenerateLessonsFromTimetable(Timetable $timetable): Collection
    {
        // Delete future lessons associated with this timetable
        Lesson::where('timetable_id', $timetable->id)
            ->where('scheduled_at', '>=', now())
            ->where('status', 'scheduled')
            ->delete();

        // Generate new lessons
        return $this->generateLessonsFromTimetable($timetable);
    }

    /**
     * Check if a date is blocked by academic calendar
     */
    protected function isDateBlocked(int $academyId, Carbon $date): bool
    {
        return AcademicCalendar::where('academy_id', $academyId)
            ->where('affects_scheduling', true)
            ->where('start_date', '<=', $date->toDateString())
            ->where(function ($query) use ($date) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $date->toDateString());
            })
            ->exists();
    }

    /**
     * Get timetable for a specific teacher
     */
    public function getTeacherTimetable(int $teacherId, int $academyId): Collection
    {
        return Timetable::where('teacher_id', $teacherId)
            ->where('academy_id', $academyId)
            ->where('is_active', true)
            ->with(['student', 'room', 'academy'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get timetable for a specific student
     */
    public function getStudentTimetable(int $studentId, int $academyId): Collection
    {
        return Timetable::where('student_id', $studentId)
            ->where('academy_id', $academyId)
            ->where('is_active', true)
            ->with(['teacher', 'room', 'academy'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get master timetable for academy
     */
    public function getAcademyTimetable(int $academyId, ?array $filters = []): Collection
    {
        $query = Timetable::where('academy_id', $academyId)
            ->where('is_active', true);

        if (!empty($filters['teacher_id'])) {
            $query->where('teacher_id', $filters['teacher_id']);
        }

        if (!empty($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }

        if (!empty($filters['room_id'])) {
            $query->where('room_id', $filters['room_id']);
        }

        if (!empty($filters['day_of_week'])) {
            $query->where('day_of_week', $filters['day_of_week']);
        }

        return $query->with(['teacher', 'student', 'room'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Bulk create timetable entries
     */
    public function bulkCreateTimetables(array $timetables): Collection
    {
        $created = collect();
        $errors = collect();

        DB::beginTransaction();
        try {
            foreach ($timetables as $data) {
                try {
                    $created->push($this->createTimetable($data));
                } catch (\Exception $e) {
                    $errors->push([
                        'data' => $data,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if ($errors->isNotEmpty()) {
                DB::rollBack();
                throw new \Exception('Bulk creation failed with errors: ' . json_encode($errors));
            }

            DB::commit();
            return $created;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete timetable and optionally associated future lessons
     */
    public function deleteTimetable(Timetable $timetable, bool $deleteFutureLessons = true): bool
    {
        DB::beginTransaction();
        try {
            if ($deleteFutureLessons) {
                Lesson::where('timetable_id', $timetable->id)
                    ->where('scheduled_at', '>=', now())
                    ->where('status', 'scheduled')
                    ->delete();
            }

            $timetable->delete();
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Clone timetable to another time slot
     */
    public function cloneTimetable(Timetable $timetable, array $newData): Timetable
    {
        $data = array_merge($timetable->toArray(), $newData);
        unset($data['id'], $data['created_at'], $data['updated_at']);

        return $this->createTimetable($data);
    }
}



