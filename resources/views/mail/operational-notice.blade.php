<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<meta charset="utf-8">
<title>Mythos</title>
<body>
    <h1>{{ __('notices.'.$delivery->purpose.'.subject') }}</h1>
    <p>{{ __('notices.'.$delivery->purpose.'.body') }}</p>
    @if ($delivery->purpose === 'incident')
        <p>{{ $delivery->incident->title }} · {{ $delivery->incident->room->name }}</p>
        <p>{{ __('notices.severity') }}: {{ __('notices.priorities.'.$delivery->incident->severity) }}</p>
        <p>{{ $delivery->incident->description }}</p>
    @else
        @php($session = $delivery->reservation->gameSession)
        <p>{{ $session->experience->name }} · {{ $session->room->name }}</p>
        <p>{{ $session->starts_at->timezone('Europe/Madrid')->format('d/m/Y H:i') }} ({{ __('notices.local_time') }})</p>
        <p>{{ __('notices.reference') }}: {{ $delivery->reservation->reference }}</p>
        @if ($delivery->purpose === 'confirmation')
            <p>{{ __('notices.players') }}: {{ $delivery->reservation->players }}</p>
            <p>{{ __('notices.total') }}: {{ number_format($delivery->reservation->total_cents / 100, 2, app()->isLocale('es') ? ',' : '.', '') }} {{ $delivery->reservation->currency }}</p>
        @elseif ($delivery->purpose === 'result')
            <p>{{ __($session->result->escaped ? 'notices.escaped' : 'notices.did_not_escape') }}</p>
            <p>{{ __('notices.elapsed') }}: {{ intdiv($session->result->elapsed_seconds, 60) }} min {{ $session->result->elapsed_seconds % 60 }} s</p>
        @endif
    @endif
    <p>Mythos</p>
</body>
</html>
