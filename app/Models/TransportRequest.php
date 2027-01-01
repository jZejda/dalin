<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransportDirection;
use App\Enums\TransportRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * App\Models\TransportRequest
 *
 * @property int $id
 * @property int $transport_offer_id
 * @property int|null $user_id account of the passenger, NULL = blocked seat
 * @property int|null $user_race_profile_id
 * @property int|null $added_by_user_id NULL = requested by the passenger
 * @property TransportDirection $direction
 * @property int $seats
 * @property string|null $note
 * @property TransportRequestStatus $status
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TransportOffer|null $transportOffer
 * @property-read User|null $user
 * @property-read UserRaceProfile|null $userRaceProfile
 * @property-read User|null $addedBy
 */
#[Fillable(['transport_offer_id', 'user_id', 'user_race_profile_id', 'added_by_user_id', 'direction', 'seats', 'note', 'status', 'approved_at'])]
class TransportRequest extends Model
{
    use HasFactory;

    /** @var array<string, string> */
    protected $casts = [
        'direction' => TransportDirection::class,
        'seats' => 'integer',
        'status' => TransportRequestStatus::class,
        'approved_at' => 'datetime',
    ];

    /** @return BelongsTo<TransportOffer, $this> */
    public function transportOffer(): BelongsTo
    {
        return $this->belongsTo(TransportOffer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<UserRaceProfile, $this> */
    public function userRaceProfile(): BelongsTo
    {
        return $this->belongsTo(UserRaceProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_user_id');
    }

    /**
     * A seat held by a note only, without any passenger from the club.
     */
    public function isBlockedSeat(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Who sits there: the racer, the account that asked, or the note of a blocked seat.
     */
    public function passengerName(): string
    {
        if ($this->userRaceProfile !== null) {
            return trim($this->userRaceProfile->first_name.' '.$this->userRaceProfile->last_name);
        }

        return $this->user->name ?? $this->note ?? __('transport.blocked_seat');
    }

    public function isPending(): bool
    {
        return $this->status === TransportRequestStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === TransportRequestStatus::Approved;
    }

    /**
     * Scope a query to only include approved requests.
     *
     * @param  Builder<TransportRequest>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', '=', TransportRequestStatus::Approved->value);
    }

    /**
     * Scope a query to only include pending requests.
     *
     * @param  Builder<TransportRequest>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', '=', TransportRequestStatus::Pending->value);
    }
}
