<?php

namespace App\DTOs;

final readonly class EventDTO
{
    public function __construct(
        public string $title,
        public string $description,
        public string $event_date,
        public int $total_seats,
        public string $location,
        public int $ticket_price,
    ) {}
}
