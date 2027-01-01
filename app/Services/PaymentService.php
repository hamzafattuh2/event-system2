<?php

namespace App\Services;

use Illuminate\Support\Str;

class PaymentService
{
    public function processPayment(int $amount): string
    {
        if ($amount <= 0 || config('booking.decline')) {
            throw new \DomainException('Mock payment declined.');
        }

        return 'mock-'.Str::uuid();
    }
}
