<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LessonResource;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TimetableLessonController extends Controller
{
    /**
     * Display a listing of lessons with filters
     */
    public function index(Request $request): JsonResponse
    {
        $query = Lesson::with(['student', 'teacher', 'academy']);

        // Apply filters
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->has('academy_id')) {
            $query->where('academy_id', $request->academy_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('subject')) {
            $query->where('subject', 'like', '%' . $request->subject . '%');
        }

        if ($request->has('date_from')) {
            $query->where('start_time', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('start_time', '<=', $request->date_to);
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'start_time');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $lessons = $query->paginate($perPage);

        return response()->json([
            'data' => LessonResource::collection($lessons->items()),
            'meta' => [
                'current_page' => $lessons->currentPage(),
                'last_page' => $lessons->lastPage(),
                'per_page' => $lessons->perPage(),
                'total' => $lessons->total(),
                'from' => $lessons->firstItem(),
                'to' => $lessons->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created lesson
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:students,id',
            'teacher_id' => 'required|exists:teachers,id',
            'academy_id' => 'required|exists:academies,id',
            'subject' => 'required|string|max:255',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'duration' => 'required|integer|min:1',
            'content' => 'nullable|string',
            'student_notes' => 'nullable|string',
            'teacher_notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $lesson = Lesson::create($request->all());

        return response()->json([
            'message' => 'Lesson created successfully',
            'data' => new LessonResource($lesson->load(['student', 'teacher', 'academy']))
        ], 201);
    }

    /**
     * Display the specified lesson
     */
    public function show($id): JsonResponse
    {
        $lesson = Lesson::with(['student', 'teacher', 'academy'])->find($id);

        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        return response()->json([
            'data' => new LessonResource($lesson)
        ]);
    }

    /**
     * Update the specified lesson
     */
    public function update(Request $request, $id): JsonResponse
    {
        $lesson = Lesson::find($id);

        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'subject' => 'sometimes|string|max:255',
            'start_time' => 'sometimes|date',
            'end_time' => 'sometimes|date|after:start_time',
            'duration' => 'sometimes|integer|min:1',
            'status' => 'sometimes|in:scheduled,in_progress,completed,cancelled',
            'content' => 'nullable|string',
            'student_notes' => 'nullable|string',
            'teacher_notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $lesson->update($request->all());

        return response()->json([
            'message' => 'Lesson updated successfully',
            'data' => new LessonResource($lesson->load(['student', 'teacher', 'academy']))
        ]);
    }

    /**
     * Remove the specified lesson
     */
    public function destroy($id): JsonResponse
    {
        $lesson = Lesson::find($id);

        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        $lesson->delete();

        return response()->json([
            'message' => 'Lesson deleted successfully'
        ]);
    }

    /**
     * Get lessons for a specific student
     */
    public function getByStudent($studentId, Request $request): JsonResponse
    {
        $query = Lesson::with(['student', 'teacher', 'academy'])
            ->where('student_id', $studentId);

        // Apply additional filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from')) {
            $query->where('start_time', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('start_time', '<=', $request->date_to);
        }

        $sortBy = $request->get('sort_by', 'start_time');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $lessons = $query->paginate($perPage);

        return response()->json([
            'data' => LessonResource::collection($lessons->items()),
            'meta' => [
                'current_page' => $lessons->currentPage(),
                'last_page' => $lessons->lastPage(),
                'per_page' => $lessons->perPage(),
                'total' => $lessons->total(),
                'from' => $lessons->firstItem(),
                'to' => $lessons->lastItem(),
            ]
        ]);
    }

    /**
     * Get lessons for a specific teacher
     */
    public function getByTeacher($teacherId, Request $request): JsonResponse
    {
        $query = Lesson::with(['student', 'teacher', 'academy'])
            ->where('teacher_id', $teacherId);

        // Apply additional filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from')) {
            $query->where('start_time', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('start_time', '<=', $request->date_to);
        }

        $sortBy = $request->get('sort_by', 'start_time');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $lessons = $query->paginate($perPage);

        return response()->json([
            'data' => LessonResource::collection($lessons->items()),
            'meta' => [
                'current_page' => $lessons->currentPage(),
                'last_page' => $lessons->lastPage(),
                'per_page' => $lessons->perPage(),
                'total' => $lessons->total(),
                'from' => $lessons->firstItem(),
                'to' => $lessons->lastItem(),
            ]
        ]);
    }

    /**
     * Get lesson statistics
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $query = Lesson::query();

        // Apply filters
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->has('academy_id')) {
            $query->where('academy_id', $request->academy_id);
        }

        if ($request->has('date_from')) {
            $query->where('start_time', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('start_time', '<=', $request->date_to);
        }

        // Calculate basic statistics
        $totalLessons = $query->count();
        $completedLessons = $query->clone()->where('status', 'completed')->count();
        $scheduledLessons = $query->clone()->where('status', 'scheduled')->count();
        $inProgressLessons = $query->clone()->where('status', 'in_progress')->count();
        $cancelledLessons = $query->clone()->where('status', 'cancelled')->count();
        
        $totalHours = round($query->clone()->sum('duration') / 60, 2);
        $completedHours = round($query->clone()->where('status', 'completed')->sum('duration') / 60, 2);

        // Calculate profit (assuming $50 per hour as default rate)
        $hourlyRate = 50; // This could be configurable per academy or teacher
        $totalProfit = $totalHours * $hourlyRate;
        $completedProfit = $completedHours * $hourlyRate;

        $statistics = [
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedLessons,
            'scheduled_lessons' => $scheduledLessons,
            'in_progress_lessons' => $inProgressLessons,
            'cancelled_lessons' => $cancelledLessons,
            'total_hours' => $totalHours,
            'completed_hours' => $completedHours,
            'total_profit' => $totalProfit,
            'completed_profit' => $completedProfit,
        ];

        return response()->json($statistics);
    }

    /**
     * Bulk create lessons
     */
    public function bulkCreate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'lessons' => 'required|array|min:1',
            'lessons.*.student_id' => 'required|exists:students,id',
            'lessons.*.teacher_id' => 'nullable|exists:teachers,id',
            'lessons.*.academy_id' => 'required|exists:academies,id',
            'lessons.*.subject' => 'required|string|max:255',
            'lessons.*.start_time' => 'required|date',
            'lessons.*.end_time' => 'required|date|after:lessons.*.start_time',
            'lessons.*.duration' => 'required|integer|min:1',
            'lessons.*.content' => 'nullable|string',
            'lessons.*.status' => 'nullable|in:scheduled,in_progress,completed,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $createdLessons = [];
            foreach ($request->lessons as $lessonData) {
                $lesson = Lesson::create($lessonData);
                $createdLessons[] = new LessonResource($lesson->load(['student', 'teacher', 'academy']));
            }
            DB::commit();

            return response()->json([
                'message' => 'Lessons created successfully',
                'data' => $createdLessons
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create lessons',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update lesson status
     */
    public function updateStatus($id, Request $request): JsonResponse
    {
        $lesson = Lesson::find($id);

        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $lesson->update(['status' => $request->status]);

        return response()->json([
            'message' => 'Lesson status updated successfully',
            'data' => new LessonResource($lesson->load(['student', 'teacher', 'academy']))
        ]);
    }

    /**
     * Get lessons by date range
     */
    public function getByDateRange(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $query = Lesson::with(['student', 'teacher', 'academy'])
            ->whereBetween('start_time', [$request->start_date, $request->end_date]);

        // Apply additional filters
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $sortBy = $request->get('sort_by', 'start_time');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $lessons = $query->paginate($perPage);

        return response()->json([
            'data' => LessonResource::collection($lessons->items()),
            'meta' => [
                'current_page' => $lessons->currentPage(),
                'last_page' => $lessons->lastPage(),
                'per_page' => $lessons->perPage(),
                'total' => $lessons->total(),
                'from' => $lessons->firstItem(),
                'to' => $lessons->lastItem(),
            ]
        ]);
    }

    /**
     * Get today's lessons
     */
    public function getToday(Request $request): JsonResponse
    {
        $query = Lesson::with(['student', 'teacher', 'academy'])
            ->whereDate('start_time', today());

        // Apply additional filters
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $query->orderBy('start_time', 'asc');
        $lessons = $query->get();

        return response()->json([
            'data' => LessonResource::collection($lessons)
        ]);
    }

    /**
     * Get lessons with enhanced statistics for lessons page
     */
    public function getLessonsWithStats(Request $request): JsonResponse
    {
        $query = Lesson::with(['student', 'teacher', 'academy']);

        // Apply filters
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->has('academy_id')) {
            $query->where('academy_id', $request->academy_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('start_date')) {
            $query->where('start_time', '>=', $request->start_date);
        }

        if ($request->has('end_date')) {
            $query->where('start_time', '<=', $request->end_date);
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'start_time');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Get lessons
        $lessons = $query->get();

        // Calculate statistics
        $totalLessons = $lessons->count();
        $completedLessons = $lessons->where('status', 'completed')->count();
        $scheduledLessons = $lessons->where('status', 'scheduled')->count();
        $inProgressLessons = $lessons->where('status', 'in_progress')->count();
        $cancelledLessons = $lessons->where('status', 'cancelled')->count();
        
        $totalHours = round($lessons->sum('duration') / 60, 2);
        $completedHours = round($lessons->where('status', 'completed')->sum('duration') / 60, 2);

        // Calculate profit (assuming $50 per hour as default rate)
        $hourlyRate = 50;
        $totalProfit = $totalHours * $hourlyRate;
        $completedProfit = $completedHours * $hourlyRate;

        $statistics = [
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedLessons,
            'scheduled_lessons' => $scheduledLessons,
            'in_progress_lessons' => $inProgressLessons,
            'cancelled_lessons' => $cancelledLessons,
            'total_hours' => $totalHours,
            'completed_hours' => $completedHours,
            'total_profit' => $totalProfit,
            'completed_profit' => $completedProfit,
        ];

        return response()->json([
            'data' => LessonResource::collection($lessons),
            'statistics' => $statistics
        ]);
    }

    /**
     * Get upcoming lessons
     */
    public function getUpcoming(Request $request): JsonResponse
    {
        $query = Lesson::with(['student', 'teacher', 'academy'])
            ->where('start_time', '>', now());

        // Apply additional filters
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $query->orderBy('start_time', 'asc');
        $perPage = $request->get('per_page', 15);
        $lessons = $query->paginate($perPage);

        return response()->json([
            'data' => LessonResource::collection($lessons->items()),
            'meta' => [
                'current_page' => $lessons->currentPage(),
                'last_page' => $lessons->lastPage(),
                'per_page' => $lessons->perPage(),
                'total' => $lessons->total(),
                'from' => $lessons->firstItem(),
                'to' => $lessons->lastItem(),
            ]
        ]);
    }
}
