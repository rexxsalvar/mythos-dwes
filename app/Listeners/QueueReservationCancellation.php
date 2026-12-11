<?php

namespace App\Listeners;

use App\Events\ReservationCancelled;
use App\Services\NotificationService;

class QueueReservationCancellation
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(ReservationCancelled $event): void
    {
        $this->notifications->queueReservation($event->reservationId, 'cancellation');
    }
}
