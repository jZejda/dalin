<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransportDirection;
use App\Enums\TransportDriverNotice;
use App\Enums\TransportRequestStatus;
use App\Mail\TransportDriverChanged;
use App\Mail\TransportOfferCancelled;
use App\Mail\TransportPassengerRemoved;
use App\Mail\TransportPassengersAdded;
use App\Mail\TransportRequestCancelled;
use App\Mail\TransportRequestCreated;
use App\Mail\TransportRequestDecided;
use App\Models\SportEvent;
use App\Models\TransportOffer;
use App\Models\TransportRequest;
use App\Models\TransportSelfArrangement;
use App\Models\User;
use App\Models\UserRaceProfile;
use App\Services\Transport\TransportOverview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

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

        $this->askDriver($transportRequest, $offer);

        return $transportRequest;
    }

    private function askDriver(TransportRequest $transportRequest, TransportOffer $offer): void
    {
        $driver = $offer->user;
        if ($driver !== null) {
            $this->notify($driver, new TransportRequestCreated(
                $transportRequest,
                $this->signedDecisionUrl($transportRequest, $offer, 'approve'),
                $this->signedDecisionUrl($transportRequest, $offer, 'reject'),
            ));
        }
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

            if ($transportRequest->user_race_profile_id !== null) {
                $this->releaseOwnArrangement($transportRequest->user_race_profile_id, $offer->sport_event_id, $transportRequest->direction);
            }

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
            $this->notify($driver, new TransportRequestCancelled($transportRequest));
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
        return TransportOverview::enteredRacers($sportEventId)
            ->whereKeyNot((new TransportOverview($sportEventId))->idsInCar($direction))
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
                $this->releaseOwnArrangement($raceProfile->id, $offer->sport_event_id, $direction);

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
            $this->notify($driver, new TransportPassengerRemoved($transportRequest, $removedBy->name, $reason, forDriver: true));
        }

        if ($passenger !== null && $passenger->id !== $removedBy->id && $passenger->id !== $driver?->id) {
            $this->notify($passenger, new TransportPassengerRemoved($transportRequest, $removedBy->name, $reason));
        }

        return true;
    }

    /**
     * To be called after an offer was saved: the driver no longer waits for a seat on the same trip,
     * and the people concerned learn about a driver picked by somebody else.
     */
    public function driverSaved(TransportOffer $offer, User $changedBy, ?int $previousUserId = null): void
    {
        // A freshly created offer does not know its database defaults (e.g. active) yet.
        $offer->refresh();
        $driver = $offer->driverRaceProfile;

        if ($driver !== null && $offer->active) {
            $this->cancelSupersededRequests($driver, $offer->sport_event_id, $offer->direction);
            $this->releaseOwnArrangement($driver->id, $offer->sport_event_id, $offer->direction);
        }

        if ($previousUserId === $offer->user_id) {
            return;
        }

        if ($offer->user !== null && $offer->user_id !== $changedBy->id) {
            $this->notify($offer->user, new TransportDriverChanged($offer, $changedBy->name, TransportDriverNotice::Assigned));
        }

        $previous = $previousUserId !== null && $previousUserId !== $changedBy->id ? User::query()->find($previousUserId) : null;
        if ($previous !== null) {
            $this->notify($previous, new TransportDriverChanged($offer, $changedBy->name, TransportDriverNotice::Replaced));
        }

        // A seat requested without naming a racer was for the one who drives now
        $offer->requests()
            ->where('status', '=', TransportRequestStatus::Pending)
            ->where('user_id', '=', $offer->user_id)
            ->whereNull('user_race_profile_id')
            ->get()
            ->each(fn (TransportRequest $own): bool => $own->update(['status' => TransportRequestStatus::Cancelled]));

        // Passengers know the name and the contact of the previous driver
        $passengers = User::query()
            ->whereIn('id', $offer->requests()->where('status', '=', TransportRequestStatus::Approved)->whereNotNull('user_id')->select('user_id'))
            ->whereNotIn('id', array_filter([$offer->user_id, $previousUserId, $changedBy->id]))
            ->get();

        foreach ($passengers as $passenger) {
            $this->notify($passenger, new TransportDriverChanged($offer, $changedBy->name, TransportDriverNotice::Passenger));
        }

        // The links mailed to the previous driver no longer work
        foreach ($offer->requests()->where('status', '=', TransportRequestStatus::Pending)->get() as $pending) {
            $this->askDriver($pending, $offer);
        }
    }

    /**
     * The racer travels on their own, so nobody has to look for a seat for them.
     */
    public function arrangeOwn(SportEvent $sportEvent, UserRaceProfile $raceProfile, TransportDirection $direction): TransportSelfArrangement
    {
        $arrangement = TransportSelfArrangement::query()->firstOrNew([
            'sport_event_id' => $sportEvent->id,
            'user_race_profile_id' => $raceProfile->id,
        ]);

        // Adding the other way keeps the one arranged before.
        $arrangement->direction = $arrangement->exists && $arrangement->direction !== $direction
            ? TransportDirection::Both
            : $direction;
        $arrangement->save();

        return $arrangement;
    }

    public function cancelOwn(SportEvent $sportEvent, UserRaceProfile $raceProfile): void
    {
        TransportSelfArrangement::query()
            ->where('sport_event_id', '=', $sportEvent->id)
            ->where('user_race_profile_id', '=', $raceProfile->id)
            ->delete();
    }

    /**
     * A seat in a car replaces the own transport for the same way; the other way stays arranged.
     */
    private function releaseOwnArrangement(int $raceProfileId, int $sportEventId, TransportDirection $direction): void
    {
        $arrangement = TransportSelfArrangement::query()
            ->where('sport_event_id', '=', $sportEventId)
            ->where('user_race_profile_id', '=', $raceProfileId)
            ->first();

        if ($arrangement === null || ! $arrangement->direction->overlaps($direction)) {
            return;
        }

        if ($direction->covers($arrangement->direction)) {
            $arrangement->delete();

            return;
        }

        $arrangement->update([
            'direction' => $direction === TransportDirection::There ? TransportDirection::Back : TransportDirection::There,
        ]);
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
            $this->notify($driver, new TransportPassengersAdded($added, $addedBy->name, forDriver: true));
        }

        foreach ($added->whereNotNull('user_id')->groupBy('user_id') as $requests) {
            $passenger = $requests->first()?->user;

            if ($passenger !== null && $passenger->id !== $addedBy->id && $passenger->id !== $driver?->id) {
                $this->notify($passenger, new TransportPassengersAdded($requests, $addedBy->name));
            }
        }
    }

    /**
     * Při zrušení/smazání nabídky zruší všechny otevřené žádosti
     * a informuje žadatele e-mailem.
     */
    public function cancelOffer(TransportOffer $offer, ?User $cancelledBy = null): void
    {
        if ($cancelledBy !== null && $offer->user !== null && $offer->user_id !== $cancelledBy->id) {
            $this->notify($offer->user, new TransportDriverChanged($offer, $cancelledBy->name, TransportDriverNotice::OfferCancelled));
        }

        $openRequests = $offer->requests()
            ->whereIn('status', [TransportRequestStatus::Pending->value, TransportRequestStatus::Approved->value])
            ->get();

        foreach ($openRequests as $openRequest) {
            $openRequest->update(['status' => TransportRequestStatus::Cancelled]);

            $requester = $openRequest->user;
            if ($requester !== null) {
                $this->notify($requester, new TransportOfferCancelled($openRequest));
            }
        }
    }

    /**
     * Without a queue worker the mail is sent right away, and one rejected address must neither
     * cost the others their mail nor break the change that has already been saved.
     */
    private function notify(User $recipient, Mailable $mail): void
    {
        try {
            Mail::to($recipient)->queue($mail);
        } catch (Throwable $e) {
            Log::channel('site')->warning('Transport mail failed: '.$e->getMessage(), [
                'user_id' => $recipient->id,
                'mail' => $mail::class,
            ]);
        }
    }

    private function notifyRequester(TransportRequest $transportRequest): void
    {
        $requester = $transportRequest->user;
        if ($requester !== null) {
            $this->notify($requester, new TransportRequestDecided($transportRequest));
        }
    }

    /**
     * Podepsaný link platí do dne konání závodu, nejméně však den
     * a nejdéle 30 dní od vytvoření žádosti.
     */
    private function signedDecisionUrl(TransportRequest $transportRequest, TransportOffer $offer, string $decision): string
    {
        $eventDate = $transportRequest->transportOffer?->sportEvent?->date?->endOfDay();

        $expiresAt = $eventDate ?? Carbon::now()->addDays(14);
        $expiresAt = $expiresAt->min(Carbon::now()->addDays(30))->max(Carbon::now()->addDay());

        return URL::temporarySignedRoute('transport-request.decision', $expiresAt, [
            'transportRequest' => $transportRequest->id,
            'decision' => $decision,
            // Ties the link to its recipient, so that it stops working once somebody else drives
            'driver' => $offer->user_id,
        ]);
    }
}
