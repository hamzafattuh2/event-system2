<?php

use App\Models\User;
use App\Repositories\EventRepository;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'sqlite') {
    exit(2);
}
if ($argv[1] === 'setup') {
    Artisan::call('migrate', ['--force' => true]);
    app(EventRepository::class)->create(['title' => 'Race', 'event_date' => now()->addDay(), 'total_seats' => 10]);
    echo User::factory()->count(50)->create()->map(fn ($u) => $u->createToken('test')->plainTextToken)->toJson();
    exit;
}
if ($argv[1] === 'check') {
    echo json_encode([DB::table('bookings')->count(), DB::table('bookings')->distinct()->count('seat_id'),
        DB::table('seats')->where('is_booked', true)->count(), DB::table('bookings')->where('payment_status', 'success')->count()]);
    exit;
}
echo "ready\n";
flush();
$token = trim(fgets(STDIN));
$request = Request::create('/api/post/bookings', 'POST', ['event_id' => 1], [], [], [
    'HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token,
]);
$response = $kernel->handle($request);
if ($response->getStatusCode() === 500) {
    fwrite(STDERR, substr($response->getContent(), 0, 220));
}
echo $response->getStatusCode();
$kernel->terminate($request,$response);
