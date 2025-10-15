<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Timetable;
use App\Models\TeacherAvailability;
use App\Models\ScheduleChangeRequest;
use App\Models\Room;
use App\Models\AcademicCalendar;
use App\Services\TimetableService;
use App\Http\Resources\Api\V1\TimetableResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TimetableController extends Controller
{
    protected $timetableService;

    public function __construct(TimetableService $timetableService)
    {
        $this->timetableService = $timetableService;
    }

    /**
     * Get academy timetable
     */
    public function index(Request $request): JsonResponse
    {
        // Get academy from user's owned academy
        $academy = $request->user()->academies()->first();
        if (!$academy) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }
        
        $filters = $request->only(['teacher_id', 'student_id', 'room_id', 'day_of_week']);
        $timetables = $this->timetableService->getAcademyTimetable($academy->id, $filters);

        return response()->json([
            'success' => true,
            'data' => TimetableResource::collection($timetables),
        ]);
    }

    /**
     * Create timetable entry
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'student_id' => 'nullable|exists:students,id',
            'room_id' => 'nullable|exists:rooms,id',
            'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'subject' => 'required|string|max:255',
            'lesson_type' => 'required|in:individual,group',
            'event_type' => 'required|in:teacher,student',
            'max_students' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
            'color' => 'nullable|string|max:7',
            'is_recurring' => 'boolean',
            'auto_generate_lessons' => 'boolean',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean',
        ]);

        $academy = $request->user()->academies()->first();
        if (!$academy) {
            return response()->json([
                'success' => false,
                'message' => 'No academy found for user',
            ], 404);
        }
        $validated['academy_id'] = $academy->id;

        try {
            $timetable = $this->timetableService->createTimetable($validated);

            return response()->json([
                'success' => true,
                'message' => 'Timetable entry created successfully',
                'data' => new TimetableResource($timetable),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create timetable entry',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Update timetable entry
     */
    public function update(Request $request, Timetable $timetable): JsonResponse
    {
        // Check authorization
        if ($timetable->academy_id !== $request->user()->academies()->first()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'teacher_id' => 'sometimes|exists:teachers,id',
            'student_id' => 'nullable|exists:students,id',
            'room_id' => 'nullable|exists:rooms,id',
            'day_of_week' => 'sometimes|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
            'subject' => 'sometimes|string|max:255',
            'lesson_type' => 'sometimes|in:individual,group',
            'event_type' => 'sometimes|in:teacher,student',
            'max_students' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
            'color' => 'nullable|string|max:7',
            'is_recurring' => 'boolean',
            'auto_generate_lessons' => 'boolean',
            'start_date' => 'sometimes|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean',
        ]);

        $validated['academy_id'] = $timetable->academy_id;

        try {
            $timetable = $this->timetableService->updateTimetable($timetable, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Timetable entry updated successfully',
                'data' => new TimetableResource($timetable),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update timetable entry',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete timetable entry
     */
    public function destroy(Request $request, Timetable $timetable): JsonResponse
    {
        // Check authorization
        if ($timetable->academy_id !== $request->user()->academies()->first()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $deleteFutureLessons = $request->input('delete_future_lessons', true);

        try {
            $this->timetableService->deleteTimetable($timetable, $deleteFutureLessons);

            return response()->json([
                'success' => true,
                'message' => 'Timetable entry deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete timetable entry',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Check for scheduling conflicts
     */
    public function checkConflicts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'student_id' => 'nullable|exists:students,id',
            'room_id' => 'nullable|exists:rooms,id',
            'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'exclude_timetable_id' => 'nullable|exists:timetables,id',
        ]);

        $validated['academy_id'] = $request->user()->academies()->first()->id;
        $conflicts = $this->timetableService->detectConflicts($validated);

        return response()->json([
            'success' => true,
            'has_conflicts' => !empty($conflicts),
            'conflicts' => $conflicts,
        ]);
    }

    /**
     * Bulk create timetable entries
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $request->validate([
            'timetables' => 'required|array',
            'timetables.*.teacher_id' => 'required|exists:teachers,id',
            'timetables.*.student_id' => 'nullable|exists:students,id',
            'timetables.*.room_id' => 'nullable|exists:rooms,id',
            'timetables.*.day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'timetables.*.start_time' => 'required|date_format:H:i',
            'timetables.*.end_time' => 'required|date_format:H:i',
            'timetables.*.subject' => 'required|string',
        ]);

        $academyId = $request->user()->academies()->first()->id;
        $timetables = collect($request->input('timetables'))
            ->map(fn($t) => array_merge($t, ['academy_id' => $academyId]))
            ->toArray();

        try {
            $created = $this->timetableService->bulkCreateTimetables($timetables);

            return response()->json([
                'success' => true,
                'message' => 'Timetable entries created successfully',
                'data' => TimetableResource::collection($created),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bulk creation failed',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get teacher's personal timetable
     */
    public function teacherTimetable(Request $request): JsonResponse
    {
        $teacher = $request->user()->teacher;
        
        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Teacher profile not found',
            ], 404);
        }

        $timetables = $this->timetableService->getTeacherTimetable(
            $teacher->id,
            $request->user()->academies()->first()->id
        );

        return response()->json([
            'success' => true,
            'data' => TimetableResource::collection($timetables),
        ]);
    }

    /**
     * Get student's timetable
     */
    public function studentTimetable(Request $request, $studentId): JsonResponse
    {
        $timetables = $this->timetableService->getStudentTimetable(
            $studentId,
            $request->user()->academies()->first()->id
        );

        return response()->json([
            'success' => true,
            'data' => TimetableResource::collection($timetables),
        ]);
    }

    /**
     * Teacher availability management
     */
    public function storeAvailability(Request $request): JsonResponse
    {
        $teacher = $request->user()->teacher;
        
        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Teacher profile not found',
            ], 404);
        }

        $validated = $request->validate([
            'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_available' => 'boolean',
            'status' => 'required|in:available,unavailable,busy',
            'notes' => 'nullable|string',
            'effective_date' => 'nullable|date',
            'is_recurring' => 'boolean',
        ]);

        $validated['academy_id'] = $request->user()->academies()->first()->id;
        $validated['teacher_id'] = $teacher->id;

        $availability = TeacherAvailability::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Availability set successfully',
            'data' => $availability,
        ], 201);
    }

    /**
     * Get teacher availability
     */
    public function getAvailability(Request $request): JsonResponse
    {
        $teacher = $request->user()->teacher;
        
        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Teacher profile not found',
            ], 404);
        }

        $availability = TeacherAvailability::where('teacher_id', $teacher->id)
            ->where('academy_id', $request->user()->academies()->first()->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $availability,
        ]);
    }

    /**
     * Request schedule change (for teachers)
     */
    public function requestScheduleChange(Request $request): JsonResponse
    {
        $teacher = $request->user()->teacher;
        
        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Teacher profile not found',
            ], 404);
        }

        $validated = $request->validate([
            'timetable_id' => 'nullable|exists:timetables,id',
            'request_type' => 'required|in:reschedule,cancel,availability_change',
            'requested_date' => 'nullable|date',
            'requested_start_time' => 'nullable|date_format:H:i',
            'requested_end_time' => 'nullable|date_format:H:i|after:requested_start_time',
            'reason' => 'required|string',
        ]);

        $validated['academy_id'] = $request->user()->academies()->first()->id;
        $validated['teacher_id'] = $teacher->id;

        $changeRequest = ScheduleChangeRequest::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Schedule change request submitted successfully',
            'data' => $changeRequest,
        ], 201);
    }

    /**
     * Get schedule change requests
     */
    public function getScheduleChangeRequests(Request $request): JsonResponse
    {
        $academyId = $request->user()->academies()->first()->id;
        $status = $request->input('status');

        $query = ScheduleChangeRequest::where('academy_id', $academyId)
            ->with(['teacher', 'timetable', 'reviewer']);

        if ($status) {
            $query->where('status', $status);
        }

        // If teacher, filter by their requests
        if ($request->user()->teacher) {
            $query->where('teacher_id', $request->user()->teacher->id);
        }

        $requests = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $requests,
        ]);
    }

    /**
     * Approve/reject schedule change request
     */
    public function reviewScheduleChangeRequest(Request $request, ScheduleChangeRequest $changeRequest): JsonResponse
    {
        if ($changeRequest->academy_id !== $request->user()->academies()->first()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string',
        ]);

        $changeRequest->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        // If approved, apply the changes
        if ($validated['status'] === 'approved' && $changeRequest->timetable_id) {
            // Apply the requested changes to the timetable
            if ($changeRequest->request_type === 'cancel') {
                $changeRequest->timetable->update(['is_active' => false]);
            } elseif ($changeRequest->request_type === 'reschedule') {
                // Update timetable with new time
                // This would need more logic based on your requirements
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Schedule change request reviewed successfully',
            'data' => $changeRequest->load(['teacher', 'timetable', 'reviewer']),
        ]);
    }

    /**
     * Room management
     */
    public function getRooms(Request $request): JsonResponse
    {
        $rooms = Room::where('academy_id', $request->user()->academies()->first()->id)
            ->where('is_active', true)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rooms,
        ]);
    }

    public function storeRoom(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'capacity' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
            'facilities' => 'nullable|array',
        ]);

        $validated['academy_id'] = $request->user()->academies()->first()->id;
        $room = Room::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Room created successfully',
            'data' => $room,
        ], 201);
    }

    /**
     * Academic calendar management
     */
    public function getAcademicCalendar(Request $request): JsonResponse
    {
        $events = AcademicCalendar::where('academy_id', $request->user()->academies()->first()->id)
            ->orderBy('start_date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $events,
        ]);
    }

    public function storeAcademicCalendar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'event_type' => 'required|in:holiday,exam,break,term_start,term_end',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'affects_scheduling' => 'boolean',
            'color' => 'nullable|string|max:7',
        ]);

        $validated['academy_id'] = $request->user()->academies()->first()->id;
        $event = AcademicCalendar::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Calendar event created successfully',
            'data' => $event,
        ], 201);
    }
}



