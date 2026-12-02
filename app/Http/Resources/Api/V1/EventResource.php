<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'date' => $this->date,
            'organizer' => [
                'id' => (int) $this->organizer->id,
                'name' => $this->organizer->name,
                'slug' => $this->organizer->slug,
            ],
        ];
    }
}
