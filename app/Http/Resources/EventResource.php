<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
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
        'location'=>$this->location,'ticket_price'=>(int)$this->ticket_price,
        'title' => $this->title,
        'description' => $this->description,
        'date' => $this->event_date,
        'available_seats' => $this->available_seats,
        'total_seats' => $this->total_seats, // لمعرفة المقاعد المتاحة
    ];
    }
}