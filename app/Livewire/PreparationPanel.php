<?php

namespace App\Livewire;

use App\Models\GameSession;
use App\Models\PreparationTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PreparationPanel extends Component
{
    #[Locked]
    public int $sessionId;

    public function mount(int $sessionId): void
    {
        $this->sessionId = $sessionId;
    }

    public function recordCheck(int $itemId, bool $passed): void
    {
        DB::transaction(function () use ($itemId, $passed) {
            $session = $this->session();
            Gate::authorize('operate', $session);
            abort_unless($this->isPreparing($session), 403);

            $template = $this->template($session);
            abort_if($template === null, 404);
            $item = $template->items()->find($itemId);
            abort_if($item === null, 404);
            if ($session->preparation_template_id === null) {
                $session->update(['preparation_template_id' => $template->id]);
            }

            $session->preparationChecks()->updateOrCreate(['preparation_template_item_id' => $item->id], [
                'checked_by' => auth()->id(),
                'label' => $item->label,
                'is_required' => $item->is_required,
                'passed' => $passed,
                'checked_at' => now()->utc(),
            ]);
        });
    }

    public function render()
    {
        $session = $this->session();
        $template = $this->template($session);

        return view('livewire.preparation-panel', [
            'items' => $template?->items()->orderBy('position')->get() ?? collect(),
            'checks' => $session->preparationChecks()->orderByDesc('id')->get(),
            'canCheck' => $this->isPreparing($session) && Gate::allows('operate', $session),
        ]);
    }

    private function session(): GameSession
    {
        $session = GameSession::findOrFail($this->sessionId);
        Gate::authorize('view', $session);

        return $session;
    }

    private function isPreparing(GameSession $session): bool
    {
        return in_array($session->status, ['scheduled', 'preparing'], true) && $session->actual_started_at === null;
    }

    private function template(GameSession $session): ?PreparationTemplate
    {
        if ($session->preparation_template_id !== null || ! $this->isPreparing($session)) {
            return $session->preparationTemplate;
        }

        return $session->experience->preparationTemplates()->where('is_active', true)
            ->orderByDesc('version')->orderByDesc('id')->first();
    }
}
