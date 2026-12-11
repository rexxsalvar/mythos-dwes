<?php

namespace App\Jobs;

use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class SendIncidentAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public readonly int $deliveryId) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping('mythos-notification:'.$this->deliveryId))->shared()->releaseAfter(15)->expireAfter(120)];
    }

    public function handle(NotificationService $notifications): void
    {
        $notifications->sendIncidentAlert($this->deliveryId);
    }
}
