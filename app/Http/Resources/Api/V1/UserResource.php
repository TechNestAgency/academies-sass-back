<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->getPrimaryRole(),
            'avatar' => $this->avatar ? Storage::disk('public')->url($this->avatar) : null,
            'email_verified_at' => $this->email_verified_at,
            'banned_at' => $this->banned_at,
            'status' => $this->getStatus(),
            'roles' => $this->whenLoaded('roles', function () {
                return $this->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'display_name' => $role->display_name ?? $role->name,
                    ];
                });
            }),
            'academies' => $this->whenLoaded('academies', function () {
                return $this->academies->map(function ($academy) {
                    return [
                        'id' => $academy->id,
                        'name' => $academy->name,
                        'slug' => $academy->slug,
                        'is_owner' => $academy->owner_id === $this->id,
                    ];
                });
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Get user status
     */
    private function getStatus(): string
    {
        if ($this->banned_at) {
            return 'banned';
        }
        
        if ($this->email_verified_at) {
            return 'active';
        }
        
        return 'inactive';
    }

    /**
     * Get the primary role of the user
     */
    private function getPrimaryRole(): string
    {
        $role = $this->roles->first();
        $roleName = $role ? $role->name : 'student';
        
        // Debug logging
        \Log::info('UserResource getPrimaryRole', [
            'user_id' => $this->id,
            'user_email' => $this->email,
            'roles_count' => $this->roles->count(),
            'role_names' => $this->roles->pluck('name')->toArray(),
            'primary_role' => $roleName
        ]);
        
        return $roleName;
    }
}