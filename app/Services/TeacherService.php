<?php

namespace App\Services;

use App\Models\Teacher;
use App\Models\Lesson;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TeacherService
{
    /**
     * Get all teachers with filters
     */
    public function getAll($filters = [])
    {
        $query = Teacher::with(['user', 'academy']);

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $search = $filters['search'];
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (isset($filters['status']) && $filters['status']) {
            $query->where('is_active', $filters['status'] === 'active');
        }

        if (isset($filters['salary_type']) && $filters['salary_type']) {
            $query->where('salary_type', $filters['salary_type']);
        }

        if (isset($filters['specialization']) && $filters['specialization']) {
            $query->where('specialization', 'like', "%{$filters['specialization']}%");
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
     * Get teacher by ID
     */
    public function getById($id)
    {
        return Teacher::with(['user', 'academy', 'students.user'])->find($id);
    }

    /**
     * Create new teacher
     */
    public function create(array $data)
    {
        $validator = Validator::make($data, [
            'academy_id' => 'required|exists:academies,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:teachers,email|unique:users,email',
            'password' => 'required|string|min:8|max:255',
            'phone' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'qualifications' => 'nullable|array',
            'subjects' => 'nullable|array',
            'grade_levels' => 'nullable|array',
            'teaching_levels' => 'nullable|array',
            'hourly_rate' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:3',
            'availability' => 'nullable|array',
            'working_hours' => 'nullable|array',
            'certifications' => 'nullable|array',
            'languages' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            // Generate teacher_id if not provided
            if (!isset($data['teacher_id'])) {
                $data['teacher_id'] = 'TCH' . str_pad(Teacher::count() + 1, 6, '0', STR_PAD_LEFT);
            }

            // Use the password provided by the admin
            $password = $data['password'];
            
            // Create user account for the teacher
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($password),
            ]);

            // Assign teacher role to the user
            $user->assignRole('teacher');

            // Add user_id to teacher data
            $data['user_id'] = $user->id;

            $teacher = Teacher::create($data);
            DB::commit();
            
            return [
                'teacher' => $teacher->load(['user', 'academy']),
                'login_credentials' => [
                    'email' => $data['email'],
                    'password' => $password,
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update teacher
     */
    public function update($id, array $data)
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return null;
        }

        $validator = Validator::make($data, [
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:8|max:255',
            'phone' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'qualifications' => 'nullable|array',
            'subjects' => 'nullable|array',
            'grade_levels' => 'nullable|array',
            'teaching_levels' => 'nullable|array',
            'hourly_rate' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:3',
            'availability' => 'nullable|array',
            'working_hours' => 'nullable|array',
            'certifications' => 'nullable|array',
            'languages' => 'nullable|array',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            // If password is provided, update the user's password
            if (isset($data['password']) && !empty($data['password'])) {
                $user = $teacher->user;
                if ($user) {
                    $user->update([
                        'password' => Hash::make($data['password'])
                    ]);
                }
                // Remove password from teacher data to avoid storing it in teacher table
                unset($data['password']);
            }

            $teacher->update($data);
            DB::commit();
            return $teacher->fresh()->load(['user', 'academy']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete teacher
     */
    public function delete($id)
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return false;
        }

        DB::beginTransaction();
        try {
            $teacher->delete();
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Bulk update teachers
     */
    public function bulkUpdate(array $data)
    {
        $validator = Validator::make($data, [
            'teacher_ids' => 'required|array',
            'teacher_ids.*' => 'exists:teachers,id',
            'is_active' => 'nullable|boolean',
            'salary_type' => 'nullable|in:fixed,per_hour,percentage',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            $updateData = array_filter($data, function ($key) {
                return !in_array($key, ['teacher_ids']);
            }, ARRAY_FILTER_USE_KEY);

            $updated = Teacher::whereIn('id', $data['teacher_ids'])->update($updateData);
            DB::commit();
            return $updated;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Bulk delete teachers
     */
    public function bulkDelete(array $data)
    {
        $validator = Validator::make($data, [
            'teacher_ids' => 'required|array',
            'teacher_ids.*' => 'exists:teachers,id',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        DB::beginTransaction();
        try {
            $deleted = Teacher::whereIn('id', $data['teacher_ids'])->delete();
            DB::commit();
            return $deleted;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get teacher statistics
     */
    public function getStatistics($academyId = null)
    {
        $query = Teacher::query();
        
        if ($academyId) {
            $query->where('academy_id', $academyId);
        }

        return [
            'total_teachers' => $query->count(),
            'active_teachers' => $query->where('is_active', true)->count(),
            'inactive_teachers' => $query->where('is_active', false)->count(),
            'fixed_salary_teachers' => $query->where('salary_type', 'fixed')->count(),
            'hourly_teachers' => $query->where('salary_type', 'per_hour')->count(),
            'percentage_teachers' => $query->where('salary_type', 'percentage')->count(),
            'substitute_available_teachers' => $query->where('is_available_for_substitute', true)->count(),
        ];
    }

    /**
     * Get teacher salary report
     */
    public function getSalaryReport($id, $month = null, $year = null)
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return null;
        }

        $targetMonth = $month ?: now()->month;
        $targetYear = $year ?: now()->year;

        $lessons = Lesson::where('teacher_id', $id)
            ->whereMonth('scheduled_at', $targetMonth)
            ->whereYear('scheduled_at', $targetYear)
            ->where('status', 'completed')
            ->get();

        $totalHours = $lessons->sum('duration_hours');
        $totalRevenue = $lessons->sum('total_amount');

        $salary = $this->calculateTeacherSalary($teacher, $targetMonth, $targetYear);

        return [
            'teacher' => $teacher->load(['user', 'academy']),
            'period' => [
                'month' => $targetMonth,
                'year' => $targetYear,
            ],
            'lessons' => [
                'total_lessons' => $lessons->count(),
                'total_hours' => $totalHours,
                'total_revenue' => $totalRevenue,
            ],
            'salary' => $salary,
        ];
    }

    /**
     * Get teacher schedule
     */
    public function getSchedule($id)
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return null;
        }

        $lessons = Lesson::where('teacher_id', $id)
            ->where('scheduled_at', '>=', now())
            ->with(['students.user', 'academy'])
            ->orderBy('scheduled_at')
            ->get();

        return [
            'teacher' => $teacher->load(['user', 'academy']),
            'upcoming_lessons' => $lessons,
            'availability' => $teacher->availability,
            'working_hours' => $teacher->working_hours,
        ];
    }

    /**
     * Get teacher performance report
     */
    public function getPerformanceReport($id)
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return null;
        }

        $lessons = Lesson::where('teacher_id', $id)
            ->where('status', 'completed')
            ->get();

        $attendance = Attendance::where('teacher_id', $id)->get();

        $totalLessons = $lessons->count();
        $totalStudents = $teacher->students()->count();
        $averageRating = $teacher->average_rating ?? 0;
        $attendanceRate = $this->calculateAttendanceRate($teacher);

        return [
            'teacher' => $teacher->load(['user', 'academy']),
            'performance' => [
                'total_lessons_taught' => $totalLessons,
                'total_students' => $totalStudents,
                'average_rating' => $averageRating,
                'attendance_rate' => $attendanceRate,
                'total_rating_count' => $teacher->total_rating_count ?? 0,
            ],
            'recent_lessons' => $lessons->take(10),
        ];
    }

    /**
     * Calculate teacher salary based on type
     */
    private function calculateTeacherSalary($teacher, $month, $year)
    {
        switch ($teacher->salary_type) {
            case 'fixed':
                return [
                    'type' => 'fixed',
                    'amount' => $teacher->fixed_salary ?? 0,
                    'description' => 'Fixed monthly salary'
                ];
            
            case 'per_hour':
                $hoursWorked = $this->getHoursWorked($teacher, $month, $year);
                $amount = $hoursWorked * ($teacher->hourly_rate ?? 0);
                return [
                    'type' => 'per_hour',
                    'amount' => $amount,
                    'hours_worked' => $hoursWorked,
                    'hourly_rate' => $teacher->hourly_rate ?? 0,
                    'description' => "Hourly rate: {$hoursWorked} hours × $" . ($teacher->hourly_rate ?? 0)
                ];
            
            case 'percentage':
                $revenue = $this->getTeacherRevenue($teacher, $month, $year);
                $amount = $revenue * (($teacher->percentage_rate ?? 0) / 100);
                return [
                    'type' => 'percentage',
                    'amount' => $amount,
                    'revenue' => $revenue,
                    'percentage_rate' => $teacher->percentage_rate ?? 0,
                    'description' => "Percentage: $" . $revenue . " × " . ($teacher->percentage_rate ?? 0) . "%"
                ];
            
            default:
                return [
                    'type' => 'unknown',
                    'amount' => 0,
                    'description' => 'Unknown salary type'
                ];
        }
    }

    /**
     * Get hours worked by teacher in a month
     */
    private function getHoursWorked($teacher, $month, $year)
    {
        return Lesson::where('teacher_id', $teacher->id)
            ->whereMonth('scheduled_at', $month)
            ->whereYear('scheduled_at', $year)
            ->where('status', 'completed')
            ->sum('duration_hours');
    }

    /**
     * Get teacher revenue in a month
     */
    private function getTeacherRevenue($teacher, $month, $year)
    {
        return Lesson::where('teacher_id', $teacher->id)
            ->whereMonth('scheduled_at', $month)
            ->whereYear('scheduled_at', $year)
            ->where('status', 'completed')
            ->sum('total_amount');
    }

    /**
     * Calculate teacher attendance rate
     */
    private function calculateAttendanceRate($teacher)
    {
        $totalLessons = Lesson::where('teacher_id', $teacher->id)->count();
        $attendedLessons = Lesson::where('teacher_id', $teacher->id)
            ->where('status', 'completed')
            ->count();

        return $totalLessons > 0 ? round(($attendedLessons / $totalLessons) * 100, 2) : 0;
    }

    /**
     * Get students assigned to a teacher
     */
    public function getStudents($teacherId)
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {
            return collect();
        }

        return $teacher->students()->with('user')->get();
    }

    /**
     * Get lessons for a teacher
     */
    public function getLessons($teacherId)
    {
        return Lesson::where('teacher_id', $teacherId)
            ->with(['students', 'academy'])
            ->orderBy('scheduled_at', 'desc')
            ->get();
    }

    /**
     * Create a new lesson
     */
    public function createLesson($teacherId, array $data)
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {
            return null;
        }

        $data['teacher_id'] = $teacherId;
        $data['academy_id'] = $teacher->academy_id;
        
        $lesson = Lesson::create($data);
        
        // Assign students to lesson if provided
        if (isset($data['student_ids'])) {
            $lesson->students()->attach($data['student_ids']);
        }
        
        return $lesson->load(['students', 'academy']);
    }

    /**
     * Update a lesson
     */
    public function updateLesson($teacherId, $lessonId, array $data)
    {
        $lesson = Lesson::where('teacher_id', $teacherId)
            ->where('id', $lessonId)
            ->first();
        
        if (!$lesson) {
            return null;
        }

        $lesson->update($data);
        
        return $lesson->fresh()->load(['students', 'academy']);
    }

    /**
     * Delete a lesson
     */
    public function deleteLesson($teacherId, $lessonId)
    {
        $lesson = Lesson::where('teacher_id', $teacherId)
            ->where('id', $lessonId)
            ->first();
        
        if (!$lesson) {
            return false;
        }

        return $lesson->delete();
    }

    /**
     * Mark attendance for students
     */
    public function markAttendance($teacherId, array $data)
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {
            return null;
        }

        $lesson = Lesson::find($data['lesson_id']);
        
        if (!$lesson || $lesson->teacher_id != $teacherId) {
            return null;
        }

        $attendanceRecords = [];
        
        foreach ($data['attendance'] as $attendanceData) {
            $attendanceRecords[] = Attendance::create([
                'academy_id' => $teacher->academy_id,
                'student_id' => $attendanceData['student_id'],
                'lesson_id' => $lesson->id,
                'teacher_id' => $teacherId,
                'date' => $lesson->scheduled_at->toDateString(),
                'check_in_time' => $attendanceData['check_in_time'] ?? null,
                'check_out_time' => $attendanceData['check_out_time'] ?? null,
                'status' => $attendanceData['status'],
                'notes' => $attendanceData['notes'] ?? null,
            ]);
        }
        
        return $attendanceRecords;
    }
}