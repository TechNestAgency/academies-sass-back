<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Academy\StoreAcademyRequest;
use App\Http\Requests\Api\V1\Academy\UpdateAcademyRequest;
use App\Http\Resources\Api\V1\AcademyResource;
use App\Services\AcademyService;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademyController extends Controller
{
    public function __construct(
        private AcademyService $academyService,
        private FileStorageService $fileStorageService
    ) {}

    /**
     * Display a listing of academies with advanced filtering and pagination
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $search = $request->get('search');
        $status = $request->get('status');
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        $academies = $this->academyService->getAllWithFilters(
            $request->user(),
            $perPage,
            $search,
            $status,
            $sortBy,
            $sortOrder
        );
        
        return response()->json([
            'data' => AcademyResource::collection($academies->items()),
            'meta' => [
                'current_page' => $academies->currentPage(),
                'last_page' => $academies->lastPage(),
                'per_page' => $academies->perPage(),
                'total' => $academies->total(),
                'from' => $academies->firstItem(),
                'to' => $academies->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created academy
     */
    public function store(StoreAcademyRequest $request): JsonResponse
    {
        $data = $request->validated();
        
        // Handle logo upload
        if ($request->hasFile('logo')) {
            $data['logo'] = $this->fileStorageService->storeAcademyLogo($request->file('logo'));
        }
        
        $academy = $this->academyService->create($request->user(), $data);
        
        return response()->json([
            'message' => 'Academy created successfully',
            'data' => new AcademyResource($academy)
        ], 201);
    }

    /**
     * Display the specified academy
     */
    public function show(Request $request, $id): JsonResponse
    {
        $academy = $this->academyService->findById($id);
        
        if (!$academy) {
            return response()->json([
                'message' => 'Academy not found'
            ], 404);
        }

        return response()->json([
            'data' => new AcademyResource($academy)
        ]);
    }

    /**
     * Display academy by slug (public)
     */
    public function showPublic($slug): JsonResponse
    {
        $academy = $this->academyService->findBySlug($slug);
        
        if (!$academy) {
            return response()->json([
                'message' => 'Academy not found'
            ], 404);
        }

        return response()->json([
            'data' => new AcademyResource($academy)
        ]);
    }

    /**
     * Update the specified academy
     */
public function update(UpdateAcademyRequest $request, $id): JsonResponse
    {
        $data = $request->validated();
        
        // Handle logo upload
        if ($request->hasFile('logo')) {
            // Get current academy to delete old logo
            $currentAcademy = $this->academyService->findById($id);
            if ($currentAcademy && $currentAcademy->logo) {
                $this->fileStorageService->deleteFile($currentAcademy->logo);
            }
            
            $data['logo'] = $this->fileStorageService->storeAcademyLogo($request->file('logo'));
        }
        
        $academy = $this->academyService->update($id, $data);
        
        if (!$academy) {
            return response()->json([
                'message' => 'Academy not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Academy updated successfully',
            'data' => new AcademyResource($academy)
        ]);
    }

    /**
     * Remove the specified academy
     */
    public function destroy($id): JsonResponse
    {
        $deleted = $this->academyService->delete($id);
        
        if (!$deleted) {
            return response()->json([
                'message' => 'Academy not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Academy deleted successfully'
        ]);
    }

    /**
     * Add teacher to academy
     */
    public function addTeacher(Request $request, $academyId): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'employee_id' => 'nullable|string',
            'specialization' => 'nullable|string',
            'bio' => 'nullable|string',
            'qualifications' => 'nullable|array',
            'hourly_rate' => 'nullable|numeric',
        ]);

        $teacher = $this->academyService->addTeacher($academyId, $request->all());
        
        return response()->json([
            'message' => 'Teacher added successfully',
            'data' => $teacher
        ], 201);
    }

    /**
     * Remove teacher from academy
     */
    public function removeTeacher($academyId, $teacherId): JsonResponse
    {
        $removed = $this->academyService->removeTeacher($academyId, $teacherId);
        
        if (!$removed) {
            return response()->json([
                'message' => 'Teacher not found or not assigned to this academy'
            ], 404);
        }

        return response()->json([
            'message' => 'Teacher removed successfully'
        ]);
    }

    /**
     * Add student to academy
     */
    public function addStudent(Request $request, $academyId): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'student_id' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'parent_name' => 'nullable|string',
            'parent_email' => 'nullable|email',
            'parent_phone' => 'nullable|string',
            'emergency_contact' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        $student = $this->academyService->addStudent($academyId, $request->all());
        
        return response()->json([
            'message' => 'Student added successfully',
            'data' => $student
        ], 201);
    }

    /**
     * Remove student from academy
     */
    public function removeStudent($academyId, $studentId): JsonResponse
    {
        $removed = $this->academyService->removeStudent($academyId, $studentId);
        
        if (!$removed) {
            return response()->json([
                'message' => 'Student not found or not assigned to this academy'
            ], 404);
        }

        return response()->json([
            'message' => 'Student removed successfully'
        ]);
    }

    /**
     * Update academy status
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:active,inactive,pending'
        ]);

        $academy = $this->academyService->updateStatus($id, $request->status);
        
        if (!$academy) {
            return response()->json([
                'message' => 'Academy not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Academy status updated successfully',
            'data' => new AcademyResource($academy)
        ]);
    }

    /**
     * Assign academy owner
     */
    public function assignOwner(Request $request, $id): JsonResponse
    {
        $request->validate([
            'owner_id' => 'required|exists:users,id'
        ]);

        $academy = $this->academyService->assignOwner($id, $request->owner_id);
        
        if (!$academy) {
            return response()->json([
                'message' => 'Academy not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Academy owner assigned successfully',
            'data' => new AcademyResource($academy)
        ]);
    }

    /**
     * Bulk update academy status
     */
    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'academy_ids' => 'required|array',
            'academy_ids.*' => 'integer|exists:academies,id',
            'status' => 'required|in:active,inactive,pending'
        ]);

        $updated = $this->academyService->bulkUpdateStatus(
            $request->academy_ids,
            $request->status
        );

        return response()->json([
            'message' => "Successfully updated {$updated} academies",
            'updated_count' => $updated
        ]);
    }

    /**
     * Bulk delete academies
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $request->validate([
            'academy_ids' => 'required|array',
            'academy_ids.*' => 'integer|exists:academies,id'
        ]);

        $deleted = $this->academyService->bulkDelete($request->academy_ids);

        return response()->json([
            'message' => "Successfully deleted {$deleted} academies",
            'deleted_count' => $deleted
        ]);
    }

    /**
     * Get academy statistics
     */
    public function statistics(): JsonResponse
    {
        $stats = $this->academyService->getStatistics();
        
        return response()->json([
            'data' => $stats
        ]);
    }
}


