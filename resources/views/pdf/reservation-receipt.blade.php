@php
    $snapshot = $document->parameters;
    $label = fn (string $key) => __('office.'.$key, [], $document->locale);
    $date = \Carbon\CarbonImmutable::parse($snapshot['starts_at'])->timezone($snapshot['timezone']);
    $price = number_format($snapshot['total_cents'] / 100, 2, $document->locale === 'es' ? ',' : '.', '');
@endphp
<!doctype html>
<html lang="{{ $document->locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ $label('receipt.title') }}</title>
    @include('pdf.styles')
</head>
<body>
    <header>
        <div class="brand">MYTHOS</div>
        <h1>{{ $label('receipt.title') }}</h1>
    </header>
    <h2>{{ $snapshot['experience'] }}</h2>
    <table class="details">
        <tbody>
            <tr><th>{{ $label('report.reference') }}</th><td class="reference">{{ $snapshot['reference'] }}</td></tr>
            <tr><th>{{ $label('fields.room_id') }}</th><td>{{ $snapshot['room'] }}</td></tr>
            <tr><th>{{ $label('report.date') }}</th><td>{{ $date->format('d/m/Y H:i') }} · {{ $snapshot['timezone'] }}</td></tr>
            <tr><th>{{ $label('report.participants') }}</th><td>{{ $snapshot['players'] }}</td></tr>
            <tr class="total"><th>{{ $label('report.price') }}</th><td>{{ $price }} {{ $snapshot['currency'] }}</td></tr>
        </tbody>
    </table>
</body>
</html>
