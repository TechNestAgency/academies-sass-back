<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'country' => $this->country,
            'currency' => $this->currency,
            'date_birth' => $this->date_birth,
            'level' => $this->level,
            'package_number' => $this->package_number,
            'hour_rate' => $this->hour_rate,
            'status' => $this->status,
            'subscription_type' => $this->subscription_type,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}


