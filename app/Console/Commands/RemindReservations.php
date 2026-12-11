<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class RemindReservations extends Command
{
    protected $signature = 'reservations:remind';

    protected $description = 'Encola recordatorios para reservas confirmadas de las próximas 24 horas';

    public function handle(NotificationService $notifications): int
    {
        $now = now()->toImmutable()->utc();
        $queued = 0;

        $reservations = Reservation::where('status', 'confirmed')
            ->whereHas('gameSession', fn ($session) => $session->where('status', 'scheduled')
                ->where('starts_at', '>', $now)->where('starts_at', '<=', $now->addHours(24)))
            ->lazyById();

        foreach ($reservations as $reservation) {
            $queued += (int) $notifications->queueReservation($reservation->id, 'reminder');
        }

        $this->info('Recordatorios encolados: '.$queued);

        return self::SUCCESS;
    }
}
