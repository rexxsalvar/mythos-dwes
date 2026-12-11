<?php

namespace App\Console\Commands;

use App\Models\GameResult;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendSessionResults extends Command
{
    protected $signature = 'sessions:send-results';

    protected $description = 'Encola resultados registrados de partidas finalizadas con reserva completada';

    public function handle(NotificationService $notifications): int
    {
        $queued = 0;
        $results = GameResult::whereHas('gameSession', fn ($session) => $session->where('status', 'completed'))
            ->whereHas('reservation', fn ($reservation) => $reservation->where('status', 'completed'))
            ->lazyById();

        foreach ($results as $result) {
            $queued += (int) $notifications->queueResult($result->id);
        }

        $this->info('Resultados encolados: '.$queued);

        return self::SUCCESS;
    }
}
