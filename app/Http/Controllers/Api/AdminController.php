<?php

namespace App\Http\Controllers\Api;

use App\DTOs\EventDTO;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\AdminService;
use App\Traits\ApiResponser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    use ApiResponser;

    public function __construct(
        protected AdminService $adminService
    ) {}

    public function allBookings(): JsonResponse
    {
        $bookings = Booking::with(['user', 'event', 'seat'])->latest()->get();

        return $this->success($bookings, 'تم جلب سجل الحجوزات بالكامل للمراقبة.');
    }

    public function store(Request $request): JsonResponse
    {
        // التحقق من البيانات (Validation)
        $validated = $request->validate([
            'location' => 'required|string|max:255',
            'ticket_price' => 'required|integer|min:0|max:100000000',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
            'event_date' => 'required|date|after:now',
            'total_seats' => 'required|integer|min:1|max:500',
        ]);

        $eventDto = new EventDTO(
            $validated['title'],
            $validated['description'],
            $validated['event_date'],
            $validated['total_seats'], $validated['location'], $validated['ticket_price']
        );

        $event = $this->adminService->addNewEvent($eventDto);

        return $this->success($event, 'تم إنشاء الفعالية وتوليد المقاعد بنجاح.', 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $event = $this->adminService->updateEvent($id, $request->validate([
            'location' => 'sometimes|required|string|max:255',
            'ticket_price' => 'sometimes|required|integer|min:0|max:100000000',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string|max:10000',
            'event_date' => 'sometimes|required|date|after:now',
            'total_seats' => 'sometimes|required|integer|min:1|max:500',
        ]));

        return $this->success($event, 'تم تحديث بيانات الفعالية بنجاح.');
    }

    public function destroy($id): JsonResponse
    {
        $this->adminService->deleteEvent($id);

        return $this->success(null, 'تم حذف الفعالية وكافة الموارد المرتبطة بها بنجاح.');
    }
}
