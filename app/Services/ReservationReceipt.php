<?php

namespace App\Services;

use App\Events\DocumentRequested;
use App\Models\GeneratedDocument;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReservationReceipt
{
    public function findFor(Reservation $reservation): ?GeneratedDocument
    {
        return $reservation->documents()->where('reference', 'receipt-'.$reservation->reference)
            ->where('kind', 'reservation_receipt')->first();
    }

    public function awaitsUpgrade(GeneratedDocument $document): bool
    {
        return $document->status === 'queued' && isset($document->parameters['prepared_at'])
            && ! isset($document->parameters['generation_requested_at']);
    }

    public function request(User $actor, Reservation $reservation): GeneratedDocument
    {
        return DB::transaction(function () use ($actor, $reservation) {
            $reservation = Reservation::findOrFail($reservation->id);
            Gate::forUser($actor)->authorize('requestReceipt', $reservation);

            $document = $reservation->documents()->firstOrCreate(
                ['reference' => 'receipt-'.$reservation->reference],
                [
                    'kind' => 'reservation_receipt',
                    'format' => 'pdf',
                    'owner_id' => $reservation->user_id,
                    'requested_by' => $actor->id,
                    'locale' => $reservation->locale,
                    'status' => 'queued',
                ],
            );

            $shouldQueue = $document->wasRecentlyCreated || $document->status === 'failed' || $this->awaitsUpgrade($document);
            if ($shouldQueue) {
                if (! $document->wasRecentlyCreated) {
                    $document->update([
                        'status' => 'queued',
                        'last_error' => null,
                        'parameters' => array_replace($document->parameters ?? [], [
                            'generation_requested_at' => now()->utc()->toIso8601String(),
                        ]),
                    ]);
                }
                DocumentRequested::dispatch($document->id);
            }

            return $document;
        });
    }
}
