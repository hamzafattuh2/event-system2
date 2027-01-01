# Event booking system

## Run locally

Use PHP 8.3+ with PDO SQLite, Composer dependencies and a Laravel app key. In a fresh checkout run composer install, copy .env.example to .env if missing and run php artisan key:generate if the key is empty. Static assets need no build.

From the project directory run `powershell -File .\demo.ps1`. Open the URL printed by Artisan and register. In another terminal run `powershell -File .\demo.ps1 -AdminEmail your@email.example` with that registered address and reload the page. Only grant this role to trusted operators. The demo uses database/seatbook-demo.sqlite and seeds ten seats when there are no events.

For MySQL configure .env, start MySQL with InnoDB, run php artisan migrate and php artisan serve. Use php artisan events:admin EMAIL for the configured database. Disable debug in production. Deleting an event cascades to its bookings.

## Architecture and ERD

Blade and browser JavaScript call Laravel MVC controllers. Services coordinate business logic, EventDTO transfers validated creation fields, and repositories handle transactional writes via Eloquent. Reads use Eloquent and JSON resources. Authentication uses Sanctum bearer tokens and hashed passwords. Query values use parameter binding. X-Request-ID correlates API responses with route, status, duration and user logs.

```mermaid
erDiagram
    USER ||--o{ BOOKING : makes
    EVENT ||--o{ SEAT : contains
    EVENT ||--o{ BOOKING : receives
    SEAT ||--o| BOOKING : reserves
```

## API and verification

Send Accept and Content-Type application/json. POST /api/register takes name, email, password and password_confirmation. POST /api/login takes email and password. Use data.access_token as a Bearer token.

GET /api/get/events lists events with available counts. GET /api/events/{id}/seats lists seat IDs. POST /api/post/bookings accepts {"event_id":1,"seat_id":1}. Omit seat_id for first available. A successful response returns 201 and a mock reference. Unavailable seats return 409. MOCK_PAYMENT_DECLINE=true simulates failure and rolls back the seat update. Admin routes support POST /api/admin/events, PUT or DELETE /api/admin/events/{id} and GET /api/admin/bookings.

Run php vendor/bin/phpunit and node tests/race.mjs (Node 22+). The latter releases 50 PHP workers with separate users through the Laravel HTTP kernel against one temporary SQLite database. Observed 10 successes and 40 conflicts, with ten distinct seats and ten successful payment records. This exercises the application independently of network and web server capacity. MySQL uses SELECT FOR UPDATE, SQLite serializes writers before selection. The unique booking seat_id is a second safeguard. Counts use one aggregate query and seat creation uses batch inserts. Event and admin history lists are unpaginated and should be paginated for large deployments.

## Team record

The brief requires 3–4 students. Record actual names and contributions before submission. Suggested division:

| Student | Responsibility |
|---|---|
| TBD | Schema, events and seat inventory |
| TBD | Authentication, browser interface and admin |
| TBD | Transactions, payment and race tests |
| Optional fourth | API tracing, verification and report |

For three members divide tracing, verification and reporting among all three.
