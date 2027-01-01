<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Http\Resources\EventResource;
use App\Traits\ApiResponser;

class EventController extends Controller
{
    use ApiResponser;

    
    public function index() {
        $events = Event::withCount(['seats as available_seats' => fn ($q) => $q->where('is_booked', false)])->orderBy('event_date')->get();
        return $this->success(EventResource::collection($events), 'Events retrieved successfully');
    }

    // جلب مقاعد فعالية محددة
    public function showSeats($id) {
        $event = Event::findOrFail($id);
        $seats = $event->seats; 
        return $this->success($seats, 'Seats retrieved successfully');
    }
}