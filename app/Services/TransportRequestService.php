<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EntryStatus;
use App\Enums\TransportDirection;
use App\Enums\TransportRequestStatus;
use App\Mail\TransportOfferCancelled;
use App\Mail\TransportPassengerRemoved;
use App\Mail\TransportPassengersAdded;
use App\Mail\TransportRequestCancelled;
use App\Mail\TransportRequestCreated;
use App\Mail\TransportRequestDecided;
use App\Models\TransportOffer;
use App\Models\TransportRequest;
use App\Models\User;
use App\Models\UserRaceProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class TransportRequestService
{
    /**
     * Vytvoří žádost o místo (pending) a pošle řidiči e-mail
     * se schvalovacími linky a poznámkou žadatele.
     */
    public function create(TransportOffer $offer, User $requester, TransportDirection $direction, int $seats, ?string $note = null, ?UserRaceProfile $raceProfile = null): TransportRequest
    {
        $transportRequest = TransportRequest::query()->create([
            'transport_offer_id' => $offer->id,
            'user_id' => $requester->id,
            'user_race_profile_id' => $raceProfile?->id,
            'direction' => $direction,
            'seats' => $seats,
            'note' => filled($note) ? trim($note) : null,
            'status' => TransportRequestStatus::Pending,
        ]);

        $driver = $offer->user;
        if ($driver !== null) {
            Mail::to($driver)->queue(new TransportRequestCreated(
                $transportRequest,
                $this->signedDecisionUrl($transportRequest, 'approve'),
                $this->signedDecisionUrl($transportRequest, 'reject'),
            ));
        }

        return $transportRequest;
    }

    /**
     * Schválí žádost. Kapacita se kontroluje v transakci se zámkem nabídky,
     * při nedostatku míst se žádost zamítne. Vrací true při schválení.
     */
    public function approve(TransportRequest $transportRequest): bool
    {
        if ($transportRequest->isApproved()) {
            return true;
        }

        if (! $transportRequest->isPending()) {
            return false;
        }

        $approved = DB::transaction(function () use ($transportRequest): bool {
            /** @var TransportOffer|null $offer */
            $offer = TransportOffer::query()
                ->lockForUpdate()
                ->find($transportRequest->transport_offer_id);

            if ($offer === null) {
                return false;
            }

            $offer->load('requests');

            if ($offer->freeSeatsFor($transportRequest->direction) < $transportRequest->seats) {
                $transportRequest->update(['status' => TransportRequestStatus::Rejected]);

                return false;
            }

            $transportRequest->update([
                'status' => TransportRequestStatus::Approved,
                'approved_at' => Carbon::now(),
            ]);

            return true;
        });

        $this->notifyRequester($transportRequest->refresh());

        return $approved;
    }

    /**
     * Zamítne čekající žádost a informuje žadatele.
     */
    public function reject(TransportRequest $transportRequest): bool
    {
        if (! $transportRequest->isPending()) {
            return false;
        }

        $transportRequest->update(['status' => TransportRequestStatus::Rejected]);
        $this->notifyRequester($transportRequest);

        return true;
    }

    /**
     * Zruší žádost ze strany žadatele; u schválené žádosti se uvolní
     * místa a řidič dostane e-mail.
     */
    public function cancel(TransportRequest $transportRequest): bool
    {
        if (! $transportRequest->isPending() && ! $transportRequest->isApproved()) {
            return false;
        }

        $wasApproved = $transportRequest->isApproved();
        $transportRequest->update(['status' => TransportRequestStatus::Cancelled]);

        $driver = $transportRequest->transportOffer?->user;
        if ($wasApproved && $driver !== null && $driver->id !== $transportRequest->user_id) {
            Mail::to($driver)->queue(new TransportRequestCancelled($transportRequest));
        }

        return true;
    }

    /**
     * Racers entered in the event who do not have a seat in any car for the given direction yet.
     *
     * @return Builder<UserRaceProfile>
     */
    public function availablePassengers(int $sportEventId, TransportDirection $direction): Builder
    {
        return UserRaceProfile::query()
            ->whereHas('userEntries', fn (Builder $query): Builder => $query
                ->where('sport_event_id', '=', $sportEventId)
                ->whereIn('entry_status', EntryStatus::activeValues()))
            ->whereDoesntHave('transportRequests', fn (Builder $query): Builder => $query
                ->where('status', '=', TransportRequestStatus::Approved->value)
                ->whereIn('direction', $direction->overlappingValues())
                ->whereRelation('transportOffer', 'sport_event_id', '=', $sportEventId))
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    /**
     * Puts racers in the car right away, without approval, and informs the driver and the passengers
     * (each account once, never the person who did it).
     *
     * Returns null and changes nothing when the seats or some of the racers are no longer available.
     *
     * @param array<int, int> $raceProfileIds
     * @return Collection<int, TransportRequest>|null
     */
    public function addPassengers(TransportOffer $offer, array $raceProfileIds, TransportDirection $direction, User $addedBy, ?string $note = null): ?Collection
    {
        $raceProfileIds = array_values(array_unique($raceProfileIds));

        $added = DB::transaction(function () use ($offer, $raceProfileIds, $direction, $addedBy, $note): ?Collection {
            $lockedOffer = $this->lockOfferWithFreeSeats($offer, $direction, count($raceProfileIds));

            if ($lockedOffer === null) {
                return null;
            }

            $raceProfiles = $this->availablePassengers($offer->sport_event_id, $direction)
                ->whereKey($raceProfileIds)
                ->get();

            if ($raceProfiles->isEmpty() || $raceProfiles->count() !== count($raceProfileIds)) {
                return null;
            }

            /** @var Collection<int, TransportRequest> $requests */
            $requests = new Collection();

            foreach ($raceProfiles as $raceProfile) {
                $this->cancelSupersededRequests($raceProfile, $offer->sport_event_id, $direction);

                $requests->push($this->storeApproved($lockedOffer, $direction, 1, $addedBy, $note, $raceProfile));
            }

            return $requests;
        });

        if ($added !== null) {
            $this->notifyAdded($offer, $added, $addedBy);
        }

        return $added;
    }

    /**
     * Holds seats for somebody outside the club list, described by the note.
     * Returns null when there are not enough free seats.
     */
    public function blockSeats(TransportOffer $offer, TransportDirection $direction, int $seats, string $note, User $addedBy): ?TransportRequest
    {
        $blocked = DB::transaction(function () use ($offer, $direction, $seats, $note, $addedBy): ?TransportRequest {
            $lockedOffer = $this->lockOfferWithFreeSeats($offer, $direction, $seats);

            return $lockedOffer !== null
                ? $this->storeApproved($lockedOffer, $direction, $seats, $addedBy, $note)
                : null;
        });

        if ($blocked !== null) {
            $this->notifyAdded($offer, new Collection([$blocked]), $addedBy);
        }

        return $blocked;
    }

    /**
     * Takes an approved passenger (or a blocked seat) out of the car on behalf of the driver or a transport
     * manager; the passenger and the driver are informed, except for the one who did it.
     */
    public function removePassenger(TransportRequest $transportRequest, User $removedBy, ?string $reason = null): bool
    {
        if (! $transportRequest->isApproved()) {
            return false;
        }

        $transportRequest->update(['status' => TransportRequestStatus::Cancelled]);

        $driver = $transportRequest->transportOffer?->user;
        $passenger = $transportRequest->user;
        $reason = filled($reason) ? trim($reason) : null;

        if ($driver !== null && $driver->id !== $removedBy->id) {
            Mail::to($driver)->queue(new TransportPassengerRemoved($transportRequest, $removedBy->name, $reason, forDriver: true));
        }

        if ($passenger !== null && $passenger->id !== $removedBy->id && $passenger->id !== $driver?->id) {
            Mail::to($passenger)->queue(new TransportPassengerRemoved($transportRequest, $removedBy->name, $reason));
        }

        return true;
    }

    /**
     * Locks all offers of the event, so one racer cannot be put in two cars at the same time.
     */
    private function lockOfferWithFreeSeats(TransportOffer $offer, TransportDirection $direction, int $seats): ?TransportOffer
    {
        TransportOffer::query()
            ->forEvent($offer->sport_event_id)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        $lockedOffer = TransportOffer::query()->with('requests')->find($offer->id);

        if ($lockedOffer === null || $seats < 1 || ! $lockedOffer->direction->covers($direction)) {
            return null;
        }

        return $lockedOffer->freeSeatsFor($direction) >= $seats ? $lockedOffer : null;
    }

    private function storeApproved(
        TransportOffer $offer,
        TransportDirection $direction,
        int $seats,
        User $addedBy,
        ?string $note,
        ?UserRaceProfile $raceProfile = null,
    ): TransportRequest {
        return TransportRequest::query()->create([
            'transport_offer_id' => $offer->id,
            'user_id' => $raceProfile?->user_id,
            'user_race_profile_id' => $raceProfile?->id,
            'added_by_user_id' => $addedBy->id,
            'direction' => $direction,
            'seats' => $seats,
            'note' => filled($note) ? trim($note) : null,
            'status' => TransportRequestStatus::Approved,
            'approved_at' => Carbon::now(),
        ]);
    }

    /**
     * A racer who has just got a seat no longer waits for an answer about the same trip.
     */
    private function cancelSupersededRequests(UserRaceProfile $raceProfile, int $sportEventId, TransportDirection $direction): void
    {
        $raceProfile->transportRequests()
            ->pending()
            ->whereRelation('transportOffer', 'sport_event_id', '=', $sportEventId)
            ->get()
            ->filter(fn (TransportRequest $pending): bool => $direction->covers($pending->direction))
            ->each(fn (TransportRequest $pending): bool => $pending->update(['status' => TransportRequestStatus::Cancelled]));
    }

    /**
     * @param Collection<int, TransportRequest> $added
     */
    private function notifyAdded(TransportOffer $offer, Collection $added, User $addedBy): void
    {
        $driver = $offer->user;

        if ($driver !== null && $driver->id !== $addedBy->id) {
            Mail::to($driver)->queue(new TransportPassengersAdded($added, $addedBy->name, forDriver: true));
        }

        foreach ($added->whereNotNull('user_id')->groupBy('user_id') as $requests) {
            $passenger = $requests->first()?->user;

            if ($passenger !== null && $passenger->id !== $addedBy->id && $passenger->id !== $driver?->id) {
                Mail::to($passenger)->queue(new TransportPassengersAdded($requests, $addedBy->name));
            }
        }
    }

    /**
     * Při zrušení/smazání nabídky zruší všechny otevřené žádosti
     * a informuje žadatele e-mailem.
     */
    public function cancelOffer(TransportOffer $offer): void
    {
        $openRequests = $offer->requests()
            ->whereIn('status', [TransportRequestStatus::Pending->value, TransportRequestStatus::Approved->value])
            ->get();

        foreach ($openRequests as $openRequest) {
            $openRequest->update(['status' => TransportRequestStatus::Cancelled]);

            $requester = $openRequest->user;
            if ($requester !== null) {
                Mail::to($requester)->queue(new TransportOfferCancelled($openRequest));
            }
        }
    }

    private function notifyRequester(TransportRequest $transportRequest): void
    {
        $requester = $transportRequest->user;
        if ($requester !== null) {
            Mail::to($requester)->queue(new TransportRequestDecided($transportRequest));
        }
    }

    /**
     * Podepsaný link platí do dne konání závodu, nejméně však den
     * a nejdéle 30 dní od vytvoření žádosti.
     */
    private function signedDecisionUrl(TransportRequest $transportRequest, string $decision): string
    {
        $eventDate = $transportRequest->transportOffer?->sportEvent?->date?->endOfDay();

        $expiresAt = $eventDate ?? Carbon::now()->addDays(14);
        $expiresAt = $expiresAt->min(Carbon::now()->addDays(30))->max(Carbon::now()->addDay());

        return URL::temporarySignedRoute('transport-request.decision', $expiresAt, [
            'transportRequest' => $transportRequest->id,
            'decision' => $decision,
        ]);
    }
}
