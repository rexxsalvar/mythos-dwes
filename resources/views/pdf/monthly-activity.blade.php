@php
    $number = fn (int|float $value, int $decimals = 0) => number_format($value, $decimals, app()->isLocale('es') ? ',' : '.', app()->isLocale('es') ? '.' : ',');
    $money = fn (int $cents) => $number($cents / 100, 2);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('office.admin.report') }}</title>
    @include('pdf.styles')
</head>
<body>
    <header>
        <div class="brand">MYTHOS</div>
        <h1>{{ __('office.admin.report') }}</h1>
        <div>{{ __('office.report.period') }} {{ $month }} · {{ __('office.report.issued') }} {{ $generatedAt->format('d/m/Y H:i') }} · Europe/Madrid</div>
    </header>
    <p class="muted">
        @foreach ($filters as $field => $value)
            {{ __('office.fields.'.$field) }}: {{ $value ?? __('office.admin.all') }}@unless($loop->last) · @endunless
        @endforeach
    </p>
    <p class="muted compact">{{ __('office.report.directives') }}</p>
    <h2>{{ __('office.report.summary') }}</h2>
    <table>
        <thead><tr>
            @foreach (['offered', 'occupied', 'occupancy', 'bookings', 'participants'] as $field)
                <th scope="col" class="number">{{ __('office.report.'.$field) }}</th>
            @endforeach
        </tr></thead>
        <tbody><tr class="total">
            @foreach (['offered', 'occupied', 'occupancy', 'bookings', 'participants'] as $field)
                <td class="number">{{ $field === 'occupancy' ? ($totals[$field] === null ? '-' : $number($totals[$field], 1).' %') : $number($totals[$field]) }}</td>
            @endforeach
        </tr></tbody>
    </table>
    <h2>{{ __('office.report.financial') }}</h2>
    <table>
        <thead><tr>
            <th scope="col">{{ __('office.report.currency') }}</th>
            @foreach (['reserved', 'received', 'refunded', 'net'] as $field)
                <th scope="col" class="number">{{ __('office.report.'.$field) }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @forelse ($totals['money'] as $currency => $amounts)
                <tr class="total"><th scope="row">{{ $currency }}</th>
                    @foreach ($amounts as $cents)<td class="number">{{ $money($cents) }}</td>@endforeach
                </tr>
            @empty
                <tr><td colspan="5">{{ __('office.report.no_amounts') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($sessions->isEmpty())
        <p>{{ __('office.report.empty') }}</p>
    @else
        @include('pdf.activity-subtotals', ['heading' => 'by_day', 'rows' => $byDay])
        @include('pdf.activity-subtotals', ['heading' => 'by_experience', 'rows' => $byExperience])
        <h2>{{ __('office.report.detail') }}</h2>
        <table class="compact" style="table-layout: fixed">
            <thead><tr>
                <th style="width: 14%" scope="col">{{ __('office.report.date') }}</th>
                <th style="width: 25%" scope="col">{{ __('office.fields.experience_id') }} / {{ __('office.fields.room_id') }}</th>
                <th style="width: 11%" scope="col">{{ __('office.report.session') }}</th>
                <th style="width: 11%" scope="col">{{ __('office.fields.reservation_status') }}</th>
                <th style="width: 18%" scope="col">{{ __('office.report.reference') }}</th>
                <th style="width: 9%" scope="col" class="number">{{ __('office.report.participants') }}</th>
                <th style="width: 12%" scope="col" class="number">{{ __('office.report.price') }}</th>
            </tr></thead>
            <tbody>
            @foreach ($sessions as $session)
                @foreach ($session->reservations->isEmpty() ? [null] : $session->reservations as $reservation)
                    <tr>
                        <td>{{ $session->starts_at->timezone('Europe/Madrid')->format('d/m/Y H:i') }}</td>
                        <td>{{ $session->experience->name }} / {{ $session->room->name }}</td>
                        <td>#{{ $session->id }} · {{ __('office.statuses.'.$session->status) }}</td>
                        @if ($reservation)
                            <td>{{ __('office.statuses.'.$reservation->status) }}</td>
                            <td class="reference">{{ $reservation->reference }}</td>
                            <td class="number">{{ $reservation->players }}</td>
                            <td class="number">{{ $money($reservation->total_cents) }} {{ $reservation->currency }}</td>
                        @else
                            <td colspan="4">{{ __('office.report.no_bookings') }}</td>
                        @endif
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
