<?php

namespace App\Services;

use App\Repositories\EventRepository;
use App\DTOs\EventDTO;

class AdminService {
    protected $eventRepo;

    public function __construct(EventRepository $repo) {
        $this->eventRepo = $repo;
    }

    
    public function addNewEvent(EventDTO $data) {
        return $this->eventRepo->create([
            'location'=>$data->location,'ticket_price'=>$data->ticket_price,
            'title' => $data->title,
            'description' => $data->description,
            'event_date' => $data->event_date,
            'total_seats' => $data->total_seats,
        ]);
    }

    
    public function updateEvent($id, array $data) {
        return $this->eventRepo->update($id, $data);
    }

    
    public function deleteEvent($id) {
        return $this->eventRepo->delete($id);
    }
}