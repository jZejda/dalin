<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransportDirection;
use App\Enums\TransportRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * App\Models\TransportOffer
 *
 * @property int $id
 * @property int $sport_event_id
 * @property int $user_id
 * @property int|null $driver_race_profile_id racer behind the wheel, NULL = unknown or not entered
 * @property int $vehicle_id
 * @property string $departure_place
 * @property string|null $note message of the driver for the passengers
 * @property TransportDirection $direction
 * @property int $seats_offered
 * @property int|null $distance_km
 * @property string|null $contribution NULL = bez příspěvku
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read SportEvent|null $sportEvent
 * @property-read User|null $user
 * @property-read UserRaceProfile|null $driverRaceProfile
 * @property-read Vehicle|null $vehicle
 * @property-read Collection<int, TransportRequest> $requests
 */
#[Fillable([
    'sport_event_id',
    'user_id',
    'driver_race_profile_id',
    'vehicle_id',
    'departure_place',
    'note',
    'direction',
    'seats_offered',
    'distance_km',
    'contribution',
    'active',
])]
class TransportOffer extends Model
{
    use HasFactory;
    use SoftDeletes;

    /** @var array<string, string> */
    protected $casts = [
        'direction' => TransportDirection::class,
        'seats_offered' => 'integer',
        'distance_km' => 'integer',
        'contribution' => 'decimal:2',
        'active' => 'boolean',
    ];

    /** @return BelongsTo<SportEvent, $this> */
    public function sportEvent(): BelongsTo
    {
        return $this->belongsTo(SportEvent::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<UserRaceProfile, $this> */
    public function driverRaceProfile(): BelongsTo
    {
        return $this->belongsTo(UserRaceProfile::class, 'driver_race_profile_id');
    }

    /**
     * The racer behind the wheel, or the account offering the car when nobody is named.
     */
    public function driverName(): string
    {
        if ($this->driverRaceProfile !== null) {
            return trim($this->driverRaceProfile->first_name.' '.$this->driverRaceProfile->last_name);
        }

        return (string) $this->user?->name;
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    /** @return HasMany<TransportRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(TransportRequest::class);
    }

    /**
     * Approved seats in the car: passengers and blocked seats.
     *
     * @return Collection<int, TransportRequest>
     */
    public function crew(): Collection
    {
        return $this->requests->where('status', TransportRequestStatus::Approved)->values();
    }

    /**
     * Počet schválených (obsazených) míst pro daný směr jízdy.
     */
    public function approvedSeatsFor(TransportDirection $direction): int
    {
        return (int) $this->requests
            ->where('status', TransportRequestStatus::Approved)
            ->filter(fn (TransportRequest $request): bool => $request->direction->overlaps($direction))
            ->sum('seats');
    }

    /**
     * Free seats for the given direction. A round trip needs the seat both ways, so it is
     * limited by the fuller one (summing both would count one seat twice).
     */
    public function freeSeatsFor(TransportDirection $direction): int
    {
        if ($direction === TransportDirection::Both) {
            return min($this->freeSeatsFor(TransportDirection::There), $this->freeSeatsFor(TransportDirection::Back));
        }

        return max(0, $this->seats_offered - $this->approvedSeatsFor($direction));
    }

    /**
     * Nejmenší počet volných míst napříč směry, které nabídka pokrývá.
     */
    public function freeSeats(): int
    {
        $freeSeats = [];

        if ($this->direction->coversThere()) {
            $freeSeats[] = $this->freeSeatsFor(TransportDirection::There);
        }
        if ($this->direction->coversBack()) {
            $freeSeats[] = $this->freeSeatsFor(TransportDirection::Back);
        }

        return $freeSeats === [] ? 0 : min($freeSeats);
    }

    /**
     * Nejvyšší počet míst, o který lze požádat v některém ze směrů.
     */
    public function maxRequestableSeats(): int
    {
        $freeSeats = [];

        if ($this->direction->coversThere()) {
            $freeSeats[] = $this->freeSeatsFor(TransportDirection::There);
        }
        if ($this->direction->coversBack()) {
            $freeSeats[] = $this->freeSeatsFor(TransportDirection::Back);
        }

        return $freeSeats === [] ? 0 : max($freeSeats);
    }

    /**
     * Celkový počet volných míst ve všech aktivních nabídkách závodu.
     */
    public static function totalFreeSeatsForEvent(int $sportEventId): int
    {
        return self::sumFreeSeats(
            self::query()->forEvent($sportEventId)->active()->with('requests')->get()
        );
    }

    /**
     * Součet volných míst v předaných nabídkách (relace `requests` má být načtená).
     *
     * @param  \Illuminate\Support\Collection<int, TransportOffer>  $offers
     */
    public static function sumFreeSeats(\Illuminate\Support\Collection $offers): int
    {
        return (int) $offers->sum(fn (TransportOffer $offer): int => $offer->freeSeats());
    }

    /**
     * Scope a query to only include active offers.
     *
     * @param  Builder<TransportOffer>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('active', '=', true);
    }

    /**
     * Scope a query to only include offers of given sport event.
     *
     * @param  Builder<TransportOffer>  $query
     */
    #[Scope]
    protected function forEvent(Builder $query, int $sportEventId): void
    {
        $query->where('sport_event_id', '=', $sportEventId);
    }
}
