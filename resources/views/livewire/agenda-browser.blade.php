<div>
    <form method="GET" action="{{ route('personal.sesiones.index') }}" wire:submit="applyFilters" class="panel filter-form" novalidate>
        <div>
            <x-label for="from">Desde</x-label>
            <x-date name="from" :value="$filters['from'] ?? ''" wire:model="from" />
        </div>
        <div>
            <x-label for="until">Hasta</x-label>
            <x-date name="until" :value="$filters['until'] ?? ''" wire:model="until" />
        </div>
        <div>
            <x-label for="room_id">Sala</x-label>
            @php($selectedRoom = old('room_id', $filters['room_id'] ?? ''))
            <x-select name="room_id" wire:model="room_id">
                <option value="">Todas las salas</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected(is_scalar($selectedRoom) && (string) $selectedRoom === (string) $room->id)>{{ $room->name }}</option>
                @endforeach
            </x-select>
        </div>
        <div class="actions">
            <button class="button" type="submit" wire:loading.attr="disabled">Filtrar</button>
            <a class="text-link" href="{{ route('personal.sesiones.index') }}" wire:click.prevent="clearFilters">Limpiar</a>
        </div>
    </form>
    <p wire:loading role="status">Actualizando agenda…</p>
    <div class="panel table-wrap" role="region" aria-label="Sesiones de la agenda" tabindex="0">
        <table>
            <caption class="sr-only">Sesiones de la agenda</caption>
            <thead>
                <tr>
                    <th scope="col">Fecha</th><th scope="col">Experiencia</th><th scope="col">Sala</th>
                    <th scope="col">Responsable</th><th scope="col">Estado</th><th scope="col">Detalle</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sessions as $session)
                    <tr wire:key="agenda-session-{{ $session->id }}">
                        <td>{{ $session->starts_at->timezone('Europe/Madrid')->format('d/m/Y H:i') }}</td>
                        <td>{{ $session->experience->name }}</td>
                        <td>{{ $session->room->name }}</td>
                        <td>{{ $session->gameMaster->name }}</td>
                        <td><x-badge :status="$session->status" /></td>
                        <td><a href="{{ route('personal.sesiones.show', $session) }}" aria-label="Ver partida del {{ $session->starts_at->timezone('Europe/Madrid')->format('d/m/Y H:i') }}">Ver partida ↗</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state"><p>No hay partidas para los filtros seleccionados.</p></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($sessions->hasPages())
        <div class="pagination">
            <nav class="actions" aria-label="Paginación de la agenda">
                @if ($sessions->previousPageUrl())
                    <a href="{{ $sessions->previousPageUrl() }}" wire:click.prevent="previousPage">Anterior</a>
                @endif
                <span>Página {{ $sessions->currentPage() }} de {{ $sessions->lastPage() }}</span>
                @if ($sessions->nextPageUrl())
                    <a href="{{ $sessions->nextPageUrl() }}" wire:click.prevent="nextPage">Siguiente</a>
                @endif
            </nav>
        </div>
    @endif
</div>
