<x-layout title="Detalle de partida">
    <div class="page-heading"><p class="eyebrow">DETALLE DE PARTIDA</p><h1>{{ $session->experience->name }}</h1><p class="muted">{{ $session->room->name }}</p></div>
    <section class="panel narrow-panel"><x-badge :status="$session->status" /><dl class="details"><div><dt>Inicio</dt><dd>{{ $session->starts_at->timezone('Europe/Madrid')->format('d/m/Y H:i') }}</dd></div><div><dt>Fin</dt><dd>{{ $session->ends_at->timezone('Europe/Madrid')->format('d/m/Y H:i') }}</dd></div><div><dt>Game master</dt><dd>{{ $session->gameMaster->name }}</dd></div><div><dt>Idioma de la partida</dt><dd>{{ $session->locale === 'en' ? 'Inglés' : 'Español' }}</dd></div></dl><a class="text-link" href="{{ route('personal.sesiones.index') }}">← Volver a la agenda</a></section>
    <livewire:preparation-panel :session-id="$session->id" />
    @foreach ($errors->all() as $error)<p class="field-error" role="alert">{{ $error }}</p>@endforeach
    @if ($session->result)
        <section class="panel narrow-panel">
            <h2>Resultado</h2>
            <p>{{ $session->result->escaped ? 'El grupo escapó.' : 'El grupo no escapó.' }}</p>
            <p>Tiempo registrado: {{ intdiv($session->result->elapsed_seconds, 60) }} min {{ $session->result->elapsed_seconds % 60 }} s</p>
        </section>
    @elseif ($canRecordResult)
        @can('operate', $session)
            <form method="POST" action="{{ route('personal.sesiones.complete', $session) }}" class="panel narrow-panel" novalidate data-submit>
                @csrf
                <h2>Registrar resultado</h2>
                <div>
                    <x-label for="escaped">¿El grupo escapó?</x-label>
                    <x-select name="escaped" required>
                        <option value="">Selecciona el resultado</option>
                        <option value="1" @selected(old('escaped') === '1')>Sí</option>
                        <option value="0" @selected(old('escaped') === '0')>No</option>
                    </x-select>
                </div>
                <div>
                    <x-label for="elapsed_seconds">Tiempo de juego en segundos</x-label>
                    <x-input name="elapsed_seconds" type="number" min="1" required />
                </div>
                <button class="button" type="submit">Finalizar partida</button>
            </form>
        @endcan
    @endif
    @can('update', $session)
        <p><a href="{{ route('administration.sessions.edit', $session) }}">Editar sesión</a></p>
    @endcan
    @can('delete', $session)
        <form method="POST" action="{{ route('administration.sessions.destroy', $session) }}" data-submit>
            @csrf @method('DELETE')<button class="button" type="submit">Cancelar sesión</button>
        </form>
    @endcan
</x-layout>
