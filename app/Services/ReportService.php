<?php

namespace App\Services;

use App\Models\Academy;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Lesson;
use App\Models\Attendance;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Get usage report
     */
    public function getUsageReport(array $filters)
    {
        $query = Academy::query();
        
        if (isset($filters['academy_id'])) {
            $query->where('id', $filters['academy_id']);
        }
        
        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        
        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }
        
        $academies = $query->with(['students', 'teachers', 'lessons'])->get();
        
        return [
            'total_academies' => $academies->count(),
            'total_students' => $academies->sum(function ($academy) {
                return $academy->students->count();
            }),
            'total_teachers' => $academies->sum(function ($academy) {
                return $academy->teachers->count();
            }),
            'total_lessons' => $academies->sum(function ($academy) {
                return $academy->lessons->count();
            }),
            'academies' => $academies->map(function ($academy) {
                return [
                    'id' => $academy->id,
                    'name' => $academy->name,
                    'students_count' => $academy->students->count(),
                    'teachers_count' => $academy->teachers->count(),
                    'lessons_count' => $academy->lessons->count(),
                ];
            })
        ];
    }

    /**
     * Get billing report
     */
    public function getBillingReport(array $filters)
    {
        $query = Subscription::query();
        
        if (isset($filters['academy_id'])) {
            $query->where('academy_id', $filters['academy_id']);
        }
        
        if (isset($filters['start_date'])) {
            $query->where('starts_at', '>=', $filters['start_date']);
        }
        
        if (isset($filters['end_date'])) {
            $query->where('starts_at', '<=', $filters['end_date']);
        }
        
        $subscriptions = $query->with(['academy', 'subscriptionPlan'])->get();
        
        return [
            'total_subscriptions' => $subscriptions->count(),
            'total_revenue' => $subscriptions->sum(function ($subscription) {
                return $subscription->subscriptionPlan->price;
            }),
            'active_subscriptions' => $subscriptions->where('status', 'active')->count(),
            'subscriptions' => $subscriptions->map(function ($subscription) {
                return [
                    'id' => $subscription->id,
                    'academy_name' => $subscription->academy->name,
                    'plan_name' => $subscription->subscriptionPlan->name,
                    'price' => $subscription->subscriptionPlan->price,
                    'status' => $subscription->status,
                    'starts_at' => $subscription->starts_at,
                    'ends_at' => $subscription->ends_at,
                ];
            })
        ];
    }

    /**
     * Get attendance report
     */
    public function getAttendanceReport(array $filters)
    {
        $query = Attendance::query();
        
        if (isset($filters['academy_id'])) {
            $query->where('academy_id', $filters['academy_id']);
        }
        
        if (isset($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }
        
        if (isset($filters['teacher_id'])) {
            $query->where('teacher_id', $filters['teacher_id']);
        }
        
        if (isset($filters['start_date'])) {
            $query->where('date', '>=', $filters['start_date']);
        }
        
        if (isset($filters['end_date'])) {
            $query->where('date', '<=', $filters['end_date']);
        }
        
        $attendance = $query->with(['student.user', 'teacher.user', 'lesson'])->get();
        
        $statusCounts = $attendance->groupBy('status')->map->count();
        
        return [
            'total_records' => $attendance->count(),
            'present' => $statusCounts->get('present', 0),
            'absent' => $statusCounts->get('absent', 0),
            'late' => $statusCounts->get('late', 0),
            'excused' => $statusCounts->get('excused', 0),
            'attendance_rate' => $attendance->count() > 0 
                ? round(($statusCounts->get('present', 0) / $attendance->count()) * 100, 2)
                : 0,
            'records' => $attendance->map(function ($record) {
                return [
                    'id' => $record->id,
                    'student_name' => $record->student->user->name,
                    'teacher_name' => $record->teacher->user->name,
                    'lesson_title' => $record->lesson->title ?? 'N/A',
                    'date' => $record->date,
                    'status' => $record->status,
                    'check_in_time' => $record->check_in_time,
                    'check_out_time' => $record->check_out_time,
                ];
            })
        ];
    }

    /**
     * Get students report
     */
    public function getStudentsReport(array $filters)
    {
        $query = Student::query();
        
        if (isset($filters['academy_id'])) {
            $query->where('academy_id', $filters['academy_id']);
        }
        
        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        
        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }
        
        $students = $query->with(['user', 'academy', 'attendance'])->get();
        
        return [
            'total_students' => $students->count(),
            'active_students' => $students->where('is_active', true)->count(),
            'inactive_students' => $students->where('is_active', false)->count(),
            'students' => $students->map(function ($student) {
                $attendance = $student->attendance;
                $totalAttendance = $attendance->count();
                $presentCount = $attendance->where('status', 'present')->count();
                
                return [
                    'id' => $student->id,
                    'name' => $student->user->name,
                    'email' => $student->user->email,
                    'academy_name' => $student->academy->name,
                    'is_active' => $student->is_active,
                    'attendance_rate' => $totalAttendance > 0 
                        ? round(($presentCount / $totalAttendance) * 100, 2)
                        : 0,
                    'total_attendance' => $totalAttendance,
                    'present_count' => $presentCount,
                ];
            })
        ];
    }
}


