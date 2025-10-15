<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TeacherResource;
use App\Http\Resources\Api\V1\StudentResource;
use App\Http\Resources\Api\V1\LessonResource;
use App\Services\TeacherService;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TeacherController extends Controller
{
    public function __construct(
        private TeacherService $teacherService
    ) {}

    /**
     * Get all teachers with filters
     */
    public function index(Request $request): JsonResponse
    {
        // Filter by academy_id from authenticated user's owned academy
        $academy = $request->user()->academies()->first();
        if (!$academy) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 15,
                    'total' => 0,
                    'from' => null,
                    'to' => null,
                ]
            ]);
        }
        $query = Teacher::with(['academy'])->where('academy_id', $academy->id);

        // Apply filters
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('teacher_id', 'like', "%{$search}%")
                  ->orWhere('specialization', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status) {
            $query->where('is_active', $request->status === 'active');
        }


        if ($request->has('specialization') && $request->specialization) {
            $query->where('specialization', 'like', "%{$request->specialization}%");
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $teachers = $query->paginate($perPage);

        return response()->json([
            'data' => TeacherResource::collection($teachers->items()),
            'meta' => [
                'current_page' => $teachers->currentPage(),
                'last_page' => $teachers->lastPage(),
                'per_page' => $teachers->perPage(),
                'total' => $teachers->total(),
                'from' => $teachers->firstItem(),
                'to' => $teachers->lastItem(),
            ]
        ]);
    }

    /**
     * Get teacher by ID
     */
    public function show($id): JsonResponse
    {
        $teacher = Teacher::with(['academy', 'lessons', 'students'])->find($id);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        return response()->json([
            'data' => new TeacherResource($teacher)
        ]);
    }

    /**
     * Create new teacher
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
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
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $data = $validator->validated();
            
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

            return response()->json([
                'message' => 'Teacher created successfully',
                'data' => new TeacherResource($teacher->load(['academy', 'user'])),
                'login_credentials' => [
                    'email' => $data['email'],
                    'password' => $password,
                    'message' => 'Please save these credentials securely. The teacher can use them to login to their account.'
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create teacher',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update teacher
     */
    public function update(Request $request, $id): JsonResponse
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255|unique:teachers,email,' . $id,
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
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $data = $validator->validated();
            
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

            return response()->json([
                'message' => 'Teacher updated successfully',
                'data' => new TeacherResource($teacher->load(['academy', 'user']))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update teacher',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete teacher
     */
    public function destroy($id): JsonResponse
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $teacher->delete();

            DB::commit();

            return response()->json([
                'message' => 'Teacher deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete teacher',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk update teachers
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'teacher_ids' => 'required|array|min:1',
            'teacher_ids.*' => 'exists:teachers,id',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $updateData = $request->only(['is_active']);
            $updateData = array_filter($updateData, function($value) {
                return $value !== null;
            });

            $updatedCount = Teacher::whereIn('id', $request->teacher_ids)
                ->update($updateData);

            DB::commit();

            return response()->json([
                'message' => "Successfully updated {$updatedCount} teachers",
                'updated_count' => $updatedCount
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update teachers',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk delete teachers
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'teacher_ids' => 'required|array|min:1',
            'teacher_ids.*' => 'exists:teachers,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $deletedCount = Teacher::whereIn('id', $request->teacher_ids)->delete();

            DB::commit();

            return response()->json([
                'message' => "Successfully deleted {$deletedCount} teachers",
                'deleted_count' => $deletedCount
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete teachers',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get teacher statistics
     */
    public function statistics(): JsonResponse
    {
        $stats = [
            'total_teachers' => Teacher::count(),
            'active_teachers' => Teacher::where('is_active', true)->count(),
            'inactive_teachers' => Teacher::where('is_active', false)->count(),
        ];

        return response()->json([
            'data' => $stats
        ]);
    }

    /**
     * Get teacher salary report
     */
    public function salaryReport(Request $request, $id): JsonResponse
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        $month = $request->get('month', now()->format('Y-m'));
        $year = $request->get('year', now()->year);

        // Calculate salary based on type
        $salaryData = $this->calculateTeacherSalary($teacher, $month, $year);

        return response()->json([
            'data' => [
                'teacher' => new TeacherResource($teacher),
                'salary_data' => $salaryData,
                'period' => [
                    'month' => $month,
                    'year' => $year
                ]
            ]
        ]);
    }

    /**
     * Get teacher schedule
     */
    public function schedule($id): JsonResponse
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        $schedule = $this->teacherService->getSchedule($id);
        
        return response()->json([
            'data' => $schedule
        ]);
    }

    /**
     * Get teacher performance report
     */
    public function performanceReport($id): JsonResponse
    {
        $teacher = Teacher::find($id);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        $performance = [
            'total_lessons_taught' => $teacher->total_lessons_taught,
            'average_rating' => $teacher->average_rating,
            'total_rating_count' => $teacher->total_rating_count,
            'recent_lessons' => $teacher->lessons()->latest()->limit(10)->get(),
            'attendance_rate' => $this->calculateAttendanceRate($teacher),
        ];

        return response()->json([
            'data' => $performance
        ]);
    }

    /**
     * Calculate teacher salary
     */
    private function calculateTeacherSalary($teacher, $month, $year)
    {
        $hoursWorked = $this->getHoursWorked($teacher, $month, $year);
        $hourlyRate = $teacher->hourly_rate ?? 0;
        $totalSalary = $hoursWorked * $hourlyRate;

        return [
            'hourly_rate' => $hourlyRate,
            'total_hours' => $hoursWorked,
            'total_salary' => $totalSalary,
            'currency' => $teacher->currency ?? 'USD',
        ];
    }

    /**
     * Get hours worked by teacher
     */
    private function getHoursWorked($teacher, $month, $year)
    {
        // Implement logic to calculate hours worked
        return $teacher->lessons()
            ->whereYear('scheduled_at', $year)
            ->whereMonth('scheduled_at', $month)
            ->sum('duration_minutes') / 60;
    }

    /**
     * Get teacher revenue
     */
    private function getTeacherRevenue($teacher, $month, $year)
    {
        // Implement logic to calculate teacher revenue
        return $teacher->lessons()
            ->whereYear('scheduled_at', $year)
            ->whereMonth('scheduled_at', $month)
            ->sum('price');
    }

    /**
     * Calculate attendance rate
     */
    private function calculateAttendanceRate($teacher)
    {
        // Implement logic to calculate attendance rate
        return 95.5; // Placeholder
    }

    /**
     * Get students assigned to a teacher
     */
    public function students($teacherId): JsonResponse
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        $students = $teacher->students()->with('academy')->get();
        
        return response()->json([
            'data' => StudentResource::collection($students)
        ]);
    }

    /**
     * Assign students to a teacher
     */
    public function assignStudents(Request $request, $teacherId): JsonResponse
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'subject' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $assignedCount = 0;
            $alreadyAssigned = 0;

            foreach ($request->student_ids as $studentId) {
                // Check if already assigned
                $existing = DB::table('teacher_student')
                    ->where('teacher_id', $teacherId)
                    ->where('student_id', $studentId)
                    ->where('academy_id', $teacher->academy_id)
                    ->first();

                if ($existing) {
                    if (!$existing->is_active) {
                        // Reactivate the assignment
                        DB::table('teacher_student')
                            ->where('id', $existing->id)
                            ->update([
                                'is_active' => true,
                                'unassigned_at' => null,
                                'updated_at' => now()
                            ]);
                        $assignedCount++;
                    } else {
                        $alreadyAssigned++;
                    }
                } else {
                    // Create new assignment
                    DB::table('teacher_student')->insert([
                        'teacher_id' => $teacherId,
                        'student_id' => $studentId,
                        'academy_id' => $teacher->academy_id,
                        'subject' => $request->subject,
                        'notes' => $request->notes,
                        'is_active' => true,
                        'assigned_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $assignedCount++;
                }
            }

            DB::commit();

            return response()->json([
                'message' => "Successfully assigned {$assignedCount} students to teacher",
                'assigned_count' => $assignedCount,
                'already_assigned' => $alreadyAssigned
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to assign students',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unassign students from a teacher
     */
    public function unassignStudents(Request $request, $teacherId): JsonResponse
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $unassignedCount = DB::table('teacher_student')
                ->where('teacher_id', $teacherId)
                ->whereIn('student_id', $request->student_ids)
                ->where('academy_id', $teacher->academy_id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'unassigned_at' => now(),
                    'updated_at' => now()
                ]);

            DB::commit();

            return response()->json([
                'message' => "Successfully unassigned {$unassignedCount} students from teacher",
                'unassigned_count' => $unassignedCount
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to unassign students',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available students for assignment (not already assigned to this teacher)
     */
    public function availableStudents($teacherId): JsonResponse
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {
            return response()->json([
                'message' => 'Teacher not found'
            ], 404);
        }

        // Get students from the same academy who are not assigned to this teacher
        $assignedStudentIds = DB::table('teacher_student')
            ->where('teacher_id', $teacherId)
            ->where('academy_id', $teacher->academy_id)
            ->where('is_active', true)
            ->pluck('student_id');

        $availableStudents = Student::where('academy_id', $teacher->academy_id)
            ->whereNotIn('id', $assignedStudentIds)
            ->get();

        return response()->json([
            'data' => StudentResource::collection($availableStudents)
        ]);
    }

    /**
     * Get lessons for a teacher
     */
    public function lessons($teacherId): JsonResponse
    {
        $lessons = $this->teacherService->getLessons($teacherId);
        
        return response()->json([
            'data' => LessonResource::collection($lessons)
        ]);
    }

    /**
     * Create a new lesson
     */
    public function createLesson(Request $request, $teacherId): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'subject' => 'required|string|max:255',
            'duration_minutes' => 'required|integer|min:1',
            'price' => 'nullable|numeric|min:0',
            'scheduled_at' => 'required|date',
            'notes' => 'nullable|string',
            'materials' => 'nullable|array',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        $lesson = $this->teacherService->createLesson($teacherId, $request->all());
        
        return response()->json([
            'message' => 'Lesson created successfully',
            'data' => new LessonResource($lesson)
        ], 201);
    }

    /**
     * Update a lesson
     */
    public function updateLesson(Request $request, $teacherId, $lessonId): JsonResponse
    {
        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'subject' => 'sometimes|string|max:255',
            'duration_minutes' => 'sometimes|integer|min:1',
            'price' => 'nullable|numeric|min:0',
            'scheduled_at' => 'sometimes|date',
            'status' => 'sometimes|string|in:scheduled,completed,cancelled',
            'notes' => 'nullable|string',
            'materials' => 'nullable|array',
        ]);

        $lesson = $this->teacherService->updateLesson($teacherId, $lessonId, $request->all());
        
        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found or not assigned to this teacher'
            ], 404);
        }

        return response()->json([
            'message' => 'Lesson updated successfully',
            'data' => new LessonResource($lesson)
        ]);
    }

    /**
     * Delete a lesson
     */
    public function deleteLesson($teacherId, $lessonId): JsonResponse
    {
        $deleted = $this->teacherService->deleteLesson($teacherId, $lessonId);
        
        if (!$deleted) {
            return response()->json([
                'message' => 'Lesson not found or not assigned to this teacher'
            ], 404);
        }

        return response()->json([
            'message' => 'Lesson deleted successfully'
        ]);
    }

    /**
     * Mark attendance for students
     */
    public function markAttendance(Request $request, $teacherId): JsonResponse
    {
        $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:students,id',
            'attendance.*.status' => 'required|string|in:present,absent,late,excused',
            'attendance.*.check_in_time' => 'nullable|date_format:H:i',
            'attendance.*.check_out_time' => 'nullable|date_format:H:i',
            'attendance.*.notes' => 'nullable|string',
        ]);

        $attendance = $this->teacherService->markAttendance($teacherId, $request->all());
        
        return response()->json([
            'message' => 'Attendance marked successfully',
            'data' => $attendance
        ], 201);
    }
}


