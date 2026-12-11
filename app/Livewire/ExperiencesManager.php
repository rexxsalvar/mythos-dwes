<?php

namespace App\Livewire;

use App\Http\Requests\ExperienceRequest;
use App\Models\Experience;
use App\Services\CatalogService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ExperiencesManager extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public $name = '';

    public $slug = '';

    public $description = '';

    public $duration_minutes = 60;

    public $min_players = 2;

    public $max_players = 6;

    #[Locked]
    public ?string $notice = null;

    public function mount(?int $experienceId = null): void
    {
        if ($experienceId !== null) {
            $this->edit($experienceId);
        }
    }

    public function edit(int $id): void
    {
        Gate::authorize('create', Experience::class);
        $experience = Experience::findOrFail($id);
        Gate::authorize('update', $experience);
        $this->editingId = $experience->id;
        $this->fill($experience->only('name', 'slug', 'description', 'duration_minutes', 'min_players', 'max_players'));
        $this->notice = null;
        $this->resetValidation();
    }

    public function startCreate(): void
    {
        Gate::authorize('create', Experience::class);
        $this->reset('editingId', 'name', 'slug', 'description', 'duration_minutes', 'min_players', 'max_players', 'notice');
        $this->resetValidation();
    }

    public function save(CatalogService $catalog): void
    {
        Gate::authorize('create', Experience::class);
        $experience = $this->editingId === null ? null : Experience::findOrFail($this->editingId);
        $data = $this->validate(ExperienceRequest::rulesFor($experience));
        $catalog->saveExperience(auth()->user(), $data, $experience);
        $this->startCreate();
        $this->notice = $experience ? 'experience_saved' : 'experience_created';
    }

    public function archive(int $id, CatalogService $catalog): void
    {
        Gate::authorize('create', Experience::class);
        $catalog->archive(auth()->user(), Experience::whereNull('archived_at')->findOrFail($id));
        $this->startCreate();
        $this->notice = 'experience_archived';
    }

    public function render()
    {
        Gate::authorize('create', Experience::class);

        return view('livewire.experiences-manager', [
            'experiences' => Experience::orderBy('name')->get(['id', 'name', 'archived_at', 'is_active']),
        ]);
    }
}
