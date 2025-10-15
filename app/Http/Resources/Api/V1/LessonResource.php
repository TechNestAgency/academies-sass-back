<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonResource extends JsonResource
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
            'academy' => new AcademyResource($this->whenLoaded('academy')),
            'teacher' => new TeacherResource($this->whenLoaded('teacher')),
            'students' => StudentResource::collection($this->whenLoaded('students')),
            'title' => $this->title,
            'description' => $this->description,
            'subject' => $this->subject,
            'duration_minutes' => $this->duration_minutes,
            'price' => $this->price,
            'status' => $this->status,
            'scheduled_at' => $this->scheduled_at,
            'completed_at' => $this->completed_at,
            'notes' => $this->notes,
            'materials' => $this->materials,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}


