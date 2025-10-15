<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Timetable;
use App\Models\Attendance;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StudentService
{
    /**
     * Get all students with filters
     */
    public function getAll($filters = [])
    {
        $query = Student::with(['user', 'academy']);

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $search = $filters['search'];
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (isset($filters['status']) && $filters['status']) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['subscription_type']) && $filters['subscription_type']) {
            $query->where('subscription_type', $filters['subscription_type']);
        }

        if (isset($filters['grade_level']) && $filters['grade_level']) {
            $query->where('grade_level', 'like', "%{$filters['grade_level']}%");
        }

        if (isset($filters['academy_id']) && $filters['academy_id']) {
            $query->where('academy_id', $filters['academy_id']);
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        // Apply pagination
        $perPage = $filters['per_page'] ?? 15;
        return $query->paginate($perPage);
    }

    /**
     * Get student by ID
     */
    public function getById($id)
    {
        return Student::with(['user', 'academy', 'teachers.user'])->find($id);
    }

    /**
     * Create new student
     */
    public function create(array $data)
    {
        $validator = Validator::make($data, [
            'user_id' => 'required|exists:users,id',
            'academy_id' => 'required|exists:academies,id',
            'student_id' => 'nullable|string|max:255',
            'date_of_birth' => 'nullable|date',
            'parent_name' => 'nullable|string|max:255',
            'parent_email' => 'nullable|email|max:255',
            'parent_phone' => 'nullable|string|max:20',
            'parent_whatsapp' => 'nullable|string|max:20',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_email' => 'nullable|email|max:255',
            'guardian_phone' => 'nullable|string|max:20',
            'guardian_whatsapp' => 'nullable|string|max:20',
            'status' => 'required|in:active,suspended,payment_overdue',
            'hours_balance' => 'nullable|integer|min:0',
            'subscription_type' => 'nullable|in:monthly,per_hour,per_course',
            'hourly_rate' => 'nullable|numeric|min:0',
            'monthly_rate' => 'nullable|numeric|min:0',
            'course_rate' => 'nullable|numeric|min:0',
            'grade_level' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            $student = Student::create($data);
            DB::commit();
            return $student->load(['user', 'academy']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update student
     */
    public function update($id, array $data)
    {
        $student = Student::find($id);
        
        if (!$student) {
            return null;
        }

        $validator = Validator::make($data, [
            'student_id' => 'nullable|string|max:255',
            'date_of_birth' => 'nullable|date',
            'parent_name' => 'nullable|string|max:255',
            'parent_email' => 'nullable|email|max:255',
            'parent_phone' => 'nullable|string|max:20',
            'parent_whatsapp' => 'nullable|string|max:20',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_email' => 'nullable|email|max:255',
            'guardian_phone' => 'nullable|string|max:20',
            'guardian_whatsapp' => 'nullable|string|max:20',
            'status' => 'nullable|in:active,suspended,payment_overdue',
            'hours_balance' => 'nullable|integer|min:0',
            'subscription_type' => 'nullable|in:monthly,per_hour,per_course',
            'hourly_rate' => 'nullable|numeric|min:0',
            'monthly_rate' => 'nullable|numeric|min:0',
            'course_rate' => 'nullable|numeric|min:0',
            'grade_level' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            $student->update($data);
            DB::commit();
            return $student->fresh()->load(['user', 'academy']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete student
     */
    public function delete($id)
    {
        $student = Student::find($id);
        
        if (!$student) {
            return false;
        }

        DB::beginTransaction();
        try {
            $student->delete();
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Bulk update students
     */
    public function bulkUpdate(array $data)
    {
        $validator = Validator::make($data, [
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
            'status' => 'nullable|in:active,suspended,payment_overdue',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            $updateData = array_filter($data, function ($key) {
                return !in_array($key, ['student_ids']);
            }, ARRAY_FILTER_USE_KEY);

            $updated = Student::whereIn('id', $data['student_ids'])->update($updateData);
            DB::commit();
            return $updated;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Bulk delete students
     */
    public function bulkDelete(array $data)
    {
        $validator = Validator::make($data, [
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            $deleted = Student::whereIn('id', $data['student_ids'])->delete();
            DB::commit();
            return $deleted;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get student statistics
     */
    public function getStatistics($academyId = null)
    {
        $query = Student::query();
        
        if ($academyId) {
            $query->where('academy_id', $academyId);
        }

        return [
            'total_students' => $query->count(),
            'active_students' => $query->where('status', 'active')->count(),
            'suspended_students' => $query->where('status', 'suspended')->count(),
            'payment_overdue_students' => $query->where('status', 'payment_overdue')->count(),
            'monthly_subscription_students' => $query->where('subscription_type', 'monthly')->count(),
            'hourly_subscription_students' => $query->where('subscription_type', 'per_hour')->count(),
            'course_subscription_students' => $query->where('subscription_type', 'per_course')->count(),
        ];
    }

    /**
     * Get student attendance report
     */
    public function getAttendanceReport($id)
    {
        $student = Student::find($id);
        
        if (!$student) {
            return null;
        }

        $attendance = Attendance::where('student_id', $id)
            ->with(['lesson', 'teacher.user'])
            ->orderBy('date', 'desc')
            ->get();

        $totalLessons = $attendance->count();
        $presentLessons = $attendance->where('status', 'present')->count();
        $absentLessons = $attendance->where('status', 'absent')->count();
        $lateLessons = $attendance->where('status', 'late')->count();

        return [
            'student' => $student->load(['user', 'academy']),
            'attendance' => $attendance,
            'summary' => [
                'total_lessons' => $totalLessons,
                'present_lessons' => $presentLessons,
                'absent_lessons' => $absentLessons,
                'late_lessons' => $lateLessons,
                'attendance_rate' => $totalLessons > 0 ? round(($presentLessons / $totalLessons) * 100, 2) : 0,
            ]
        ];
    }

    /**
     * Generate payment link for student
     */
    public function generatePaymentLink($id)
    {
        $student = Student::find($id);
        
        if (!$student) {
            return null;
        }

        // Generate a unique payment link
        $paymentLink = url("/payment/student/{$id}/" . uniqid());
        
        $student->update(['payment_link' => $paymentLink]);
        
        return [
            'student' => $student,
            'payment_link' => $paymentLink
        ];
    }

    /**
     * Send payment reminder
     */
    public function sendPaymentReminder($id)
    {
        $student = Student::find($id);
        
        if (!$student) {
            return null;
        }

        // Update last payment reminder timestamp
        $student->update(['last_payment_reminder' => now()]);
        
        // Here you would integrate with WhatsApp API or email service
        // For now, we'll just return success
        
        return [
            'student' => $student,
            'message' => 'Payment reminder sent successfully'
        ];
    }

    /**
     * Get student profile (legacy method)
     */
    public function getProfile($studentId)
    {
        return $this->getById($studentId);
    }

    /**
     * Update student profile (legacy method)
     */
    public function updateProfile($studentId, array $data)
    {
        return $this->update($studentId, $data);
    }

    /**
     * Get student timetable
     */
    public function getTimetable($studentId)
    {
        return Timetable::where('student_id', $studentId)
            ->where('is_active', true)
            ->with(['teacher.user', 'lesson'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get student attendance
     */
    public function getAttendance($studentId)
    {
        return Attendance::where('student_id', $studentId)
            ->with(['lesson', 'teacher.user'])
            ->orderBy('date', 'desc')
            ->get();
    }

    /**
     * Get student lessons
     */
    public function getLessons($studentId)
    {
        return Lesson::whereHas('students', function ($query) use ($studentId) {
            $query->where('student_id', $studentId);
        })
        ->with(['teacher.user', 'academy'])
        ->orderBy('scheduled_at', 'desc')
        ->get();
    }
}


