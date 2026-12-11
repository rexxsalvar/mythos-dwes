<?php

namespace App\Livewire;

use App\Http\Requests\AgendaFilterRequest;
use App\Models\GameSession;
use App\Models\Room;
use App\Services\SessionAgenda;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AgendaBrowser extends Component
{
    use WithPagination;

    public $from = '';

    public $until = '';

    public $room_id = '';

    #[Locked]
    public array $filters = [];

    protected ?LengthAwarePaginator $initialSessions = null;

    public function mount(array $filters = [], ?LengthAwarePaginator $initialSessions = null): void
    {
        $this->filters = $filters;
        $this->from = $filters['from'] ?? '';
        $this->until = $filters['until'] ?? '';
        $this->room_id = $filters['room_id'] ?? '';
        $this->initialSessions = $initialSessions;
        $this->getPage();
    }

    public function applyFilters(): void
    {
        Gate::authorize('viewAny', GameSession::class);
        $this->filters = $this->validate(AgendaFilterRequest::filterRules(filled($this->from)));
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        Gate::authorize('viewAny', GameSession::class);
        $this->reset('from', 'until', 'room_id', 'filters');
        $this->resetValidation();
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('viewAny', GameSession::class);

        return view('livewire.agenda-browser', [
            'sessions' => $this->initialSessions ?? app(SessionAgenda::class)->sessions(auth()->user(), $this->filters),
            'rooms' => Room::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
