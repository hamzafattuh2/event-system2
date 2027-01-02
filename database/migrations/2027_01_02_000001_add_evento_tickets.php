<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->unsignedBigInteger('balance')->default(1000));
        Schema::table('events', function (Blueprint $t) {
            $t->string('location')->default('To be announced');
            $t->unsignedInteger('ticket_price')->default(100);
        });
        Schema::table('bookings', function (Blueprint $t) {
            $t->uuid('ticket_code')->nullable()->unique();
            $t->unsignedInteger('amount_paid')->default(0);
        });
        $this->convertDates('UTC', 'Asia/Damascus');
        DB::table('bookings')->where('payment_status', 'success')->eachById(function ($booking) {
            DB::table('bookings')->where('id', $booking->id)->update(['ticket_code' => (string) Str::uuid()]);
        });
    }

    private function convertDates(string $from, string $to): void
    {
        DB::table('events')->eachById(function ($event) use ($from, $to) {
            DB::table('events')->where('id', $event->id)->update([
                'event_date' => CarbonImmutable::parse($event->event_date, $from)->setTimezone($to)->toDateTimeString(),
            ]);
        });
    }

    public function down(): void
    {
        $this->convertDates('Asia/Damascus', 'UTC');
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropUnique(['ticket_code']);
            $t->dropColumn(['ticket_code', 'amount_paid']);
        });
        Schema::table('events', fn (Blueprint $t) => $t->dropColumn(['location', 'ticket_price']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('balance'));
    }
};
