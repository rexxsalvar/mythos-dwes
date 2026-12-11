<section class="panel narrow-panel">
    <h2>{{ __('office.preparation') }}</h2>
    @if ($items->isNotEmpty())
        @foreach ($items as $item)
            @php($check = $checks->firstWhere('preparation_template_item_id', $item->id))
            <div wire:key="preparation-item-{{ $item->id }}-{{ (int) ($check?->passed ?? false) }}">
                @if ($canCheck)
                    <x-checkbox :name="'preparation-'.$item->id" :checked="$check?->passed ?? false" wire:change="recordCheck({{ $item->id }}, $event.target.checked)" wire:loading.attr="disabled">
                        {{ $item->label }} {{ $item->is_required ? '('.__('office.required_check').')' : '' }}
                    </x-checkbox>
                @else
                    <p>{{ $item->label }} · {{ __($check?->passed ? 'office.check_passed' : 'office.check_pending') }}</p>
                @endif
            </div>
        @endforeach
        <p wire:loading role="status">{{ __('office.working') }}</p>
    @elseif ($checks->isEmpty())
        <p>{{ __('office.no_preparation') }}</p>
    @endif
    @foreach ($checks->whereNull('preparation_template_item_id') as $check)
        <p>{{ $check->label }} · {{ __($check->passed ? 'office.check_passed' : 'office.check_pending') }}</p>
    @endforeach
</section>
