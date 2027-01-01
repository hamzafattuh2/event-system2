<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Repositories\EventRepository;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(EventRepository $events): void
    {
        if (Event::query()->doesntExist()) {
            $events->create([
                'title' => 'Web Engineering Showcase',
                'description' => 'Student projects and live booking demonstrations.',
                'total_seats' => 10,
                'event_date' => now()->addWeek(),
            ]);
        }
    }
}
