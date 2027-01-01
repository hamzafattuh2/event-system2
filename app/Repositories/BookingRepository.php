<?php

namespace App\Repositories;

use App\Models\Booking;
use App\Models\Seat;

class BookingRepository
{
    // جلب المقعد مع تفعيل القفل (Lock) لمنع التزامن
    public function getSeatForUpdate($eventId, $seatId)
    {
        // PHP 8.3 SQLite starts deferred transactions. Acquire the writer lock before reading.
        if (Seat::resolveConnection()->getDriverName() === 'sqlite') {
            Seat::resolveConnection()->statement('UPDATE seats SET is_booked = is_booked WHERE 0');
        }

        return Seat::when($seatId !== null, fn ($q) => $q->whereKey($seatId))
            ->where('is_booked', false)->orderBy('id')
            ->where('event_id', $eventId)
            ->lockForUpdate()
            ->first();
    }

    // إنشاء سجل الحجز
    public function createBooking(array $data)
    {
        return Booking::create($data);
    }

    // تحديث حالة المقعد
    public function updateSeatStatus(Seat $seat, bool $status)
    {
        return $seat->update(['is_booked' => $status]);
    }
}
