<?php

namespace App\Jobs;

use App\Services\ReservationService;
use Illuminate\Foundation\Bus\Dispatchable;

class ExpirePendingReservations
{
    use Dispatchable;

    public function handle(ReservationService $service): int
    {
        return $service->expirePending();
    }
}
