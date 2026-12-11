<div>
    <div class="page-heading">
        <h1>{{ __('office.experiences') }}</h1>
        <a class="text-link" href="{{ route('administration.index') }}">{{ __('office.back_admin') }}</a>
    </div>
    @if ($notice)<p class="notice" role="status">{{ __('office.'.$notice) }}</p>@endif
    @error('catalogue')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    <section class="panel">
        <button class="button" type="button" wire:click="startCreate" wire:loading.attr="disabled">{{ __('office.new_experience') }}</button>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('office.fields.name') }}</th><th scope="col">{{ __('office.fields.status') }}</th><th scope="col">{{ __('office.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($experiences as $record)
                        <tr wire:key="experience-{{ $record->id }}">
                            <td>{{ $record->name }}</td>
                            <td>{{ __('office.statuses.'.($record->archived_at ? 'archived' : ($record->is_active ? 'published' : 'inactive'))) }}</td>
                            <td><div class="actions">
                                <button class="button" type="button" wire:click="edit({{ $record->id }})" wire:loading.attr="disabled">{{ __('office.edit') }}</button>
                                @if (!$record->archived_at)
                                    <button class="button" type="button" wire:click="archive({{ $record->id }})" wire:confirm="{{ __('office.confirm_archive', ['name' => $record->name]) }}" wire:loading.attr="disabled">{{ __('office.archive') }}</button>
                                @endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">{{ __('office.no_experiences') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <form class="panel narrow-panel" wire:submit="save" novalidate>
        <h2>{{ __($editingId ? 'office.edit_experience' : 'office.new_experience') }}</h2>
        @foreach (['name', 'slug', 'description', 'duration_minutes', 'min_players', 'max_players'] as $field)
            <div>
                <x-label :for="$field">{{ __('office.fields.'.$field) }}</x-label>
                <x-input :name="$field" :type="in_array($field, ['duration_minutes', 'min_players', 'max_players']) ? 'number' : 'text'" :value="$this->$field" wire:model="{{ $field }}" required />
            </div>
        @endforeach
        <button class="button" type="submit" wire:loading.attr="disabled">{{ __('office.save_experience') }}</button>
    </form>
    <p wire:loading role="status">{{ __('office.working') }}</p>
</div>
