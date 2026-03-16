<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KitchenOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'table_number' => $this->table_number,
            'status' => $this->status,
            'priority' => $this->priority,
            'estimated_time' => $this->estimated_time,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'items' => KitchenOrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}




