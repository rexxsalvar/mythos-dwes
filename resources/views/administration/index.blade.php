<x-layout :title="__('office.nav.administration')">
    <div class="page-heading">
        <p class="eyebrow">{{ __('office.admin.overview') }}</p>
        <h1>{{ __('office.nav.administration') }}</h1>
        <p class="muted">{{ __('office.admin.description') }}</p>
    </div>
    <div class="stats-grid">
        @foreach ($counts as $label => $count)
            <div class="panel stat"><span class="muted">{{ __('office.admin.counts.'.$label) }}</span><strong>{{ $count }}</strong></div>
        @endforeach
    </div>
    <section class="panel">
        <h2>{{ __('office.admin.roles') }}</h2>
        <dl class="details">
            @foreach ($roles as $role)
                <div><dt>{{ __('office.admin.role.'.$role->name) }}</dt><dd>{{ trans_choice('office.admin.accounts', $role->users_count) }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="panel">
        <h2>{{ __('office.admin.catalogue') }}</h2>
        <p><a href="{{ route('administration.experiences.index') }}">{{ __('office.admin.manage_experiences') }}</a></p>
        <p><a href="{{ route('administration.rooms.index') }}">{{ __('office.admin.manage_rooms') }}</a></p>
        <p><a href="{{ route('administration.sessions.create') }}">{{ __('office.admin.schedule_session') }}</a></p>
        <p><a href="{{ route('personal.sesiones.index') }}">{{ __('office.admin.view_schedule') }}</a></p>
    </section>
    <section class="panel">
        <h2>{{ __('office.admin.report') }}</h2>
        <form method="GET" action="{{ route('administration.reports.monthly.pdf') }}" class="narrow-panel" novalidate>
            <x-label for="pdf_month">{{ __('office.fields.month') }}</x-label>
            <x-input name="month" id="pdf_month" type="month" :value="now('Europe/Madrid')->format('Y-m')" required />
            @foreach (['location_id' => $locations, 'experience_id' => $experiences, 'room_id' => $rooms] as $field => $records)
                <x-label :for="'pdf_'.$field">{{ __('office.fields.'.$field) }}</x-label>
                <x-select :name="$field" :id="'pdf_'.$field">
                    <option value="">{{ __('office.admin.all') }}</option>
                    @foreach ($records as $record)
                        <option value="{{ $record->id }}" @selected(old($field) == $record->id)>{{ $record->name }}</option>
                    @endforeach
                </x-select>
            @endforeach
            <x-label for="pdf_reservation_status">{{ __('office.fields.reservation_status') }}</x-label>
            <x-select name="reservation_status" id="pdf_reservation_status">
                <option value="">{{ __('office.admin.all') }}</option>
                @foreach (\App\Http\Requests\MonthlyActivityPdfRequest::RESERVATION_STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('reservation_status') === $status)>{{ __('office.statuses.'.$status) }}</option>
                @endforeach
            </x-select>
            <button class="button" type="submit">{{ __('office.admin.download_pdf') }}</button>
        </form>
    </section>
    <section class="panel">
        <h2>{{ __('office.admin.review') }}</h2>
        @foreach ($errors->get('operations') as $error)<p class="field-error" role="alert">{{ $error }}</p>@endforeach
        <form method="POST" action="{{ route('administration.operations.expire') }}" data-submit>
            @csrf<button class="button" type="submit">{{ __('office.admin.expire') }}</button>
        </form>
        <form method="POST" action="{{ route('administration.operations.review') }}" data-submit>
            @csrf<button class="button" type="submit">{{ __('office.admin.review_affected') }}</button>
        </form>
    </section>
    <section class="panel">
        <h2>{{ __('office.admin.monthly_data') }}</h2>
        <form method="POST" action="{{ route('administration.operations.monthly') }}" class="narrow-panel" novalidate>
            @csrf
            <x-label for="month">{{ __('office.fields.month') }}</x-label>
            <x-input name="month" type="month" :value="now('Europe/Madrid')->format('Y-m')" required />
            <x-label for="room_id">{{ __('office.fields.room_id') }}</x-label>
            <x-select name="room_id">
                <option value="">{{ __('office.admin.all') }}</option>
                @foreach ($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }}</option>@endforeach
            </x-select>
            <button class="button" type="submit">{{ __('office.admin.download_json') }}</button>
        </form>
    </section>
</x-layout>
