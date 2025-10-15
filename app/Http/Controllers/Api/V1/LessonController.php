<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LessonResource;
use App\Http\Resources\Api\V1\StudentResource;
use App\Services\LessonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function __construct(
        private LessonService $lessonService
    ) {}

    /**
     * Display a listing of lessons
     */
    public function index(Request $request): JsonResponse
    {
        $lessons = $this->lessonService->getAll($request->user());
        
        return response()->json([
            'data' => LessonResource::collection($lessons)
        ]);
    }

    /**
     * Store a newly created lesson
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'academy_id' => 'required|exists:academies,id',
            'teacher_id' => 'required|exists:teachers,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'subject' => 'required|string|max:255',
            'duration_minutes' => 'required|integer|min:1',
            'price' => 'nullable|numeric|min:0',
            'scheduled_at' => 'required|date',
            'notes' => 'nullable|string',
            'materials' => 'nullable|array',
        ]);

        $lesson = $this->lessonService->create($request->all());
        
        return response()->json([
            'message' => 'Lesson created successfully',
            'data' => new LessonResource($lesson)
        ], 201);
    }

    /**
     * Display the specified lesson
     */
    public function show($id): JsonResponse
    {
        $lesson = $this->lessonService->findById($id);
        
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
        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'subject' => 'sometimes|string|max:255',
            'duration_minutes' => 'sometimes|integer|min:1',
            'price' => 'nullable|numeric|min:0',
            'status' => 'sometimes|string|in:scheduled,completed,cancelled',
            'scheduled_at' => 'sometimes|date',
            'completed_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'materials' => 'nullable|array',
        ]);

        $lesson = $this->lessonService->update($id, $request->all());
        
        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Lesson updated successfully',
            'data' => new LessonResource($lesson)
        ]);
    }

    /**
     * Remove the specified lesson
     */
    public function destroy($id): JsonResponse
    {
        $deleted = $this->lessonService->delete($id);
        
        if (!$deleted) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Lesson deleted successfully'
        ]);
    }

    /**
     * Add student to lesson
     */
    public function addStudent(Request $request, $lessonId): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
        ]);

        $added = $this->lessonService->addStudent($lessonId, $request->student_id);
        
        if (!$added) {
            return response()->json([
                'message' => 'Lesson not found or student already assigned'
            ], 404);
        }

        return response()->json([
            'message' => 'Student added to lesson successfully'
        ]);
    }

    /**
     * Remove student from lesson
     */
    public function removeStudent($lessonId, $studentId): JsonResponse
    {
        $removed = $this->lessonService->removeStudent($lessonId, $studentId);
        
        if (!$removed) {
            return response()->json([
                'message' => 'Lesson not found or student not assigned'
            ], 404);
        }

        return response()->json([
            'message' => 'Student removed from lesson successfully'
        ]);
    }

    /**
     * Get lesson materials
     */
    public function getMaterials($lessonId): JsonResponse
    {
        $lesson = $this->lessonService->find($lessonId);
        
        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        return response()->json([
            'data' => $lesson->materials ?? []
        ]);
    }

    /**
     * Add materials to lesson
     */
    public function addMaterials(Request $request, $lessonId): JsonResponse
    {
        $request->validate([
            'materials' => 'required|array',
            'materials.*.title' => 'required|string',
            'materials.*.type' => 'required|in:file,link,document,video',
            'materials.*.url' => 'required|string',
            'materials.*.description' => 'nullable|string',
        ]);

        $lesson = $this->lessonService->find($lessonId);
        
        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        $currentMaterials = $lesson->materials ?? [];
        $newMaterials = array_merge($currentMaterials, $request->materials);
        
        $lesson->update(['materials' => $newMaterials]);

        return response()->json([
            'message' => 'Materials added successfully',
            'data' => $lesson->materials
        ]);
    }

    /**
     * Update lesson materials
     */
    public function updateMaterials(Request $request, $lessonId): JsonResponse
    {
        $request->validate([
            'materials' => 'required|array',
        ]);

        $lesson = $this->lessonService->find($lessonId);
        
        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        $lesson->update(['materials' => $request->materials]);

        return response()->json([
            'message' => 'Materials updated successfully',
            'data' => $lesson->materials
        ]);
    }

    /**
     * Delete specific material from lesson
     */
    public function deleteMaterial($lessonId, $materialIndex): JsonResponse
    {
        $lesson = $this->lessonService->find($lessonId);
        
        if (!$lesson) {
            return response()->json([
                'message' => 'Lesson not found'
            ], 404);
        }

        $materials = $lesson->materials ?? [];
        
        if (!isset($materials[$materialIndex])) {
            return response()->json([
                'message' => 'Material not found'
            ], 404);
        }

        array_splice($materials, $materialIndex, 1);
        $lesson->update(['materials' => array_values($materials)]);

        return response()->json([
            'message' => 'Material deleted successfully',
            'data' => $lesson->materials
        ]);
    }
}


