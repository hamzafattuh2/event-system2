<?php

namespace App\Repositories;

use App\Models\Event;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventRepository
{
    public function create(array $data): Event
    {
        return DB::transaction(function () use ($data) {
            $event = Event::create($data);
            $this->appendSeats($event, 1, $event->total_seats);

            return $event;
        });
    }

    private function appendSeats(Event $event, int $start, int $end): void
    {
        $rows = [];
        for ($i = $start; $i <= $end; $i++) {
            $rows[] = ['event_id' => $event->id, 'seat_number' => 'S'.$i,
                'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 200) as $batch) {
            Seat::insert($batch);
        }
    }

    public function update($id, array $data): Event
    {
        return DB::transaction(function () use ($id, $data) {
            $event = Event::lockForUpdate()->findOrFail($id);
            $capacity = $data['total_seats'] ?? $event->total_seats;
            if ($capacity < $event->total_seats) {
                $removed = $event->seats()->latest('id')->limit($event->total_seats - $capacity)->lockForUpdate()->get();
                if ($removed->contains('is_booked', true)) {
                    throw ValidationException::withMessages(['total_seats' => 'Cannot remove reserved seats.']);
                }
                Seat::destroy($removed->modelKeys());
            } elseif ($capacity > $event->total_seats) {
                $this->appendSeats($event, $event->total_seats + 1, $capacity);
            }
            $event->update($data);

            return $event;
        }, 5);
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $event = Event::lockForUpdate()->findOrFail($id);
            foreach ($event->bookings()->where('payment_status', 'success')->orderBy('user_id')->get() as $booking) {
                if ($booking->amount_paid > 0) {
                    User::whereKey($booking->user_id)->increment('balance', $booking->amount_paid);
                }
            }

            return $event->delete();
        }, 5);
    }
}
