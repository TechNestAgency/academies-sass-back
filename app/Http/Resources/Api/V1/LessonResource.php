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
            'student_id' => $this->student_id,
            'teacher_id' => $this->teacher_id,
            'academy_id' => $this->academy_id,
            'subject' => $this->subject,
            'start_time' => $this->start_time->toISOString(),
            'end_time' => $this->end_time->toISOString(),
            'duration' => $this->duration,
            'status' => $this->status,
            'content' => $this->content,
            'student_notes' => $this->student_notes,
            'teacher_notes' => $this->teacher_notes,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            
            // Relationships
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student->id,
                    'name' => $this->student->name,
                    'email' => $this->student->email,
                ];
            }),
            'teacher' => $this->whenLoaded('teacher', function () {
                return [
                    'id' => $this->teacher->id,
                    'name' => $this->teacher->name,
                    'email' => $this->teacher->email,
                ];
            }),
            'academy' => $this->whenLoaded('academy', function () {
                return [
                    'id' => $this->academy->id,
                    'name' => $this->academy->name,
                ];
            }),
            
            // Computed attributes
            'duration_hours' => $this->duration / 60,
            'formatted_duration' => $this->getFormattedDuration(),
            'is_completed' => $this->isCompleted(),
            'is_in_progress' => $this->isInProgress(),
            'is_scheduled' => $this->isScheduled(),
            'is_cancelled' => $this->isCancelled(),
        ];
    }
}