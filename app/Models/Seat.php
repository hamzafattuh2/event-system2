<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seat extends Model
{
    
    protected $fillable = ['event_id', 'seat_number', 'is_booked'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function booking()
    {
        return $this->hasOne(Booking::class);
    }
}