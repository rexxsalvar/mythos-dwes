<?php

namespace App\Listeners;

use App\Events\GameSessionCompleted;
use App\Services\NotificationService;

class QueueSessionResult
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(GameSessionCompleted $event): void
    {
        $this->notifications->queueResult($event->resultId);
    }
}
