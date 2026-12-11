<?php

namespace App\Livewire;

use App\Http\Requests\RoomRequest;
use App\Models\Experience;
use App\Models\Room;
use App\Services\CatalogService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RoomsManager extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public $name = '';

    public $experience_id = '';

    public $location = '';

    public $capacity = 6;

    public $status = 'operational';

    #[Locked]
    public ?string $notice = null;

    public function mount(?int $roomId = null): void
    {
        if ($roomId !== null) {
            $this->edit($roomId);
        }
    }

    public function edit(int $id): void
    {
        Gate::authorize('create', Room::class);
        $room = Room::findOrFail($id);
        Gate::authorize('update', $room);
        $this->editingId = $room->id;
        $this->fill($room->only('name', 'experience_id', 'location', 'capacity', 'status'));
        $this->notice = null;
        $this->resetValidation();
    }

    public function startCreate(): void
    {
        Gate::authorize('create', Room::class);
        $this->reset('editingId', 'name', 'experience_id', 'location', 'capacity', 'status', 'notice');
        $this->resetValidation();
    }

    public function save(CatalogService $catalog): void
    {
        Gate::authorize('create', Room::class);
        $room = $this->editingId === null ? null : Room::findOrFail($this->editingId);
        $catalog->saveRoom(auth()->user(), $this->validate(RoomRequest::rulesFor($room)), $room);
        $this->startCreate();
        $this->notice = $room ? 'room_saved' : 'room_created';
    }

    public function archive(int $id, CatalogService $catalog): void
    {
        Gate::authorize('create', Room::class);
        $catalog->archive(auth()->user(), Room::whereNull('archived_at')->findOrFail($id));
        $this->startCreate();
        $this->notice = 'room_archived';
    }

    public function render()
    {
        Gate::authorize('create', Room::class);
        $currentExperience = $this->editingId === null ? null : Room::findOrFail($this->editingId)->experience_id;

        return view('livewire.rooms-manager', [
            'rooms' => Room::with('experience:id,name')->orderBy('name')->get(),
            'experiences' => Experience::where(fn ($query) => $query->published()
                ->when($currentExperience !== null, fn ($published) => $published->orWhereKey($currentExperience)))
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
