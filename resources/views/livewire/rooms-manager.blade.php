<div>
    <div class="page-heading">
        <h1>{{ __('office.rooms') }}</h1>
        <a class="text-link" href="{{ route('administration.index') }}">{{ __('office.back_admin') }}</a>
    </div>
    @if ($notice)<p class="notice" role="status">{{ __('office.'.$notice) }}</p>@endif
    @error('catalogue')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    <section class="panel">
        <button class="button" type="button" wire:click="startCreate" wire:loading.attr="disabled">{{ __('office.new_room') }}</button>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('office.fields.name') }}</th><th scope="col">{{ __('office.fields.experience_id') }}</th><th scope="col">{{ __('office.fields.status') }}</th><th scope="col">{{ __('office.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($rooms as $record)
                        <tr wire:key="room-{{ $record->id }}">
                            <td>{{ $record->name }}</td>
                            <td>{{ $record->experience->name }}</td>
                            <td>{{ __('office.statuses.'.($record->archived_at ? 'archived' : $record->status)) }}</td>
                            <td><div class="actions">
                                <button class="button" type="button" wire:click="edit({{ $record->id }})" wire:loading.attr="disabled">{{ __('office.edit') }}</button>
                                @if (!$record->archived_at)
                                    <button class="button" type="button" wire:click="archive({{ $record->id }})" wire:confirm="{{ __('office.confirm_archive', ['name' => $record->name]) }}" wire:loading.attr="disabled">{{ __('office.archive') }}</button>
                                @endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('office.no_rooms') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <form class="panel narrow-panel" wire:submit="save" novalidate>
        <h2>{{ __($editingId ? 'office.edit_room' : 'office.new_room') }}</h2>
        <x-label for="name">{{ __('office.fields.name') }}</x-label>
        <x-input name="name" :value="$name" wire:model="name" required />
        <x-label for="experience_id">{{ __('office.fields.experience_id') }}</x-label>
        <x-select name="experience_id" wire:model="experience_id" required>
            <option value="">{{ __('office.choose_experience') }}</option>
            @foreach ($experiences as $experience)<option value="{{ $experience->id }}" @selected($experience_id == $experience->id)>{{ $experience->name }}</option>@endforeach
        </x-select>
        <x-label for="location">{{ __('office.fields.location') }}</x-label>
        <x-input name="location" :value="$location" wire:model="location" required />
        <x-label for="capacity">{{ __('office.fields.capacity') }}</x-label>
        <x-input name="capacity" type="number" :value="$capacity" wire:model="capacity" min="1" required />
        <x-label for="status">{{ __('office.fields.status') }}</x-label>
        <x-select name="status" wire:model="status">
            @foreach (['operational', 'maintenance', 'inactive'] as $option)<option value="{{ $option }}" @selected($status === $option)>{{ __('office.statuses.'.$option) }}</option>@endforeach
        </x-select>
        <button class="button" type="submit" wire:loading.attr="disabled">{{ __('office.save_room') }}</button>
    </form>
    <p wire:loading role="status">{{ __('office.working') }}</p>
</div>
