<?php

namespace App\Services;

use App\Models\Booking;
use App\Repositories\BookingRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(private BookingRepository $repository, private PaymentService $payments) {}

    public function reserveSeat(int $userId, int $eventId, ?int $seatId, ?int $expectedPrice = null, string $scenario = 'normal'): Booking
    {
        return DB::transaction(function () use ($userId, $eventId, $seatId, $expectedPrice, $scenario) {
            $seat = $this->repository->getSeatForUpdate($eventId, $seatId);
            if (! $seat || $seat->is_booked) {
                throw new \DomainException('Seat unavailable.');
            }

            $event = $seat->event()->sharedLock()->firstOrFail();
            if (now()->gte($event->event_date)) {
                throw new \DomainException('This event has already started.');
            }
            if ($expectedPrice !== null && $expectedPrice !== (int) $event->ticket_price) {
                throw new \DomainException('Price changed. Close checkout and select your seat again.');
            }
            $this->repository->updateSeatStatus($seat, true);

            return $this->repository->createBooking([
                'user_id' => $userId,
                'event_id' => $eventId,
                'seat_id' => $seat->id,
                'payment_status' => 'success',
                'ticket_code' => (string) Str::uuid(),
                'amount_paid' => $event->ticket_price,
                'transaction_id' => $this->payments->processPayment($userId, $event->ticket_price, $scenario),
            ]);
        }, 5);
    }
}
