<?php

use App\Events\ReservationConfirmed;
use App\Jobs\SendCustomerEmail;
use App\Livewire\AgendaBrowser;
use App\Models\GameResult;
use App\Models\GameSession;
use App\Models\GeneratedDocument;
use App\Models\Incident;
use App\Models\MaintenanceAction;
use App\Models\NotificationDelivery;
use App\Models\Rate;
use App\Models\Reservation;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Database\Seeders\AccessRolesSeeder;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(AccessRolesSeeder::class);
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::parse('2026-11-20 12:00:00', 'UTC'));
    config(['queue.default' => 'database']);
});

function sprintFiveSession(string $start, array $attributes = []): GameSession
{
    $startsAt = CarbonImmutable::parse($start, 'UTC');

    return GameSession::factory()->create($attributes + [
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
        'preparation_minutes' => 30,
    ]);
}

function runSprintFiveJobs(): void
{
    Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0]);
}

function sprintFiveMessages(): Collection
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()->map->getOriginalMessage();
}

test('confirming a booking creates one database job and delivers the saved price in the contact language', function () {
    $session = sprintFiveSession('2026-11-22 12:00:00', ['locale' => 'es']);
    $rate = Rate::factory()->create(['experience_id' => $session->experience_id, 'total_cents' => 9000]);
    $owner = User::factory()->create(['preferred_locale' => 'en'])->assignRole('cliente');
    $staff = User::factory()->create()->assignRole('recepcion');
    $this->actingAs($owner)->post(route('cliente.reservas.store'), ['game_session_id' => $session->id, 'players' => 2])->assertRedirect();
    $reservation = $owner->reservations()->sole();
    $this->assertDatabaseCount('jobs', 0);

    $this->actingAs($staff)->patch(route('personal.reservas.confirm', $reservation))->assertRedirect();
    ReservationConfirmed::dispatch($reservation->id);
    $this->assertDatabaseCount('jobs', 1);
    $this->assertDatabaseCount('notification_deliveries', 1);
    expect(sprintFiveMessages())->toBeEmpty();

    $rate->update(['total_cents' => 10000]);
    runSprintFiveJobs();
    $message = sprintFiveMessages()->sole();
    expect($message->getSubject())->toBe('Your Mythos booking is confirmed')
        ->and($message->getTo()[0]->getAddress())->toBe($owner->email)
        ->and($message->getHtmlBody())->toContain($reservation->reference, '90.00 EUR')
        ->and(NotificationDelivery::sole()->status)->toBe('sent');
    $this->assertDatabaseCount('jobs', 0);

    SendCustomerEmail::dispatch(NotificationDelivery::sole()->id);
    runSprintFiveJobs();
    expect(sprintFiveMessages())->toHaveCount(1);

    $this->actingAs($owner)->delete(route('cliente.reservas.cancel', $reservation))->assertRedirect();
    runSprintFiveJobs();
    expect(sprintFiveMessages()->last()->getSubject())->toBe('Your Mythos booking was cancelled')
        ->and(NotificationDelivery::where('purpose', 'cancellation')->sole()->status)->toBe('sent');
});

test('a rolled back confirmation never queues or delivers a notice', function () {
    $session = sprintFiveSession('2026-11-22 12:00:00');
    Rate::factory()->create(['experience_id' => $session->experience_id]);
    $owner = User::factory()->create()->assignRole('cliente');
    $staff = User::factory()->create()->assignRole('recepcion');
    $this->actingAs($owner)->post(route('cliente.reservas.store'), ['game_session_id' => $session->id, 'players' => 2])->assertRedirect();
    $reservation = $owner->reservations()->sole();

    DB::beginTransaction();
    try {
        $this->actingAs($staff)->patch(route('personal.reservas.confirm', $reservation))->assertRedirect();
        expect($reservation->fresh()->status)->toBe('confirmed');
        $this->assertDatabaseCount('jobs', 0);
    } finally {
        DB::rollBack();
    }

    expect($reservation->fresh()->status)->toBe('pending');
    $this->assertDatabaseCount('notification_deliveries', 0);
    $this->assertDatabaseCount('jobs', 0);
});

test('the reminder command deduplicates eligible bookings and the worker skips stale reminders', function () {
    $near = sprintFiveSession('2026-11-21 11:00:00');
    $obsolete = sprintFiveSession('2026-11-20 13:00:00');
    $far = sprintFiveSession('2026-11-21 13:00:00');
    Reservation::factory()->for($near)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    Reservation::factory()->for($obsolete)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    Reservation::factory()->for($far)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    Reservation::factory()->for(sprintFiveSession('2026-11-20 16:00:00'))->create();

    $this->artisan('reservations:remind')->expectsOutput('Recordatorios encolados: 2')->assertSuccessful();
    $this->artisan('reservations:remind')->expectsOutput('Recordatorios encolados: 0')->assertSuccessful();
    $this->travel(2)->hours();
    runSprintFiveJobs();

    expect(sprintFiveMessages()->sole()->getSubject())->toBe('Tu partida en Mythos es pronto')
        ->and(NotificationDelivery::where('status', 'cancelled')->sole()->reservation->game_session_id)->toBe($obsolete->id)
        ->and(NotificationDelivery::where('status', 'sent')->sole()->reservation->game_session_id)->toBe($near->id);
});

test('a failed attempt remains retryable and the worker records the successful retry', function () {
    $reservation = Reservation::factory()->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    $shouldFail = true;
    Event::listen(MessageSending::class, function () use (&$shouldFail) {
        if ($shouldFail) {
            $shouldFail = false;
            throw new RuntimeException('Temporary test failure');
        }
    });
    ReservationConfirmed::dispatch($reservation->id);

    runSprintFiveJobs();
    expect(NotificationDelivery::sole()->status)->toBe('failed')
        ->and(NotificationDelivery::sole()->attempts)->toBe(1)
        ->and(sprintFiveMessages())->toBeEmpty();
    $this->assertDatabaseCount('jobs', 1);

    $this->travel(31)->seconds();
    runSprintFiveJobs();
    expect(NotificationDelivery::sole()->status)->toBe('sent')
        ->and(NotificationDelivery::sole()->attempts)->toBe(2)
        ->and(NotificationDelivery::sole()->last_error)->toBeNull()
        ->and(sprintFiveMessages())->toHaveCount(1);
});

test('an exhausted email job is listed as failed and an explicit retry sends it only once', function () {
    $reservation = Reservation::factory()->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    $fail = true;
    Event::listen(MessageSending::class, function () use (&$fail) {
        if ($fail) {
            throw new RuntimeException('Simulated mail transport outage');
        }
    });
    ReservationConfirmed::dispatch($reservation->id);

    foreach ([1, 2, 3] as $attempt) {
        runSprintFiveJobs();
        expect(NotificationDelivery::sole()->attempts)->toBe($attempt);
        $this->assertDatabaseCount('failed_jobs', $attempt === 3 ? 1 : 0);
        $this->travel(31)->seconds();
    }

    $delivery = NotificationDelivery::sole();
    expect($delivery->status)->toBe('failed')
        ->and($delivery->last_error)->not->toBeNull()
        ->and($delivery->sent_at)->toBeNull()
        ->and(sprintFiveMessages())->toBeEmpty();
    $this->assertDatabaseCount('jobs', 0);

    $failed = DB::table('failed_jobs')->sole();
    expect($failed->connection)->toBe('database')->and($failed->queue)->toBe('default');
    $this->artisan('queue:failed')->expectsOutputToContain($failed->uuid)->assertSuccessful();

    $fail = false;
    $this->artisan('queue:retry', ['id' => [$failed->uuid]])->assertSuccessful();
    $this->assertDatabaseCount('jobs', 1);
    runSprintFiveJobs();

    $delivery->refresh();
    expect($delivery->status)->toBe('sent')
        ->and($delivery->attempts)->toBe(4)
        ->and($delivery->sent_at)->not->toBeNull()
        ->and($delivery->last_error)->toBeNull()
        ->and(sprintFiveMessages())->toHaveCount(1);
    $this->assertDatabaseCount('failed_jobs', 0);
    $this->assertDatabaseCount('jobs', 0);

    ReservationConfirmed::dispatch($reservation->id);
    SendCustomerEmail::dispatch($delivery->id);
    runSprintFiveJobs();
    expect(NotificationDelivery::count())->toBe(1)
        ->and($delivery->fresh()->attempts)->toBe(4)
        ->and(sprintFiveMessages())->toHaveCount(1);
});

test('a critical incident marks affected bookings and queues a notice for the assigned technician', function () {
    $session = sprintFiveSession('2026-11-22 12:00:00');
    $reservation = Reservation::factory()->for($session)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    $tech = User::factory()->create()->assignRole('mantenimiento');
    $client = User::factory()->create()->assignRole('cliente');
    $payload = ['room_id' => $session->room_id, 'title' => 'Cerradura atascada', 'description' => 'La puerta interior no cierra.', 'severity' => 'critical'];

    $this->actingAs($client)->post(route('mantenimiento.incidencias.store'), $payload)->assertForbidden();
    $this->actingAs($tech)->get(route('mantenimiento.incidencias.create'))->assertOk();
    $this->postJson(route('mantenimiento.incidencias.store'), ['severity' => 'invalid'] + $payload)->assertUnprocessable();
    $this->post(route('mantenimiento.incidencias.store'), $payload)->assertRedirect();
    $incident = Incident::sole();
    expect($incident->assigned_to)->toBe($tech->id)->and($reservation->fresh()->needs_review)->toBeTrue();
    $this->assertDatabaseHas('reservation_incident', ['incident_id' => $incident->id, 'reservation_id' => $reservation->id]);
    $this->assertDatabaseCount('jobs', 1);

    runSprintFiveJobs();
    $message = sprintFiveMessages()->sole();
    expect($message->getTo()[0]->getAddress())->toBe($tech->email)
        ->and($message->getSubject())->toBe('Nueva incidencia de mantenimiento en Mythos')
        ->and($message->getHtmlBody())->toContain($payload['title']);
});

test('only authorised operators can record a valid result and the command recovers unsent results', function () {
    $master = User::factory()->create()->assignRole('game_master');
    $other = User::factory()->create()->assignRole('game_master');
    $session = sprintFiveSession('2026-11-20 11:00:00', ['game_master_id' => $master->id]);
    $reservation = Reservation::factory()->for($session)->create(['status' => 'confirmed', 'confirmed_at' => now()->subDay()]);
    $write = route('personal.sesiones.complete', $session);

    $this->actingAs($other)->post($write, ['escaped' => '1', 'elapsed_seconds' => 1800])->assertForbidden();
    $this->actingAs($master)->postJson($write, ['escaped' => '1', 'elapsed_seconds' => 7200])->assertUnprocessable();
    $this->post($write, ['escaped' => '1', 'elapsed_seconds' => 1830])->assertRedirect(route('personal.sesiones.show', $session));
    $this->post($write, ['escaped' => '1', 'elapsed_seconds' => 1830])->assertForbidden();
    expect($session->fresh()->status)->toBe('completed')
        ->and($reservation->fresh()->status)->toBe('completed')
        ->and($session->result()->sole()->reservation_id)->toBe($reservation->id);

    $legacySession = sprintFiveSession('2026-11-19 10:00:00', ['status' => 'completed']);
    $legacy = Reservation::factory()->for($legacySession)->create(['status' => 'completed', 'confirmed_at' => now()->subDays(2)]);
    GameResult::factory()->for($legacySession)->for($legacy)->create();
    GameResult::factory()->create();
    $this->artisan('sessions:send-results')->expectsOutput('Resultados encolados: 1')->assertSuccessful();
    $this->artisan('sessions:send-results')->expectsOutput('Resultados encolados: 0')->assertSuccessful();

    runSprintFiveJobs();
    expect(sprintFiveMessages()->first()->getSubject())->toBe('Resultado de tu partida en Mythos')
        ->and(sprintFiveMessages()->first()->getHtmlBody())->toContain('30 min 30 s')
        ->and(sprintFiveMessages())->toHaveCount(2);
});

test('the receipt queues an authorised snapshot and generates an idempotent PDF', function () {
    Storage::fake('local');
    $owner = User::factory()->create()->assignRole('cliente');
    $other = User::factory()->create()->assignRole('cliente');
    $reservation = Reservation::factory()->for($owner)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    $write = route('cliente.reservas.receipt', $reservation);
    $this->actingAs($other)->post($write)->assertForbidden();
    $this->actingAs($owner)->post($write)->assertRedirect(route('cliente.reservas.show', $reservation));
    $this->post($write)->assertRedirect();
    $this->assertDatabaseCount('jobs', 1);
    expect(GeneratedDocument::sole()->parameters)->toBeNull();

    runSprintFiveJobs();
    $document = GeneratedDocument::sole();
    expect($document->owner_id)->toBe($owner->id)
        ->and($document->parameters['total_cents'])->toBe($reservation->total_cents)
        ->and($document->parameters['prepared_at'])->not->toBeNull()
        ->and($document->status)->toBe('ready');
    Storage::disk('local')->assertExists($document->path);
    $this->get(route('cliente.reservas.show', $reservation))->assertOk()->assertSee('Descargar justificante PDF');
});

test('an exhausted receipt job can be requested again without replacing its snapshot', function () {
    Storage::fake('local');
    $renderer = Pdf::getFacadeRoot();
    Pdf::shouldReceive('loadView')->with('pdf.reservation-receipt', Mockery::type('array'))->times(3)
        ->andThrow(new RuntimeException('Simulated PDF rendering outage'));

    $owner = User::factory()->create()->assignRole('cliente');
    $reservation = Reservation::factory()->for($owner)->create(['status' => 'confirmed', 'confirmed_at' => now()]);
    $request = route('cliente.reservas.receipt', $reservation);
    $this->actingAs($owner)->post($request)->assertRedirect();
    foreach ([1, 2, 3] as $attempt) {
        runSprintFiveJobs();
        $this->assertDatabaseCount('failed_jobs', $attempt === 3 ? 1 : 0);
        $this->travel(31)->seconds();
    }

    $document = GeneratedDocument::sole();
    $snapshot = $document->parameters;
    expect($document->status)->toBe('failed')->and($document->path)->toBeNull();
    $this->assertDatabaseCount('jobs', 0);
    $this->get(route('cliente.reservas.show', $reservation))->assertOk()->assertSee('Volver a solicitar justificante');
    $this->get(route('cliente.reservas.receipt.download', $reservation))->assertNotFound();

    Pdf::swap($renderer);
    $this->post($request)->assertRedirect();
    $this->post($request)->assertRedirect();
    $this->assertDatabaseCount('jobs', 1);
    runSprintFiveJobs();

    $document->refresh();
    expect($document->status)->toBe('ready')
        ->and($document->parameters['prepared_at'])->toBe($snapshot['prepared_at'])
        ->and($document->parameters['total_cents'])->toBe($snapshot['total_cents'])
        ->and($document->last_error)->toBeNull();
    Storage::disk('local')->assertExists($document->path);
    $this->get(route('cliente.reservas.receipt.download', $reservation))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->assertDatabaseCount('generated_documents', 1);
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 1);
});

test('the maintenance command filters calendar dates, rooms and independent action dates', function () {
    $incident = Incident::factory()->create(['severity' => 'critical', 'status' => 'open', 'resolved_at' => null]);
    $old = Incident::factory()->create(['room_id' => $incident->room_id, 'created_at' => now()->subDay()]);
    MaintenanceAction::factory()->for($old)->create(['performed_at' => '2026-11-20 22:59:59']);
    MaintenanceAction::factory()->for($incident)->create(['performed_at' => '2026-11-20 23:00:00']);
    Incident::factory()->create();
    $arguments = ['from' => '2026-11-20', 'until' => '2026-11-20', '--room' => $incident->room_id];

    expect(Artisan::call('reports:maintenance', $arguments))->toBe(0);
    $summary = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    expect($summary['reported_incidents'])->toBe(1)
        ->and($summary['incidents_by_severity'])->toBe(['critical' => 1])
        ->and($summary['maintenance_actions'])->toBe(1);
    $this->artisan('reports:maintenance', ['until' => '2026-11-19'] + $arguments)->assertExitCode(2);
});

test('Livewire filters the agenda without admitting foreign sessions or invalid intervals', function () {
    $master = User::factory()->create()->assignRole('game_master');
    $assigned = sprintFiveSession('2026-11-20 23:30:00', ['game_master_id' => $master->id]);
    $other = sprintFiveSession('2026-11-20 18:00:00', ['game_master_id' => $master->id]);
    $foreign = sprintFiveSession('2026-11-20 23:59:00');

    $this->actingAs($master)->get(route('personal.sesiones.index'))->assertOk()->assertSeeLivewire('agenda-browser');
    Livewire::actingAs($master)->test(AgendaBrowser::class)
        ->assertSee($other->experience->name)
        ->assertDontSee($foreign->experience->name)
        ->set('from', '2026-11-21')->set('until', '2026-11-20')->call('applyFilters')->assertHasErrors('until')
        ->set('until', '2026-11-21')->set('room_id', (string) $assigned->room_id)->call('applyFilters')
        ->assertHasNoErrors()->assertSee($assigned->experience->name)->assertDontSee($other->experience->name)
        ->call('clearFilters')->assertSee($other->experience->name)->assertDontSee($foreign->experience->name);

    $component = Livewire::actingAs($master)->test(AgendaBrowser::class);
    $master->update(['is_active' => false]);
    $component->call('applyFilters')->assertForbidden();
});

test('the agenda paginates and resets to the first page when filters change', function () {
    $reception = User::factory()->create()->assignRole('recepcion');
    foreach (range(1, 11) as $day) {
        sprintFiveSession(sprintf('2026-11-%02d 10:00:00', $day));
    }

    $this->actingAs($reception)->get(route('personal.sesiones.index', ['page' => 2]))
        ->assertOk()->assertSee('Página 2 de 2')->assertSee('wire:model="from"', false);

    Livewire::actingAs($reception)->test(AgendaBrowser::class)
        ->assertSee('Página 1 de 2')
        ->call('nextPage')->assertSee('Página 2 de 2')
        ->set('from', '2026-11-10')->call('applyFilters')
        ->assertSet('paginators.page', 1)->assertDontSee('Página 2 de 2');
});
