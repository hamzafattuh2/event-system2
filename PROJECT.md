# Evento

## Tickets and wallet

Existing installations run composer install and php artisan migrate once. The migration interprets previous event dates as UTC and converts them to Damascus local time. Admins enter Damascus time, location and ticket_price in whole virtual credits. New and migrated accounts start with 1,000 credits. Older bookings receive a QR without a wallet debit. Update placeholder venues through Edit.

After login, My Bookings displays confirmed tickets. GET /api/my-bookings returns the current user's balance and tickets with SVG QR codes. Each QR encodes Evento followed by a colon and the unique ticket UUID. Keep the ticket private. No check-in service is included.

Checkout sends expected_price to reject changed prices. Under Simulate payment choose Normal checkout, Declined payment or Timeout after debit. Timeout rolls back the debit and seat reservation. Retry with Normal checkout. Free tickets skip payment simulation. Test insufficient funds with a price above the wallet balance. Deleting an event refunds the original wallet debit per booking and removes the tickets. No real money is transferred.

## Run locally

Use PHP 8.3+ with PDO SQLite, Composer dependencies and a Laravel app key. In a fresh checkout run composer install, copy .env.example to .env if missing and run php artisan key:generate if the key is empty. Static assets need no build.

From the project directory run `powershell -File .\demo.ps1`. Open the URL printed by Artisan and register. In another terminal run `powershell -File .\demo.ps1 -AdminEmail your@email.example` with that registered address and reload the page. Only grant this role to trusted operators. The launcher follows .env, currently configured for XAMPP MariaDB on port 3306. Start MySQL and Apache in XAMPP. The previous SQLite file remains a separate snapshot.

For MySQL configure .env, start MySQL with InnoDB, run php artisan migrate and php artisan serve. Use php artisan events:admin EMAIL for the configured database. Disable debug in production. Deleting an event cascades to its bookings.

## phpMyAdmin and demonstration scenarios

The local event_db is already populated. For another installation, create an empty event_db with utf8mb4_unicode_ci at http://localhost/phpmyadmin/, select it and import database/event_db.sql once. Configure Laravel's DB_DATABASE and credentials. This export contains the schema, migration history and ten-seat showcase. Register a new account and use the promotion command above. The export excludes user credentials and active sessions.

| Scenario | Steps | Expected result |
|---|---|---|
| University showcase | Register, sign in, select S1 and confirm mock payment | A transaction reference appears and availability drops from 10 to 9 |
| Two students want S2 | Open separate browser profiles with different accounts, select S2 in both before confirming | One booking succeeds, the other gets HTTP 409. Reopen the seat picker to refresh |
| Training course expands | As admin edit the capacity from 10 to 15 | Five new seats appear and existing reservations remain |
| Capacity reduction | Book S15 then reduce capacity to 10 | Validation rejects removal of a reserved seat |
| Sold-out concert | Create a one-seat event and reserve its seat | The event displays Sold out |
| Payment decline | Set MOCK_PAYMENT_DECLINE=true in .env, clear config cache, restart the server and attempt checkout. Restore false and restart afterward | No new booking is stored and the seat stays available |
| Access control | Request GET /api/admin/bookings with a regular user's bearer token | HTTP 403. An administrator can inspect history |
| Peak traffic | Run node tests/race.mjs | 50 users compete for 10 seats in an isolated SQLite test, leaving the MariaDB data unchanged |

In phpMyAdmin select event_db and run this query after booking to compare counts.

```sql
SELECT e.id, e.title, e.total_seats, SUM(s.is_booked) AS reserved,
       COUNT(b.id) AS bookings, SUM(s.is_booked = 0) AS available
FROM events e JOIN seats s ON s.event_id = e.id
LEFT JOIN bookings b ON b.seat_id = s.id
GROUP BY e.id, e.title, e.total_seats;
```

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