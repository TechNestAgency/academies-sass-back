<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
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
            'academy_id' => $this->academy_id,
            'user_id' => $this->user_id,
            'teacher_id' => $this->teacher_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'academy' => new AcademyResource($this->whenLoaded('academy')),
            'user' => new UserResource($this->whenLoaded('user')),
            'specialization' => $this->specialization,
            'bio' => $this->bio,
            'qualifications' => $this->qualifications,
            'subjects' => $this->subjects,
            'grade_levels' => $this->grade_levels,
            'teaching_levels' => $this->teaching_levels,
            'hourly_rate' => $this->hourly_rate,
            'currency' => $this->currency,
            'availability' => $this->availability,
            'working_hours' => $this->working_hours,
            'total_lessons_taught' => $this->total_lessons_taught,
            'average_rating' => $this->average_rating,
            'total_rating_count' => $this->total_rating_count,
            'certifications' => $this->certifications,
            'languages' => $this->languages,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}


