<?php

namespace App\Services;

use App\Jobs\SendCustomerEmail;
use App\Jobs\SendIncidentAlert;
use App\Mail\OperationalNotice;
use App\Models\GameResult;
use App\Models\Incident;
use App\Models\NotificationDelivery;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService
{
    public function queueReservation(int $reservationId, string $purpose): bool
    {
        $reservation = Reservation::findOrFail($reservationId);

        return $this->queue('reservation:'.$reservationId.':'.$purpose, [
            'reservation_id' => $reservationId,
            'user_id' => $reservation->user_id,
            'recipient' => $reservation->contact_email ?? $reservation->user->email,
            'locale' => $reservation->locale,
            'purpose' => $purpose,
        ]);
    }

    public function queueResult(int $resultId): bool
    {
        $result = GameResult::with('reservation', 'gameSession')->findOrFail($resultId);

        return $result->reservation?->status === 'completed'
            && $result->gameSession->status === 'completed'
            && $this->queueReservation($result->reservation_id, 'result');
    }

    public function queueIncident(Incident $incident): void
    {
        $assignee = $incident->assignee;
        $recipients = $assignee?->is_active
            ? collect([$assignee])
            : User::where('is_active', true)->whereHas('roles', fn ($roles) => $roles->where('name', 'administrador'))->get();

        foreach ($recipients as $recipient) {
            $this->queue('incident:'.$incident->id.':'.$recipient->id, [
                'incident_id' => $incident->id,
                'user_id' => $recipient->id,
                'recipient' => $recipient->email,
                'locale' => $recipient->preferred_locale,
                'purpose' => 'incident',
            ]);
        }
    }

    private function queue(string $key, array $attributes): bool
    {
        return DB::transaction(function () use ($key, $attributes) {
            $delivery = NotificationDelivery::firstOrCreate(['idempotency_key' => $key], $attributes + [
                'channel' => 'email',
                'status' => 'scheduled',
                'scheduled_for' => now()->utc(),
            ]);

            if ($delivery->wasRecentlyCreated) {
                $job = $delivery->purpose === 'incident' ? SendIncidentAlert::class : SendCustomerEmail::class;
                $job::dispatch($delivery->id)->afterCommit();
            }

            return $delivery->wasRecentlyCreated;
        });
    }

    public function sendCustomerEmail(int $deliveryId): void
    {
        $delivery = NotificationDelivery::with([
            'reservation.gameSession.experience', 'reservation.gameSession.room',
            'reservation.gameSession.result',
        ])->whereNotNull('reservation_id')->findOrFail($deliveryId);

        $reservation = $delivery->reservation;
        $obsolete = match ($delivery->purpose) {
            'confirmation' => $reservation->status === 'cancelled',
            'reminder' => $reservation->status !== 'confirmed'
                || $reservation->gameSession->starts_at->lte(now())
                || $reservation->gameSession->status !== 'scheduled',
            default => false,
        };

        $this->deliver($delivery, $obsolete);
    }

    public function sendIncidentAlert(int $deliveryId): void
    {
        $delivery = NotificationDelivery::with('user', 'incident.room')->where('purpose', 'incident')->findOrFail($deliveryId);
        $recipient = $delivery->user;

        $this->deliver($delivery, ! $recipient?->can('view', $delivery->incident) || $recipient->email !== $delivery->recipient);
    }

    private function deliver(NotificationDelivery $delivery, bool $obsolete): void
    {
        if (in_array($delivery->status, ['sent', 'cancelled'], true)) {
            return;
        }

        if ($obsolete) {
            $delivery->update(['status' => 'cancelled', 'last_error' => null]);

            return;
        }

        $delivery->update(['status' => 'processing', 'attempts' => $delivery->attempts + 1, 'last_error' => null]);

        try {
            Mail::to($delivery->recipient)->locale($delivery->locale)->send(new OperationalNotice($delivery));
        } catch (Throwable $exception) {
            $delivery->update(['status' => 'failed', 'last_error' => 'No se pudo enviar el correo.']);

            throw $exception;
        }

        $delivery->update(['status' => 'sent', 'sent_at' => now()->utc()]);
    }
}
