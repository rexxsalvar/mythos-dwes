<x-layout title="Registrar incidencia">
    <div class="page-heading"><h1>Registrar incidencia</h1></div>
    <form method="POST" action="{{ route('mantenimiento.incidencias.store') }}" class="panel narrow-panel" novalidate data-submit>
        @csrf
        <div>
            <x-label for="room_id">Sala</x-label>
            @php($selectedRoom = old('room_id'))
            <x-select name="room_id" required>
                <option value="">Selecciona una sala</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected(is_scalar($selectedRoom) && (string) $selectedRoom === (string) $room->id)>{{ $room->name }}</option>
                @endforeach
            </x-select>
        </div>
        <div>
            <x-label for="title">Título</x-label>
            <x-input name="title" maxlength="255" required />
        </div>
        <div>
            <x-label for="description">Descripción</x-label>
            @php($description = old('description'))
            <textarea id="description" name="description" maxlength="3000" rows="5" class="field-control @error('description') field-invalid @enderror" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror required>{{ is_string($description) ? $description : '' }}</textarea>
            @error('description')<p id="description-error" class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <x-label for="severity">Gravedad</x-label>
            <x-select name="severity" required>
                @foreach (__('notices.priorities') as $key => $label)
                    <option value="{{ $key }}" @selected(old('severity', 'low') === $key)>{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        <button class="button" type="submit">Registrar incidencia</button>
        <a class="text-link" href="{{ route('mantenimiento.incidencias.index') }}">Volver a incidencias</a>
    </form>
</x-layout>
