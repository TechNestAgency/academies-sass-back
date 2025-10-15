<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(
        private FileStorageService $fileStorageService
    ) {}
    /**
     * Display a listing of users with advanced filtering
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $search = $request->get('search');
        $role = $request->get('role');
        $status = $request->get('status');
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        $query = User::with(['roles', 'academies']);

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Apply role filter
        if ($role) {
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        // Apply status filter
        if ($status) {
            if ($status === 'active') {
                $query->whereNotNull('email_verified_at');
            } elseif ($status === 'inactive') {
                $query->whereNull('email_verified_at');
            } elseif ($status === 'banned') {
                $query->where('banned_at', '!=', null);
            }
        }

        // Apply sorting
        $query->orderBy($sortBy, $sortOrder);

        $users = $query->paginate($perPage);
        
        return response()->json([
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created user
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|string|exists:roles,name',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'email_verified_at' => now(),
        ]);

        $user->assignRole($request->role);

        return response()->json([
            'message' => 'User created successfully',
            'data' => new UserResource($user)
        ], 201);
    }

    /**
     * Display the specified user
     */
    public function show($id): JsonResponse
    {
        $user = User::with(['roles', 'academies'])->find($id);
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        return response()->json([
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'password' => 'sometimes|string|min:8',
            'avatar' => 'sometimes|image|mimes:jpeg,png,jpg,gif|max:2048',
            'role' => 'sometimes|string|exists:roles,name',
        ]);

        $updateData = $request->only(['name', 'email']);
        
        if ($request->has('password')) {
            $updateData['password'] = Hash::make($request->password);
        }
        
        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                $this->fileStorageService->deleteFile($user->avatar);
            }
            
            $updateData['avatar'] = $this->fileStorageService->storeUserAvatar($request->file('avatar'));
        }

        $user->update($updateData);

        if ($request->has('role')) {
            $user->syncRoles([$request->role]);
        }

        return response()->json([
            'message' => 'User updated successfully',
            'data' => new UserResource($user->fresh(['roles', 'academies']))
        ]);
    }

    /**
     * Remove the specified user
     */
    public function destroy($id): JsonResponse
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully'
        ]);
    }

    /**
     * Update user status
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:active,inactive,banned'
        ]);

        $user = User::find($id);
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        switch ($request->status) {
            case 'active':
                $user->email_verified_at = now();
                $user->banned_at = null;
                break;
            case 'inactive':
                $user->email_verified_at = null;
                $user->banned_at = null;
                break;
            case 'banned':
                $user->banned_at = now();
                break;
        }

        $user->save();

        return response()->json([
            'message' => 'User status updated successfully',
            'data' => new UserResource($user->fresh(['roles', 'academies']))
        ]);
    }

    /**
     * Assign role to user
     */
    public function assignRole(Request $request, $id): JsonResponse
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name'
        ]);

        $user = User::find($id);
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        $user->syncRoles([$request->role]);

        return response()->json([
            'message' => 'Role assigned successfully',
            'data' => new UserResource($user->fresh(['roles', 'academies']))
        ]);
    }

    /**
     * Bulk update user status
     */
    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'integer|exists:users,id',
            'status' => 'required|in:active,inactive,banned'
        ]);

        $updated = 0;
        foreach ($request->user_ids as $userId) {
            $user = User::find($userId);
            if ($user) {
                switch ($request->status) {
                    case 'active':
                        $user->email_verified_at = now();
                        $user->banned_at = null;
                        break;
                    case 'inactive':
                        $user->email_verified_at = null;
                        $user->banned_at = null;
                        break;
                    case 'banned':
                        $user->banned_at = now();
                        break;
                }
                $user->save();
                $updated++;
            }
        }

        return response()->json([
            'message' => "Successfully updated {$updated} users",
            'updated_count' => $updated
        ]);
    }

    /**
     * Bulk delete users
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'integer|exists:users,id'
        ]);

        $deleted = User::whereIn('id', $request->user_ids)->delete();

        return response()->json([
            'message' => "Successfully deleted {$deleted} users",
            'deleted_count' => $deleted
        ]);
    }

    /**
     * Get user statistics
     */
    public function statistics(): JsonResponse
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::whereNotNull('email_verified_at')->whereNull('banned_at')->count(),
            'inactive_users' => User::whereNull('email_verified_at')->whereNull('banned_at')->count(),
            'banned_users' => User::whereNotNull('banned_at')->count(),
            'users_by_role' => User::withCount('roles')
                ->get()
                ->groupBy('roles.name')
                ->map->count(),
            'recent_users' => User::where('created_at', '>', now()->subDays(30))->count(),
        ];
        
        return response()->json([
            'data' => $stats
        ]);
    }

    /**
     * Get user activity
     */
    public function activity($id): JsonResponse
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        // This would typically come from an activity log table
        $activity = [
            'last_login' => $user->last_login_at ?? 'Never',
            'login_count' => $user->login_count ?? 0,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];

        return response()->json([
            'data' => $activity
        ]);
    }
}
