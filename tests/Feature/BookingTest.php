<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private function eventData(): array
    {
        return ['title' => 'Conference', 'description' => 'Talks', 'event_date' => now()->addWeek()->toDateTimeString(), 'total_seats' => 2, 'location' => 'Damascus', 'ticket_price' => 100];
    }

    public function test_registration_login_and_permissions(): void
    {
        $this->postJson('/api/post/bookings')->assertUnauthorized();
        $credentials = ['email' => 'test@example.org', 'password' => 'abc12345'];
        $this->postJson('/api/register', $credentials + ['name' => 'Guest', 'password_confirmation' => 'abc12345', 'is_admin' => true])
            ->assertCreated()->assertJsonPath('data.user.is_admin', false);
        $this->assertTrue(Hash::check('abc12345', User::first()->password));
        $token = $this->postJson('/api/login', $credentials)->assertOk()->json('data.access_token');
        $this->withToken($token)->getJson('/api/admin/bookings')->assertForbidden();
        $this->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_wallet_and_ticket_privacy(): void
    {
        $buyer = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($buyer);
        $id = $this->postJson('/api/admin/events', ['ticket_price' => 650] + $this->eventData())->assertCreated()->json('data.id');
        $url = '/api/post/bookings';
        $body = ['event_id' => $id];
        foreach ([['scenario' => 'timeout'], ['scenario' => 'decline'], ['expected_price' => 1]] as $case) {
            $this->postJson($url, $body + $case)->assertConflict();
            $this->assertEquals(1000, $buyer->fresh()->balance);
            $this->assertDatabaseCount('bookings', 0);
        }
        $this->postJson($url, $body)->assertCreated()->assertJsonPath('data.amount_paid', 650);
        $this->postJson($url, $body)->assertConflict();
        $this->putJson('/api/admin/events/'.$id, ['ticket_price' => 0])->assertOk();
        $this->postJson($url, $body)->assertCreated();
        $tickets = $this->getJson('/api/my-bookings')->assertOk()->assertJsonPath('data.balance', 350)->json('data.tickets');
        $this->assertCount(2, $tickets);
        $this->assertNotEquals($tickets[0]['qr'], $tickets[1]['qr']);
        $this->assertStringContainsString('<svg', base64_decode(explode(',', $tickets[0]['qr'])[1]));
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/my-bookings')->assertJsonCount(0, 'data.tickets');
        Sanctum::actingAs($buyer);
        $this->deleteJson('/api/admin/events/'.$id)->assertOk();
        $this->assertEquals(1000, $buyer->fresh()->balance);
    }

    public function test_event_lifecycle_and_booking(): void
    {
        Sanctum::actingAs(User::factory()->create(['is_admin' => true]));
        $id = $this->postJson('/api/admin/events', $this->eventData())->assertCreated()->json('data.id');
        $path = '/api/admin/events/'.$id;
        $this->putJson($path, ['total_seats' => 3])->assertOk();
        $seat = $this->getJson("/api/events/$id/seats")->assertJsonCount(3, 'data')->json('data.2.id');
        $payload = ['event_id' => $id, 'seat_id' => $seat];
        config(['booking.decline' => true]);
        $this->postJson('/api/post/bookings', $payload)->assertConflict();
        $this->assertDatabaseHas('seats', ['id' => $seat, 'is_booked' => false]);
        config(['booking.decline' => false]);
        $this->postJson('/api/post/bookings', $payload)->assertCreated()->assertJsonPath('data.payment_status', 'success');
        $this->postJson('/api/post/bookings', $payload)->assertConflict();
        $this->putJson($path, ['total_seats' => 2])->assertUnprocessable();
        $this->getJson('/api/get/events')->assertHeader('X-Request-ID')->assertJsonPath('data.0.available_seats', 2);
        $this->getJson('/api/admin/bookings')->assertJsonCount(1, 'data');
        $this->deleteJson($path)->assertOk();
        $this->assertDatabaseCount('seats',0);
    }
}
