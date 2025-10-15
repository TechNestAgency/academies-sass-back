<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StudentResource;
use App\Http\Resources\Api\V1\TimetableResource;
use App\Http\Resources\Api\V1\AttendanceResource;
use App\Http\Resources\Api\V1\LessonResource;
use App\Services\StudentService;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StudentController extends Controller
{
    public function __construct(
        private StudentService $studentService
    ) {}

    /**
     * Get all students with filters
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
        $query = Student::with(['academy'])->where('academy_id', $academy->id);

        // Apply filters
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->has('subscription_type') && $request->subscription_type) {
            $query->where('subscription_type', $request->subscription_type);
        }

        if ($request->has('level') && $request->level) {
            $query->where('level', $request->level);
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $students = $query->paginate($perPage);

        return response()->json([
            'data' => StudentResource::collection($students->items()),
            'meta' => [
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
                'from' => $students->firstItem(),
                'to' => $students->lastItem(),
            ]
        ]);
    }

    /**
     * Get student by ID
     */
    public function show($id): JsonResponse
    {
        $student = Student::with(['academy'])->find($id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        return response()->json([
            'data' => new StudentResource($student)
        ]);
    }

    /**
     * Create new student
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'academy_id' => 'required|exists:academies,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:2',
            'currency' => 'nullable|string|max:3',
            'date_birth' => 'nullable|date',
            'level' => 'nullable|string|max:255',
            'package_number' => 'nullable|integer|min:1',
            'hour_rate' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive,suspended',
            'subscription_type' => 'nullable|in:monthly,hourly',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $student = Student::create($validator->validated());

            DB::commit();

            return response()->json([
                'message' => 'Student created successfully',
                'data' => new StudentResource($student->load(['academy']))
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create student',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update student
     */
    public function update(Request $request, $id): JsonResponse
    {
        $student = Student::find($id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:2',
            'currency' => 'nullable|string|max:3',
            'date_birth' => 'nullable|date',
            'level' => 'nullable|string|max:255',
            'package_number' => 'nullable|integer|min:1',
            'hour_rate' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive,suspended',
            'subscription_type' => 'nullable|in:monthly,hourly',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $student->update($validator->validated());

            DB::commit();

            return response()->json([
                'message' => 'Student updated successfully',
                'data' => new StudentResource($student->load(['academy']))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update student',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete student
     */
    public function destroy($id): JsonResponse
    {
        $student = Student::find($id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $student->delete();

            DB::commit();

            return response()->json([
                'message' => 'Student deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete student',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk update students
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'status' => 'nullable|in:active,inactive,suspended',
            'subscription_type' => 'nullable|in:monthly,hourly',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $updateData = $request->only(['status', 'subscription_type']);
            $updateData = array_filter($updateData, function($value) {
                return $value !== null;
            });

            $updatedCount = Student::whereIn('id', $request->student_ids)
                ->update($updateData);

            DB::commit();

            return response()->json([
                'message' => "Successfully updated {$updatedCount} students",
                'updated_count' => $updatedCount
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update students',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk delete students
     */
    public function bulkDelete(Request $request): JsonResponse
    {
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

            $deletedCount = Student::whereIn('id', $request->student_ids)->delete();

            DB::commit();

            return response()->json([
                'message' => "Successfully deleted {$deletedCount} students",
                'deleted_count' => $deletedCount
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete students',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get student statistics
     */
    public function statistics(): JsonResponse
    {
        $stats = [
            'total_students' => Student::count(),
            'active_students' => Student::where('status', 'active')->count(),
            'inactive_students' => Student::where('status', 'inactive')->count(),
            'suspended_students' => Student::where('status', 'suspended')->count(),
            'monthly_subscriptions' => Student::where('subscription_type', 'monthly')->count(),
            'hourly_subscriptions' => Student::where('subscription_type', 'hourly')->count(),
        ];

        return response()->json([
            'data' => $stats
        ]);
    }

    /**
     * Get student attendance report
     */
    public function attendanceReport($id): JsonResponse
    {
        $student = Student::find($id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        $attendance = $this->studentService->getAttendance($id);
        
        return response()->json([
            'data' => AttendanceResource::collection($attendance)
        ]);
    }

    /**
     * Generate payment link for student
     */
    public function generatePaymentLink($id): JsonResponse
    {
        $student = Student::find($id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        // Generate unique payment link (implement your payment gateway logic here)
        $paymentLink = 'https://payment.example.com/pay/' . uniqid();
        
        $student->update(['payment_link' => $paymentLink]);

        return response()->json([
            'message' => 'Payment link generated successfully',
            'data' => [
                'payment_link' => $paymentLink
            ]
        ]);
    }

    /**
     * Send payment reminder
     */
    public function sendPaymentReminder($id): JsonResponse
    {
        $student = Student::find($id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        // Implement WhatsApp reminder logic here
        $student->update(['last_payment_reminder' => now()]);

        return response()->json([
            'message' => 'Payment reminder sent successfully'
        ]);
    }

    /**
     * Get student profile (legacy method)
     */
    public function profile($studentId): JsonResponse
    {
        return $this->show($studentId);
    }

    /**
     * Update student profile (legacy method)
     */
    public function updateProfile(Request $request, $studentId): JsonResponse
    {
        return $this->update($request, $studentId);
    }

    /**
     * Get student timetable
     */
    public function timetable($studentId): JsonResponse
    {
        $timetable = $this->studentService->getTimetable($studentId);
        
        return response()->json([
            'data' => TimetableResource::collection($timetable)
        ]);
    }

    /**
     * Get student attendance
     */
    public function attendance($studentId): JsonResponse
    {
        $attendance = $this->studentService->getAttendance($studentId);
        
        return response()->json([
            'data' => AttendanceResource::collection($attendance)
        ]);
    }

    /**
     * Get student lessons
     */
    public function lessons($studentId): JsonResponse
    {
        $lessons = $this->studentService->getLessons($studentId);
        
        return response()->json([
            'data' => LessonResource::collection($lessons)
        ]);
    }
}


