<?php

namespace App\Listeners;

use App\Events\ReservationConfirmed;
use App\Services\NotificationService;

class QueueReservationConfirmation
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(ReservationConfirmed $event): void
    {
        $this->notifications->queueReservation($event->reservationId, 'confirmation');
    }
}
