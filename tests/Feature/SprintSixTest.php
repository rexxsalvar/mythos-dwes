<?php

use App\Livewire\ExperiencesManager;
use App\Livewire\PreparationPanel;
use App\Livewire\RoomsManager;
use App\Models\Experience;
use App\Models\GameSession;
use App\Models\Location;
use App\Models\PaymentTransaction;
use App\Models\PreparationTemplate;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\MonthlyActivityPdf;
use Carbon\CarbonImmutable;
use Database\Seeders\AccessRolesSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(AccessRolesSeeder::class);
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'UTC'));
    $this->admin = User::factory()->create()->assignRole('administrador');
});

test('the experience manager validates, creates, lists, edits and archives through Livewire', function () {
    $this->actingAs($this->admin)->get(route('administration.experiences.index'))->assertOk()
        ->assertSeeLivewire('experiences-manager')->assertSee('wire:submit="save"', false);

    $manager = Livewire::actingAs($this->admin)->test(ExperiencesManager::class)
        ->call('save')->assertHasErrors(['name' => 'required', 'slug' => 'required', 'description' => 'required'])
        ->set('name', 'El Laberinto')->set('slug', 'el-laberinto')->set('description', 'Una partida entre pasadizos.')
        ->set('min_players', 4)->set('max_players', 3)->call('save')->assertHasErrors(['max_players' => 'gte'])
        ->set('max_players', 6)->call('save')->assertHasNoErrors()->assertSee('Experiencia creada.');

    $experience = Experience::where('slug', 'el-laberinto')->sole();
    $manager->assertSee($experience->name)->call('edit', $experience->id)
        ->assertSet('min_players', 4)->set('name', 'El Laberinto de Mythos')->call('save')
        ->assertHasNoErrors()->assertSee('Experiencia guardada.')->assertSee('El Laberinto de Mythos')
        ->call('archive', $experience->id)->assertSee('Experiencia archivada.');
    expect($experience->fresh()->archived_at)->not->toBeNull()->and($experience->fresh()->is_active)->toBeFalse();
});

test('the rooms manager creates installations and preserves booking and installation rules when editing or archiving', function () {
    $experience = Experience::factory()->create();
    $other = Experience::factory()->create();
    $this->actingAs($this->admin)->get(route('administration.rooms.index'))->assertOk()->assertSeeLivewire('rooms-manager');

    $manager = Livewire::actingAs($this->admin)->test(RoomsManager::class)
        ->set('name', 'Sala de prueba')->set('location', 'Murcia')->call('save')->assertHasErrors(['experience_id' => 'required'])
        ->set('experience_id', $experience->id)->call('save')->assertHasNoErrors()->assertSee('Sala creada.');
    $room = Room::where('name', 'Sala de prueba')->sole();
    $install = $room->installations()->sole();

    $manager->call('edit', $room->id)->set('experience_id', $other->id)->call('save')->assertHasErrors('experience_id')
        ->set('experience_id', $experience->id)->set('name', 'Sala actualizada')
        ->call('save')->assertHasNoErrors()->assertSee('Sala guardada.');
    expect($room->fresh()->name)->toBe('Sala actualizada');

    $session = GameSession::factory()->for($room)->create([
        'room_experience_id' => $install->id,
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
    ]);
    $booking = Reservation::factory()->for($session)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    $manager->call('edit', $room->id)->set('capacity', 2)->call('save')->assertHasErrors('capacity')
        ->call('archive', $room->id)->assertHasErrors('catalogue');
    expect($room->fresh()->archived_at)->toBeNull();

    $booking->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    $manager->call('archive', $room->id)->assertHasNoErrors()->assertSee('Sala archivada.');
    expect($room->fresh()->status)->toBe('inactive')->and($room->installations()->count())->toBe(1);
});

test('the Livewire catalogue rejects non-managers on entry and after permissions are revoked', function () {
    $client = User::factory()->create()->assignRole('cliente');
    $this->actingAs($client)->get(route('administration.rooms.index'))->assertForbidden();
    Livewire::actingAs($client)->test(ExperiencesManager::class)->assertForbidden();
    Livewire::actingAs($client)->test(RoomsManager::class)->assertForbidden();

    $manager = Livewire::actingAs($this->admin)->test(RoomsManager::class);
    $this->admin->syncRoles(['cliente']);
    $manager->call('save')->assertForbidden();
});

test('the assigned game master records only the checks in the session template and retains a single current check', function () {
    $master = User::factory()->create()->assignRole('game_master');
    $other = User::factory()->create()->assignRole('game_master');
    $session = GameSession::factory()->create(['game_master_id' => $master->id]);
    $template = PreparationTemplate::factory()->for($session->experience)->create(['is_active' => true]);
    $item = $template->items()->create(['position' => 1, 'label' => 'Revisar el atrezzo', 'is_required' => true]);
    $foreign = PreparationTemplate::factory()->create()->items()->create(['position' => 1, 'label' => 'Comprobación ajena']);

    $this->actingAs($master)->get(route('personal.sesiones.show', $session))->assertOk()
        ->assertSeeLivewire('preparation-panel')->assertSee('Revisar el atrezzo')->assertSee('wire:change=', false);
    Livewire::actingAs($other)->test(PreparationPanel::class, ['sessionId' => $session->id])->assertForbidden();
    Livewire::actingAs($master)->test(PreparationPanel::class, ['sessionId' => $session->id])
        ->call('recordCheck', $foreign->id, true)->assertNotFound();

    Livewire::actingAs($master)->test(PreparationPanel::class, ['sessionId' => $session->id])
        ->call('recordCheck', $item->id, true)->assertHasNoErrors()->assertSee('checked', false)
        ->call('recordCheck', $item->id, false)->assertHasNoErrors();
    $check = $session->preparationChecks()->sole();
    expect($session->fresh()->preparation_template_id)->toBe($template->id)
        ->and($check->checked_by)->toBe($master->id)->and($check->passed)->toBeFalse()
        ->and($check->checked_at)->not->toBeNull();

    $session->update(['status' => 'in_progress']);
    Livewire::actingAs($master)->test(PreparationPanel::class, ['sessionId' => $session->id])
        ->call('recordCheck', $item->id, true)->assertForbidden();
});

test('the interface language is selectable and affects administration, components and validation', function () {
    $adminUrl = route('administration.index');
    $this->actingAs($this->admin)->from($adminUrl)->post(route('interface.locale'), ['locale' => 'en'])
        ->assertRedirect($adminUrl)->assertSessionHas('interface_locale', 'en');
    $this->withSession(['interface_locale' => 'en'])->get($adminUrl)
        ->assertOk()->assertSee('<html lang="en">', false)->assertSee('Manage experiences')->assertSee('Download PDF report');
    $this->get(route('administration.rooms.index'))->assertOk()->assertSee('New room')->assertSee('Save room');
    $this->from($adminUrl)->post(route('interface.locale'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
    $this->from($adminUrl)->post(route('interface.locale'), ['locale' => 'es'])->assertSessionHas('interface_locale', 'es');
    $this->withSession(['interface_locale' => 'es'])->get(route('administration.rooms.index'))->assertOk()->assertSee('Nueva sala');

    app()->setLocale('en');
    Livewire::actingAs($this->admin)->test(ExperiencesManager::class)
        ->call('save')->assertHasErrors('name')->assertSee('The name field is required.');
});

test('a queued receipt from sprint five keeps its snapshot and only authorised users can download the rendered PDF', function () {
    Storage::fake('local');
    $owner = User::factory()->create()->assignRole('cliente');
    $other = User::factory()->create()->assignRole('cliente');
    $reservation = Reservation::factory()->for($owner)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    $document = $reservation->documents()->create([
        'reference' => 'receipt-'.$reservation->reference,
        'kind' => 'reservation_receipt', 'format' => 'pdf', 'status' => 'queued',
        'owner_id' => $owner->id, 'requested_by' => $owner->id, 'locale' => 'en',
        'parameters' => [
            'prepared_at' => now()->subDays(10)->toIso8601String(), 'reference' => $reservation->reference,
            'experience' => 'Cursed Expedition', 'room' => 'Room A', 'starts_at' => now()->toIso8601String(),
            'timezone' => 'Europe/Madrid', 'players' => 3, 'total_cents' => 12500, 'currency' => 'EUR',
        ],
    ]);
    $download = route('cliente.reservas.receipt.download', $reservation);
    $this->actingAs($owner)->get($download)->assertNotFound();
    $this->post(route('cliente.reservas.receipt', $reservation))->assertRedirect();
    $document->refresh();
    expect($document->status)->toBe('ready')->and($document->parameters['total_cents'])->toBe(12500);
    $bytes = Storage::disk('local')->get($document->path);
    expect($bytes)->toStartWith('%PDF-')->and($document->checksum)->toBe(hash('sha256', $bytes));
    $this->get($download)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload('mythos-booking-'.$reservation->id.'.pdf');
    $this->actingAs($other)->get($download)->assertForbidden();
    $this->actingAs($this->admin)->get(route('personal.reservas.receipt.download', $reservation))->assertOk();
});

test('the monthly PDF filters full Madrid days and aggregates multiple payments without duplicating reservations', function () {
    $venue = Location::factory()->create();
    $room = Room::factory()->for($venue, 'venue')->create();
    $booked = GameSession::factory()->for($room)->create(['starts_at' => '2026-11-30 23:00:00', 'ends_at' => '2026-12-01 00:00:00']);
    GameSession::factory()->for($room)->create(['starts_at' => '2026-12-05 11:00:00', 'ends_at' => '2026-12-05 12:00:00']);
    GameSession::factory()->for($room)->create(['starts_at' => '2026-12-06 11:00:00', 'ends_at' => '2026-12-06 12:00:00', 'status' => 'cancelled']);
    GameSession::factory()->for($room)->create(['starts_at' => '2026-12-31 23:00:00', 'ends_at' => '2027-01-01 00:00:00']);
    GameSession::factory()->create(['starts_at' => '2026-12-03 14:00:00', 'ends_at' => '2026-12-03 15:00:00']);
    $reservation = Reservation::factory()->for($booked)->create(['status' => 'confirmed', 'confirmed_at' => now(), 'players' => 4, 'total_cents' => 14200]);
    $payment = PaymentTransaction::factory()->for($reservation)->create(['amount_cents' => 8000, 'paid_at' => now()]);
    PaymentTransaction::factory()->for($reservation)->create(['amount_cents' => 4500, 'paid_at' => now()]);
    PaymentTransaction::factory()->for($reservation)->create(['amount_cents' => 1500, 'paid_at' => now(), 'kind' => 'refund', 'parent_id' => $payment->id]);
    PaymentTransaction::factory()->for($reservation)->create(['amount_cents' => 9000, 'status' => 'pending', 'paid_at' => null]);

    $filters = ['month' => '2026-12', 'location_id' => $venue->id, 'experience_id' => $room->experience_id,
        'room_id' => $room->id, 'reservation_status' => 'confirmed'];
    $data = app(MonthlyActivityPdf::class)->data($filters);
    expect($data['sessions'])->toHaveCount(3)
        ->and($data['totals']['offered'])->toBe(2)->and($data['totals']['occupied'])->toBe(1)
        ->and($data['totals']['occupancy'])->toEqual(50)->and($data['totals']['participants'])->toBe(4)
        ->and($data['totals']['bookings'])->toBe(1)
        ->and($data['totals']['money']['EUR'])->toBe(['reserved' => 14200, 'received' => 12500, 'refunded' => 1500, 'net' => 11000])
        ->and($data['byDay']['01/12/2026']['bookings'])->toBe(1)
        ->and($data['byExperience'][$room->experience_id]['totals']['bookings'])->toBe(1);

    $url = route('administration.reports.monthly.pdf', $filters);
    $this->actingAs(User::factory()->create()->assignRole('cliente'))->get($url)->assertForbidden();
    $pdf = $this->actingAs($this->admin)->get($url)->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')->assertDownload('mythos-actividad-2026-12.pdf');
    expect($pdf->getContent())->toStartWith('%PDF-');
    $this->getJson(route('administration.reports.monthly.pdf', ['month' => '2026-19', 'reservation_status' => 'x']))
        ->assertUnprocessable()->assertJsonValidationErrors(['month', 'reservation_status']);
    $this->withSession(['interface_locale' => 'en'])->get(route('administration.reports.monthly.pdf', ['month' => '2026-01']))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');
});
