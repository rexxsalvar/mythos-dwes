<?php

namespace App\Services;

use App\Models\Experience;
use App\Models\GameSession;
use App\Models\Location;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Support\Collection;

class MonthlyActivityPdf
{
    public function __construct(private readonly ActivityReportService $activity) {}

    public function data(array $filters): array
    {
        $start = $this->activity->monthlyStart($filters['month']);
        $locationId = $filters['location_id'] ?? null;
        $experienceId = $filters['experience_id'] ?? null;
        $roomId = $filters['room_id'] ?? null;
        $reservationStatus = $filters['reservation_status'] ?? null;
        $generatedAt = now('Europe/Madrid')->toImmutable();

        $sessions = GameSession::with([
            'experience:id,name', 'room:id,name,location_id',
            'reservations' => fn ($query) => $query->when($reservationStatus, fn ($rows) => $rows->where('status', $reservationStatus))->orderBy('id'),
            'reservations.payments' => fn ($query) => $query->where('status', 'settled')->where('paid_at', '<=', $generatedAt->utc()),
        ])->where('starts_at', '>=', $start->utc())->where('starts_at', '<', $start->addMonth()->utc())
            ->when($locationId, fn ($query) => $query->whereHas('room', fn ($room) => $room->where('location_id', $locationId)))
            ->when($experienceId, fn ($query) => $query->where('experience_id', $experienceId))
            ->when($roomId, fn ($query) => $query->where('room_id', $roomId))
            ->orderBy('starts_at')->orderBy('id')->get();

        return [
            'month' => $filters['month'],
            'filters' => [
                'location_id' => $locationId ? Location::find($locationId)?->name : null,
                'experience_id' => $experienceId ? Experience::find($experienceId)?->name : null,
                'room_id' => $roomId ? Room::find($roomId)?->name : null,
                'reservation_status' => $reservationStatus ? __('office.statuses.'.$reservationStatus) : null,
            ],
            'generatedAt' => $generatedAt,
            'sessions' => $sessions,
            'totals' => $this->summarize($sessions),
            'byDay' => $sessions->groupBy(fn (GameSession $session) => $session->starts_at->timezone('Europe/Madrid')->format('d/m/Y'))
                ->map(fn (Collection $rows) => $this->summarize($rows)),
            'byExperience' => $sessions->groupBy('experience_id')->map(fn (Collection $rows) => [
                'label' => $rows->first()->experience->name, 'totals' => $this->summarize($rows),
            ])->sortBy('label'),
        ];
    }

    private function summarize(Collection $sessions): array
    {
        $totals = ['offered' => 0, 'occupied' => 0, 'bookings' => 0, 'participants' => 0, 'money' => []];
        foreach ($sessions as $session) {
            $offered = $session->status !== 'cancelled';
            $totals['offered'] += (int) $offered;
            $totals['occupied'] += (int) ($offered && $session->reservations->contains($this->isFirm(...)));

            foreach ($session->reservations as $reservation) {
                $totals['bookings']++;
                if ($this->isFirm($reservation)) {
                    $totals['participants'] += $reservation->players;
                    $this->addMoney($totals['money'], $reservation->currency, 'reserved', $reservation->total_cents);
                }
                foreach ($reservation->payments as $payment) {
                    $this->addMoney($totals['money'], $payment->currency, $payment->kind === 'refund' ? 'refunded' : 'received', $payment->amount_cents);
                }
            }
        }

        foreach ($totals['money'] as &$currency) {
            $currency['net'] = $currency['received'] - $currency['refunded'];
        }
        ksort($totals['money']);
        $totals['occupancy'] = $totals['offered'] ? $totals['occupied'] / $totals['offered'] * 100 : null;

        return $totals;
    }

    private function isFirm(Reservation $reservation): bool
    {
        return in_array($reservation->status, ['confirmed', 'completed'], true);
    }

    private function addMoney(array &$money, string $currency, string $field, int $cents): void
    {
        $money[$currency] ??= ['reserved' => 0, 'received' => 0, 'refunded' => 0];
        $money[$currency][$field] += $cents;
    }
}
