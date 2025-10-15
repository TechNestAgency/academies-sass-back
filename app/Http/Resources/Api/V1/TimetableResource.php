<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TimetableResource extends JsonResource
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
            'teacher_id' => $this->teacher_id,
            'student_id' => $this->student_id,
            'room_id' => $this->room_id,
            'lesson_id' => $this->lesson_id,
            'day_of_week' => $this->day_of_week,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'subject' => $this->subject,
            'lesson_type' => $this->lesson_type,
            'event_type' => $this->event_type,
            'max_students' => $this->max_students,
            'notes' => $this->notes,
            'color' => $this->color,
            'is_recurring' => $this->is_recurring,
            'auto_generate_lessons' => $this->auto_generate_lessons,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'is_active' => $this->is_active,
            'teacher' => $this->whenLoaded('teacher', function () {
                return [
                    'id' => $this->teacher->id,
                    'user_id' => $this->teacher->user_id,
                    'full_name' => $this->teacher->full_name,
                    'specialization' => $this->teacher->specialization,
                ];
            }),
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student->id,
                    'full_name' => $this->student->full_name,
                    'email' => $this->student->email,
                ];
            }),
            'room' => $this->whenLoaded('room', function () {
                return [
                    'id' => $this->room->id,
                    'name' => $this->room->name,
                    'code' => $this->room->code,
                    'capacity' => $this->room->capacity,
                    'location' => $this->room->location,
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
