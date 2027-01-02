<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Enums\EntryStatus;
use App\Enums\TransportCoverage;
use App\Enums\TransportDirection;
use App\Enums\TransportRequestStatus;
use App\Models\TransportOffer;
use App\Models\TransportRequest;
use App\Models\TransportSelfArrangement;
use App\Models\UserRaceProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Snapshot of who travels how to one event: every racer with an active entry, for both ways.
 */
final class TransportOverview
{
    /** @var array<int, RacerTransport> keyed by race profile id */
    private array $racers = [];

    /** @var list<TransportRequest> approved seats of racers no longer entered */
    private array $seatsWithoutEntry = [];

    /** @var array<int, list<int>> race profile ids by account */
    private array $profileIdsByUser = [];

    public function __construct(private readonly int $sportEventId)
    {
        $this->build();
    }

    /**
     * Racers with an active entry in the event.
     *
     * @return Builder<UserRaceProfile>
     */
    public static function enteredRacers(int $sportEventId): Builder
    {
        return UserRaceProfile::query()
            ->whereHas('userEntries', fn (Builder $query): Builder => $query
                ->where('sport_event_id', '=', $sportEventId)
                ->whereIn('entry_status', EntryStatus::activeValues()));
    }

    public function for(int $raceProfileId): RacerTransport
    {
        return $this->racers[$raceProfileId] ?? new RacerTransport();
    }

    public function isEmpty(): bool
    {
        return $this->racers === [];
    }

    /**
     * @return list<int>
     */
    public function idsNeedingTransport(): array
    {
        return array_keys(array_filter($this->racers, static fn (RacerTransport $racer): bool => $racer->needsTransport()));
    }

    /**
     * Racers sitting in some car for at least a part of the trip.
     *
     * @return list<int>
     */
    public function idsInCar(TransportDirection $direction): array
    {
        return array_keys(array_filter($this->racers, static fn (RacerTransport $racer): bool => $racer->isInCar($direction)));
    }

    /**
     * Number of racers by state for one way.
     *
     * @return array{total: int, seated: int, own: int, pending: int, missing: int}
     */
    public function counts(TransportDirection $way): array
    {
        $counts = ['total' => count($this->racers), 'seated' => 0, 'own' => 0, 'pending' => 0, 'missing' => 0];

        foreach ($this->racers as $racer) {
            $coverage = $way === TransportDirection::Back ? $racer->back : $racer->there;
            $key = match ($coverage) {
                TransportCoverage::Driver, TransportCoverage::Seat => 'seated',
                TransportCoverage::Own => 'own',
                TransportCoverage::Pending => 'pending',
                TransportCoverage::Missing => 'missing',
            };
            $counts[$key]++;
        }

        return $counts;
    }

    /**
     * @return list<TransportRequest>
     */
    public function seatsWithoutEntry(): array
    {
        return $this->seatsWithoutEntry;
    }

    private function build(): void
    {
        foreach (self::enteredRacers($this->sportEventId)->get(['id', 'user_id']) as $profile) {
            $this->racers[$profile->id] = new RacerTransport();
            $this->profileIdsByUser[$profile->user_id][] = $profile->id;
        }

        $offers = TransportOffer::query()
            ->forEvent($this->sportEventId)
            ->with(['user', 'driverRaceProfile', 'requests.user', 'requests.userRaceProfile'])
            ->get();

        // The order matters: a weaker state never overrides a stronger one.
        $this->applyDrivers($offers);
        $this->applyRequests($offers, TransportRequestStatus::Approved, TransportCoverage::Seat);

        $arrangements = TransportSelfArrangement::query()->where('sport_event_id', '=', $this->sportEventId)->get();
        foreach ($arrangements as $arrangement) {
            $this->resolve($arrangement->user_race_profile_id, $arrangement->direction, TransportCoverage::Own);
        }

        $this->applyRequests($offers, TransportRequestStatus::Pending, TransportCoverage::Pending);
    }

    /**
     * @param Collection<int, TransportOffer> $offers
     */
    private function applyDrivers(Collection $offers): void
    {
        foreach ($offers->where('active', true) as $offer) {
            $ownProfileIds = $this->profileIdsByUser[$offer->user_id] ?? [];
            // Without an explicit driver only an account with a single racer is unambiguous.
            $driverId = $offer->driver_race_profile_id ?? (count($ownProfileIds) === 1 ? $ownProfileIds[0] : null);

            if ($driverId !== null) {
                $this->resolve($driverId, $offer->direction, TransportCoverage::Driver);
            }
        }
    }

    /**
     * @param Collection<int, TransportOffer> $offers
     */
    private function applyRequests(Collection $offers, TransportRequestStatus $status, TransportCoverage $coverage): void
    {
        $unnamed = [];

        foreach ($offers as $offer) {
            foreach ($offer->requests->where('status', $status) as $request) {
                if ($request->user_race_profile_id !== null) {
                    $this->resolve($request->user_race_profile_id, $request->direction, $coverage, $offer->driverName());

                    if ($coverage === TransportCoverage::Seat && ! isset($this->racers[$request->user_race_profile_id])) {
                        $request->setRelation('transportOffer', $offer);
                        $this->seatsWithoutEntry[] = $request;
                    }
                } elseif ($request->user_id !== null) {
                    $unnamed[] = [$request, $offer->driverName()];
                }
            }
        }

        foreach ($unnamed as [$request, $driver]) {
            $this->applyUnnamedRequest($request, $coverage, $driver);
        }
    }

    /**
     * Seats requested without naming the racer count only when they are enough for all racers of the
     * account still without transport; otherwise there is no telling whose they are.
     */
    private function applyUnnamedRequest(TransportRequest $request, TransportCoverage $coverage, ?string $driver): void
    {
        foreach ([TransportDirection::There, TransportDirection::Back] as $way) {
            if (! $request->direction->covers($way)) {
                continue;
            }

            $waiting = array_filter(
                $this->profileIdsByUser[$request->user_id] ?? [],
                fn (int $id): bool => ($way === TransportDirection::There ? $this->racers[$id]->there : $this->racers[$id]->back) === TransportCoverage::Missing,
            );

            if (count($waiting) > $request->seats) {
                continue;
            }

            foreach ($waiting as $profileId) {
                $this->resolve($profileId, $way, $coverage, $driver);
            }
        }
    }

    private function resolve(int $raceProfileId, TransportDirection $direction, TransportCoverage $coverage, ?string $driver = null): void
    {
        if (isset($this->racers[$raceProfileId])) {
            $this->racers[$raceProfileId]->resolve($direction, $coverage, $driver);
        }
    }
}
