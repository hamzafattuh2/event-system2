<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use App\Traits\ApiResponser;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    use ApiResponser;

    public function index(Request $request)
    {
        $tickets = $request->user()->bookings()->where('payment_status', 'success')
            ->with(['seat', 'event'])->latest('id')->get();
        $writer = new Writer(new ImageRenderer(new RendererStyle(232, 4), new SvgImageBackEnd));
        foreach ($tickets as $ticket) {
            $ticket->qr = 'data:image/svg+xml;base64,'.base64_encode($writer->writeString('Evento:'.$ticket->ticket_code));
        }

        return $this->success(['balance' => (int) $request->user()->fresh()->balance, 'tickets' => $tickets]);
    }

    public function store(Request $request, BookingService $service)
    {
        $data = $request->validate([
            'event_id' => 'required|integer|min:1',
            'seat_id' => 'sometimes|required|integer|min:1',
            'expected_price' => 'sometimes|required|integer|min:0',
            'scenario' => 'sometimes|required|in:normal,timeout,decline',
        ]);
        try {
            $booking = $service->reserveSeat($request->user()->id, $data['event_id'], $data['seat_id'] ?? null,
                $data['expected_price'] ?? null, $data['scenario'] ?? 'normal');

            return $this->success($booking, 'Booking confirmed.', 201);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 409);
        }
    }
}
