<?php

namespace App\DTOs;

class EventDTO {
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly string $event_date,
        public readonly int $total_seats
    ) {}

    public static function fromRequest($request): self {
        return new self(
            $request->validated()['title'],
            $request->validated()['description'],
            $request->validated()['event_date'],
            $request->validated()['total_seats']
        );
    }
}