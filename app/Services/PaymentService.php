<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class PaymentService
{
    // Called inside the reservation transaction. A thrown exception reverses the debit.
    public function processPayment(int $userId, int $amount, string $scenario): string
    {
        $wallet = User::lockForUpdate()->findOrFail($userId);
        if ($amount > $wallet->balance) {
            throw new \DomainException('Insufficient credits. Your balance is '.$wallet->balance.'.');
        }
        if ($amount > 0) {
            if (config('booking.decline') || $scenario === 'decline') {
                throw new \DomainException('Payment declined. No credits were taken.');
            }
            $wallet->decrement('balance', $amount);
            if ($scenario === 'timeout') {
                throw new \DomainException('Payment timed out. Debit reversed. Please retry.');
            }
        }

        return 'mock-'.Str::uuid();
    }
}
