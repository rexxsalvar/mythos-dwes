<x-layout title="Incidencias">
    <div class="page-heading"><p class="eyebrow">MANTENIMIENTO</p><h1>Incidencias</h1><p class="muted">{{ auth()->user()->can('incidents.view-all') ? 'Consulta las incidencias registradas.' : 'Consulta las incidencias que tienes asignadas.' }}</p></div>
    @can('create', \App\Models\Incident::class)
        <p><a class="button" href="{{ route('mantenimiento.incidencias.create') }}">Registrar incidencia</a></p>
    @endcan
    <div class="panel table-wrap" role="region" aria-label="Incidencias accesibles" tabindex="0"><table><caption class="sr-only">Incidencias accesibles</caption><thead><tr><th scope="col">Incidencia</th><th scope="col">Sala</th><th scope="col">Gravedad</th><th scope="col">Estado</th><th scope="col">Detalle</th></tr></thead><tbody>
        @forelse($incidents as $incident)<tr><td>{{ $incident->title }}</td><td>{{ $incident->room->name }}</td><td><x-badge :status="$incident->severity" /></td><td><x-badge :status="$incident->status" /></td><td><a href="{{ route('mantenimiento.incidencias.show', $incident) }}">Ver incidencia ↗</a></td></tr>
        @empty<tr><td colspan="5" class="empty-state"><p>No hay incidencias para mostrar.</p></td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $incidents->links() }}</div>
</x-layout>
