<?php

namespace App\Http\Controllers;

use App\Models\Experience;
use App\Models\GameSession;
use App\Models\Incident;
use App\Models\Location;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard', ['user' => $request->user()]);
    }

    public function administration(): View
    {
        return view('administration.index', [
            'counts' => [
                'users' => User::count(), 'reservations' => Reservation::count(),
                'sessions' => GameSession::count(), 'incidents' => Incident::count(),
            ],
            'roles' => Role::withCount('users')->orderBy('name')->get(),
            'rooms' => Room::orderBy('name')->get(['id', 'name']),
            'experiences' => Experience::orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
