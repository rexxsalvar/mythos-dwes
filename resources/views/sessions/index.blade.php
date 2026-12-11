<x-layout title="Agenda de partidas">
    <div class="page-heading"><p class="eyebrow">ORGANIZACIÓN DE PARTIDAS</p><h1>Agenda</h1><p class="muted">{{ auth()->user()->can('sessions.view-all') ? 'Consulta las sesiones programadas y su responsable.' : 'Consulta las partidas que tienes asignadas.' }} Fechas y horas de Murcia.</p></div>
    <livewire:agenda-browser :filters="$filters" :initial-sessions="$sessions" />
</x-layout>
