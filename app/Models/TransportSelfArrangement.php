<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransportDirection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A racer who travels to the event on their own in the given direction.
 *
 * @property int $id
 * @property int $sport_event_id
 * @property int $user_race_profile_id
 * @property TransportDirection $direction
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SportEvent|null $sportEvent
 * @property-read UserRaceProfile|null $userRaceProfile
 */
#[Fillable(['sport_event_id', 'user_race_profile_id', 'direction'])]
class TransportSelfArrangement extends Model
{
    use HasFactory;

    /** @var array<string, string> */
    protected $casts = [
        'direction' => TransportDirection::class,
    ];

    /** @return BelongsTo<SportEvent, $this> */
    public function sportEvent(): BelongsTo
    {
        return $this->belongsTo(SportEvent::class);
    }

    /** @return BelongsTo<UserRaceProfile, $this> */
    public function userRaceProfile(): BelongsTo
    {
        return $this->belongsTo(UserRaceProfile::class);
    }
}
