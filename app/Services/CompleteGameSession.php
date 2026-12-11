<?php

namespace App\Services;

use App\Events\GameSessionCompleted;
use App\Models\GameResult;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CompleteGameSession
{
    public function record(User $actor, GameSession $session, bool $escaped, int $seconds): GameResult
    {
        return DB::transaction(function () use ($actor, $session, $escaped, $seconds) {
            $session = GameSession::findOrFail($session->id);
            Gate::forUser($actor)->authorize('operate', $session);

            $now = now()->toImmutable()->utc();
            $earliest = $session->actual_started_at ?? $session->starts_at;
            if ($seconds < 1 || $seconds > $earliest->diffInSeconds($now, absolute: false)) {
                throw ValidationException::withMessages(['elapsed_seconds' => 'El tiempo indicado debe caber entre el inicio de la partida y ahora.']);
            }

            $reservation = $session->reservations()->where('status', 'confirmed')->first();
            if ($reservation === null || $session->result()->exists()) {
                throw ValidationException::withMessages(['session' => 'La sesión debe tener una reserva confirmada y carecer de resultado previo.']);
            }

            $result = $session->result()->create([
                'reservation_id' => $reservation->id,
                'recorded_by' => $actor->id,
                'escaped' => $escaped,
                'elapsed_seconds' => $seconds,
            ]);
            $session->update([
                'status' => 'completed',
                'actual_started_at' => $session->actual_started_at ?? $now->subSeconds($seconds),
                'actual_ended_at' => $now,
            ]);
            $reservation->update(['status' => 'completed']);
            $reservation->events()->create([
                'actor_id' => $actor->id,
                'action' => 'completed',
                'occurred_at' => $now,
                'before_values' => ['status' => 'confirmed'],
                'after_values' => ['status' => 'completed'],
            ]);

            GameSessionCompleted::dispatch($result->id);

            return $result;
        });
    }
}
