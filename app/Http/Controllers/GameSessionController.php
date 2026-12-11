<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendaFilterRequest;
use App\Http\Requests\CompleteGameSessionRequest;
use App\Http\Requests\ScheduleSessionRequest;
use App\Models\GameSession;
use App\Models\RoomInstallation;
use App\Models\User;
use App\Services\CompleteGameSession;
use App\Services\ScheduleSession;
use App\Services\SessionAgenda;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GameSessionController extends Controller
{
    public function create()
    {
        Gate::authorize('create', GameSession::class);

        return $this->form(new GameSession);
    }

    public function edit(GameSession $session)
    {
        Gate::authorize('update', $session);

        return $this->form($session);
    }

    private function form(GameSession $session)
    {
        return view('sessions.form', [
            'session' => $session,
            'installations' => RoomInstallation::with('room', 'experience')->get(),
            'masters' => User::role('game_master')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(ScheduleSessionRequest $request, ScheduleSession $service)
    {
        $data = $request->validated();
        $session = $service->create(
            $request->user(), RoomInstallation::findOrFail($data['room_experience_id']),
            User::findOrFail($data['game_master_id']),
            CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['starts_at'], 'Europe/Madrid')->startOfMinute(),
            CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['ends_at'], 'Europe/Madrid')->startOfMinute(),
            $data['locale'],
        );

        return redirect()->route('personal.sesiones.show', $session)->with('status', 'Sesión creada.');
    }

    public function update(ScheduleSessionRequest $request, GameSession $session, ScheduleSession $service)
    {
        $data = $request->validated();
        $service->update(
            $request->user(), $session, RoomInstallation::findOrFail($data['room_experience_id']),
            User::findOrFail($data['game_master_id']),
            CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['starts_at'], 'Europe/Madrid')->startOfMinute(),
            CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['ends_at'], 'Europe/Madrid')->startOfMinute(),
            $data['locale'],
        );

        return redirect()->route('personal.sesiones.show', $session)->with('status', 'Sesión guardada.');
    }

    public function destroy(Request $request, GameSession $session, ScheduleSession $service)
    {
        $service->cancel($request->user(), $session);

        return redirect()->route('personal.sesiones.show', $session)->with('status', 'Sesión cancelada.');
    }

    public function index(AgendaFilterRequest $request, SessionAgenda $agenda): View
    {
        $filters = $request->validated();

        return view('sessions.index', [
            'sessions' => $agenda->sessions($request->user(), $filters),
            'filters' => $filters,
        ]);
    }

    public function show(GameSession $session): View
    {
        Gate::authorize('view', $session);

        return view('sessions.show', [
            'session' => $session->load('experience', 'room', 'gameMaster', 'result'),
            'canRecordResult' => $session->starts_at->isPast() && $session->reservations()->where('status', 'confirmed')->exists(),
        ]);
    }

    public function complete(CompleteGameSessionRequest $request, GameSession $session, CompleteGameSession $results): RedirectResponse
    {
        $results->record($request->user(), $session, $request->boolean('escaped'), $request->integer('elapsed_seconds'));

        return redirect()->route('personal.sesiones.show', $session)->with('status', 'Resultado registrado.');
    }
}
