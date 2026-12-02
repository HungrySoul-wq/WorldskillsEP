<?php

namespace App\Http\Resources\Api\V1;

use App\Services\TicketValidityService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $validity = app(TicketValidityService::class)->evaluate($this->resource);

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'description' => $validity['description'],
            'cost' => $this->cost === null ? null : (float) $this->cost,
            'available' => $validity['available'],
        ];
    }
}