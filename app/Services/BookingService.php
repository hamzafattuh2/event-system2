<?php

namespace App\Services;

use App\Models\Booking;
use App\Repositories\BookingRepository;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(private BookingRepository $repository, private PaymentService $payments) {}

    public function reserveSeat(int $userId, int $eventId, ?int $seatId): Booking
    {
        return DB::transaction(function () use ($userId, $eventId, $seatId) {
            $seat = $this->repository->getSeatForUpdate($eventId, $seatId);
            if (! $seat || $seat->is_booked) {
                throw new \DomainException('Seat unavailable.');
            }

            $this->repository->updateSeatStatus($seat, true);

            return $this->repository->createBooking([
                'user_id' => $userId,
                'event_id' => $eventId,
                'seat_id' => $seat->id,
                'payment_status' => 'success',
                'transaction_id' => $this->payments->processPayment(100),
            ]);
        }, 5);
    }
}
