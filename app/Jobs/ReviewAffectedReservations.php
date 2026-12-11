<?php

namespace App\Jobs;

use App\Services\ReviewAffectedReservationsService;
use Illuminate\Foundation\Bus\Dispatchable;

class ReviewAffectedReservations
{
    use Dispatchable;

    public function handle(ReviewAffectedReservationsService $service): array
    {
        return $service->review();
    }
}
