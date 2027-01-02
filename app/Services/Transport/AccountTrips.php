<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Enums\SportEventTransportType;
use App\Enums\TransportCoverage;
use App\Enums\TransportDirection;
use App\Enums\TransportRequestStatus;
use App\Models\AppSetting;
use App\Models\SportEvent;
use App\Models\TransportOffer;
use App\Models\TransportRequest;
use App\Models\TransportSelfArrangement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Trips of one account (its own car and the seats of its racers) as people blocks of the pre-race summary.
 *
 * @phpstan-type Trip array{name: string, detail: string, lines: list<array{icon: string, text: string}>}
 */
final readonly class AccountTrips
{
    public function __construct(
        private SportEvent $event,
        private int $userId,
    ) {
    }

    /**
     * Own cars first, then seats, and racers travelling on their own.
     *
     * @return list<Trip>
     */
    public function all(): array
    {
        if (! AppSetting::isTransportModuleEnabled() || $this->event->transport_type === SportEventTransportType::None) {
            return [];
        }

        $offers = TransportOffer::query()
            ->forEvent($this->event->id)
            ->where(fn (Builder $query): Builder => $query
                ->where('user_id', '=', $this->userId)
                ->orWhereHas('requests', fn (Builder $query): Builder => $query->where('user_id', '=', $this->userId)))
            ->with(['user', 'driverRaceProfile', 'vehicle', 'requests.user', 'requests.userRaceProfile'])
            ->orderBy('id')
            ->get();

        return [
            ...$this->drives($offers),
            ...$this->seats($offers),
            ...$this->ownTransport(),
        ];
    }

    /**
     * @param Collection<int, TransportOffer> $offers
     * @return list<Trip>
     */
    private function drives(Collection $offers): array
    {
        $trips = [];

        foreach ($offers->where('active', true)->where('user_id', $this->userId) as $offer) {
            $lines = [
                $this->routeLine($offer, $offer->direction),
                ['icon' => 'car', 'text' => (string) $offer->vehicle?->name],
                ...$this->noteLine('driver_note', $offer->note),
            ];

            foreach ($offer->crew() as $seat) {
                $lines[] = ['icon' => 'user', 'text' => $this->crewText($seat, $offer)];
            }

            if ($offer->crew()->isEmpty()) {
                $lines[] = ['icon' => 'users', 'text' => __('mail/pre-race-summary.transport.nobody')];
            }

            $trips[] = [
                'name' => $offer->driverName(),
                'detail' => __('mail/pre-race-summary.transport.drives'),
                'lines' => $lines,
            ];
        }

        return $trips;
    }

    /**
     * @param Collection<int, TransportOffer> $offers
     * @return list<Trip>
     */
    private function seats(Collection $offers): array
    {
        $trips = [];

        foreach ($offers as $offer) {
            foreach ($offer->requests->where('user_id', $this->userId) as $seat) {
                if (! $seat->isApproved() && ! $seat->isPending()) {
                    continue;
                }

                $trips[] = [
                    'name' => $seat->passengerName(),
                    'detail' => __('mail/pre-race-summary.transport.'.($seat->isApproved() ? 'has_seat' : 'waits')),
                    'lines' => [
                        $this->routeLine($offer, $seat->direction),
                        ['icon' => 'car', 'text' => __('mail/pre-race-summary.transport.driver', [
                            'name' => implode(' · ', array_filter([$offer->driverName(), $offer->vehicle?->name, $offer->user?->email])),
                        ])],
                        ...($seat->isApproved() ? $this->companionsLine($offer, $seat) : []),
                        ...$this->noteLine('driver_note', $offer->note),
                        ...$this->noteLine('seat_note', $seat->note),
                    ],
                ];
            }
        }

        return $trips;
    }

    /**
     * @return list<Trip>
     */
    private function ownTransport(): array
    {
        $arrangements = TransportSelfArrangement::query()
            ->where('sport_event_id', '=', $this->event->id)
            ->whereRelation('userRaceProfile', 'user_id', '=', $this->userId)
            ->with('userRaceProfile')
            ->get();
        $trips = [];

        foreach ($arrangements as $arrangement) {
            $trips[] = [
                'name' => trim($arrangement->userRaceProfile?->first_name.' '.$arrangement->userRaceProfile?->last_name),
                'detail' => TransportCoverage::Own->label(),
                'lines' => [['icon' => 'repeat-2', 'text' => $arrangement->direction->label()]],
            ];
        }

        return $trips;
    }

    /**
     * @return array{icon: string, text: string}
     */
    private function routeLine(TransportOffer $offer, TransportDirection $direction): array
    {
        $places = array_filter([$offer->departure_place, $this->event->place]);

        if ($direction === TransportDirection::Back) {
            $places = array_reverse($places);
        }

        return ['icon' => 'map-pin', 'text' => $direction->label().' · '.implode(' → ', $places)];
    }

    /**
     * What the driver needs to know about one seat: who, which way, how to reach them, and their note.
     */
    private function crewText(TransportRequest $seat, TransportOffer $offer): string
    {
        $name = $seat->isBlockedSeat()
            ? __('transport.blocked_seat').': '.$seat->passengerName()
            : $seat->passengerName();

        return implode(' · ', array_filter([
            $name.($seat->seats > 1 ? ' ('.$seat->seats.'×)' : ''),
            $seat->direction !== $offer->direction ? $seat->direction->label() : null,
            $seat->user?->email,
            $seat->isBlockedSeat() ? null : $seat->note,
        ]));
    }

    /**
     * Names only: notes and contacts of the others are for the driver.
     *
     * @return list<array{icon: string, text: string}>
     */
    private function companionsLine(TransportOffer $offer, TransportRequest $seat): array
    {
        $names = $offer->requests
            ->where('status', TransportRequestStatus::Approved)
            ->filter(fn (TransportRequest $other): bool => $other->id !== $seat->id && $other->direction->overlaps($seat->direction))
            ->map(fn (TransportRequest $other): string => $other->passengerName())
            ->implode(', ');

        return $names === '' ? [] : [['icon' => 'users', 'text' => __('mail/pre-race-summary.transport.companions', ['names' => $names])]];
    }

    /**
     * @return list<array{icon: string, text: string}>
     */
    private function noteLine(string $key, ?string $note): array
    {
        return blank($note) ? [] : [['icon' => 'mail', 'text' => __('mail/pre-race-summary.transport.'.$key, ['note' => $note])]];
    }
}
