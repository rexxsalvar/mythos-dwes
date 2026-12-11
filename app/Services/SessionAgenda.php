<?php

namespace App\Services;

use App\Models\GameSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class SessionAgenda
{
    public function sessions(User $actor, array $filters): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', GameSession::class);
        $sessions = GameSession::with('experience', 'room', 'gameMaster');

        if (! $actor->can('sessions.view-all')) {
            $sessions->where('game_master_id', $actor->id);
        }

        // Agenda dates use Europe/Madrid; timestamps are stored in UTC.
        if (! empty($filters['from'])) {
            $sessions->where('starts_at', '>=', CarbonImmutable::parse($filters['from'], 'Europe/Madrid')->utc());
        }
        if (! empty($filters['until'])) {
            $sessions->where('starts_at', '<', CarbonImmutable::parse($filters['until'], 'Europe/Madrid')->addDay()->utc());
        }
        if (! empty($filters['room_id'])) {
            $sessions->where('room_id', $filters['room_id']);
        }

        return $sessions->orderBy('starts_at')->orderBy('id')->paginate(10)->appends($filters);
    }
}
