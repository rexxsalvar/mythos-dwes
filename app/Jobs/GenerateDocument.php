<?php

namespace App\Jobs;

use App\Models\GeneratedDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GenerateDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public readonly int $documentId) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping('mythos-document:'.$this->documentId))->releaseAfter(15)->expireAfter(120)];
    }

    public function handle(): void
    {
        $document = DB::transaction(function () {
            $document = GeneratedDocument::with('reservation.gameSession.experience', 'reservation.gameSession.room')
                ->findOrFail($this->documentId);

            if ($document->kind !== 'reservation_receipt' || $document->status !== 'queued') {
                return null;
            }

            if (isset($document->parameters['prepared_at'])) {
                return $document;
            }

            $reservation = $document->reservation;
            $session = $reservation->gameSession;
            $document->update(['parameters' => ($document->parameters ?? []) + [
                'prepared_at' => now()->utc()->toIso8601String(),
                'generation_requested_at' => now()->utc()->toIso8601String(),
                'reference' => $reservation->reference,
                'experience' => $session->experience->name,
                'room' => $session->room->name,
                'starts_at' => $session->starts_at->utc()->toIso8601String(),
                'timezone' => 'Europe/Madrid',
                'players' => $reservation->players,
                'total_cents' => $reservation->total_cents,
                'currency' => $reservation->currency,
            ]]);

            return $document;
        });

        if ($document === null) {
            return;
        }

        $bytes = Pdf::loadView('pdf.reservation-receipt', ['document' => $document])->setPaper('a4')->output();
        $path = "documents/receipts/{$document->id}.pdf";
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('Could not write the reservation PDF.');
        }

        $document->update([
            'status' => 'ready',
            'disk' => 'local',
            'path' => $path,
            'checksum' => hash('sha256', $bytes),
            'generated_at' => now()->utc(),
            'last_error' => null,
        ]);
    }

    public function failed(): void
    {
        GeneratedDocument::whereKey($this->documentId)
            ->where('status', 'queued')
            ->where('kind', 'reservation_receipt')
            ->update(['status' => 'failed', 'last_error' => 'No se pudo generar el PDF del justificante.']);
    }
}
