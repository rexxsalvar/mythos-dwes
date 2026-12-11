<?php

namespace App\Listeners;

use App\Events\IncidentReported;
use App\Jobs\ReviewAffectedReservations;
use App\Models\Incident;
use App\Services\NotificationService;

class HandleIncidentImpact
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(IncidentReported $event): void
    {
        $incident = Incident::findOrFail($event->incidentId);

        if ($incident->severity === 'critical') {
            ReviewAffectedReservations::dispatchSync();
        }

        $this->notifications->queueIncident($incident);
    }
}
