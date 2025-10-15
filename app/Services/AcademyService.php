<?php

namespace App\Services;

use App\Models\Academy;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Str;

class AcademyService
{
    /**
     * Get all academies for a user
     */
    public function getAll($user)
    {
        if ($user->hasRole('super_admin')) {
            return Academy::with(['owner', 'teachers', 'students'])->get();
        }

        // For academy admins, get academies they own
        return Academy::where('owner_id', $user->id)
            ->with(['owner', 'teachers', 'students'])
            ->get();
    }

    /**
     * Get all academies with advanced filtering and pagination
     */
    public function getAllWithFilters($user, $perPage = 15, $search = null, $status = null, $sortBy = 'created_at', $sortOrder = 'desc')
    {
        $query = Academy::with(['owner', 'teachers', 'students', 'activeSubscription']);

        // Apply role-based filtering
        if (!$user->hasRole('super_admin')) {
            $query->where('owner_id', $user->id);
        }

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        // Apply status filter
        if ($status) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($status === 'pending') {
                $query->where('is_active', false)->where('created_at', '>', now()->subDays(7));
            }
        }

        // Apply sorting
        $query->orderBy($sortBy, $sortOrder);

        return $query->paginate($perPage);
    }

    /**
     * Create a new academy
     */
    public function create($user, array $data)
    {
        $data['owner_id'] = $user->id;
        $data['slug'] = Str::slug($data['name']);

        return Academy::create($data);
    }

    /**
     * Find academy by ID
     */
    public function findById($id)
    {
        return Academy::with(['owner', 'teachers', 'students'])->find($id);
    }

    /**
     * Find academy by slug
     */
    public function findBySlug($slug)
    {
        return Academy::with(['owner', 'teachers', 'students'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Update academy
     */
    public function update($id, array $data)
    {
        $academy = Academy::find($id);
        
        if (!$academy) {
            return null;
        }

        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $academy->update($data);
        
        return $academy->fresh();
    }

    /**
     * Delete academy
     */
    public function delete($id)
    {
        $academy = Academy::find($id);
        
        if (!$academy) {
            return false;
        }

        return $academy->delete();
    }

    /**
     * Add teacher to academy
     */
    public function addTeacher($academyId, array $data)
    {
        $academy = Academy::find($academyId);
        
        if (!$academy) {
            return null;
        }

        $data['academy_id'] = $academyId;
        
        return Teacher::create($data);
    }

    /**
     * Remove teacher from academy
     */
    public function removeTeacher($academyId, $teacherId)
    {
        $teacher = Teacher::where('academy_id', $academyId)
            ->where('id', $teacherId)
            ->first();
        
        if (!$teacher) {
            return false;
        }

        return $teacher->delete();
    }

    /**
     * Add student to academy
     */
    public function addStudent($academyId, array $data)
    {
        $academy = Academy::find($academyId);
        
        if (!$academy) {
            return null;
        }

        $data['academy_id'] = $academyId;
        
        return Student::create($data);
    }

    /**
     * Remove student from academy
     */
    public function removeStudent($academyId, $studentId)
    {
        $student = Student::where('academy_id', $academyId)
            ->where('id', $studentId)
            ->first();
        
        if (!$student) {
            return false;
        }

        return $student->delete();
    }

    /**
     * Update academy status
     */
    public function updateStatus($id, $status)
    {
        $academy = Academy::find($id);
        
        if (!$academy) {
            return null;
        }

        $academy->is_active = $status === 'active';
        $academy->save();
        
        return $academy->fresh(['owner', 'teachers', 'students']);
    }

    /**
     * Assign academy owner
     */
    public function assignOwner($id, $ownerId)
    {
        $academy = Academy::find($id);
        
        if (!$academy) {
            return null;
        }

        $academy->owner_id = $ownerId;
        $academy->save();
        
        return $academy->fresh(['owner', 'teachers', 'students']);
    }

    /**
     * Bulk update academy status
     */
    public function bulkUpdateStatus(array $academyIds, $status)
    {
        $isActive = $status === 'active';
        
        return Academy::whereIn('id', $academyIds)
            ->update(['is_active' => $isActive]);
    }

    /**
     * Bulk delete academies
     */
    public function bulkDelete(array $academyIds)
    {
        return Academy::whereIn('id', $academyIds)->delete();
    }

    /**
     * Get academy statistics
     */
    public function getStatistics()
    {
        return [
            'total_academies' => Academy::count(),
            'active_academies' => Academy::where('is_active', true)->count(),
            'inactive_academies' => Academy::where('is_active', false)->count(),
            'pending_academies' => Academy::where('is_active', false)
                ->where('created_at', '>', now()->subDays(7))
                ->count(),
            'total_students' => Academy::withCount('students')->get()->sum('students_count'),
            'total_teachers' => Academy::withCount('teachers')->get()->sum('teachers_count'),
            'recent_academies' => Academy::where('created_at', '>', now()->subDays(30))->count(),
        ];
    }
}


