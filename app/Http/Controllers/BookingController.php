<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    use ApiResponser;

    public function store(Request $request, BookingService $service)
    {
        $data = $request->validate([
            'event_id' => 'required|integer|min:1',
            'seat_id' => 'sometimes|required|integer|min:1',
        ]);
        try {
            $booking = $service->reserveSeat($request->user()->id, $data['event_id'], $data['seat_id'] ?? null);

            return $this->success($booking, 'Booking confirmed.', 201);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 409);
        }
    }
}
