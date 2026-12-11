<section @if ($rows->count() <= 6) style="page-break-inside: avoid" @endif>
<h2>{{ __('office.report.'.$heading) }}</h2>
<table class="compact">
    <thead><tr>
        <th scope="col">{{ __($heading === 'by_day' ? 'office.report.date' : 'office.fields.experience_id') }}</th>
        @foreach (['offered', 'occupied', 'participants', 'reserved', 'received', 'refunded', 'net'] as $field)
            <th scope="col" class="number">{{ __('office.report.'.$field) }}</th>
        @endforeach
    </tr></thead>
    <tbody>
        @foreach ($rows as $key => $row)
            @php($metrics = $row['totals'] ?? $row)
            <tr>
                <th scope="row">{{ $row['label'] ?? $key }}</th>
                @foreach (['offered', 'occupied', 'participants'] as $field)<td class="number">{{ $number($metrics[$field]) }}</td>@endforeach
                @foreach (['reserved', 'received', 'refunded', 'net'] as $field)
                    <td class="number">
                        @forelse ($metrics['money'] as $currency => $amounts)
                            {{ $money($amounts[$field]) }} {{ $currency }}@unless($loop->last)<br>@endunless
                        @empty
                            -
                        @endforelse
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</section>
