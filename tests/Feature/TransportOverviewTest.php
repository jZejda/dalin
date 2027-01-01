<?php

declare(strict_types=1);

use App\Enums\AppRoles;
use App\Enums\EntryStatus;
use App\Enums\TransportCoverage;
use App\Enums\TransportDirection;
use App\Livewire\SportEvent\TransportOverviewList;
use App\Models\SportClassDefinition;
use App\Models\SportEvent;
use App\Models\SportList;
use App\Models\TransportOffer;
use App\Models\TransportRequest;
use App\Models\TransportSelfArrangement;
use App\Models\User;
use App\Models\UserEntry;
use App\Models\UserRaceProfile;
use App\Models\Vehicle;
use App\Services\Transport\TransportOverview;
use App\Services\TransportRequestService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

function overviewEvent(): SportEvent
{
    return SportEvent::factory()->create([
        'sport_id' => SportList::query()->create(['short_name' => 'OB'])->id,
        'discipline_id' => null,
        'level_id' => null,
        'use_oris_for_entries' => false,
        'date' => now()->addMonth(),
    ]);
}

function overviewRacer(SportEvent $event, ?User $user = null): UserRaceProfile
{
    $profile = UserRaceProfile::factory()->create(['user_id' => ($user ?? User::factory()->create(['active' => true]))->id]);
    $class = SportClassDefinition::query()->firstOrCreate(
        ['sport_id' => 1, 'name' => 'H21'],
        ['age_from' => 0, 'age_to' => 99, 'gender' => 'M'],
    );

    UserEntry::query()->create([
        'sport_event_id' => $event->id,
        'class_definition_id' => $class->id,
        'user_race_profile_id' => $profile->id,
        'class_name' => 'H21',
        'entry_status' => EntryStatus::Create->value,
        'rent_si' => false,
        'entry_created' => now(),
    ]);

    return $profile;
}

/**
 * @param array<string, mixed> $attributes
 */
function overviewOffer(SportEvent $event, array $attributes = []): TransportOffer
{
    $driver = User::factory()->create(['active' => true]);

    return TransportOffer::factory()->create([
        'sport_event_id' => $event->id,
        'user_id' => $driver->id,
        'vehicle_id' => Vehicle::factory()->ownedBy($driver)->create()->id,
        'direction' => TransportDirection::Both,
        'seats_offered' => 4,
        ...$attributes,
    ]);
}

beforeEach(function (): void {
    Mail::fake();
    $this->service = app(TransportRequestService::class);
    $this->event = overviewEvent();
});

it('resolves every racer for both ways and counts them', function (): void {
    $offer = overviewOffer($this->event);
    $driver = overviewRacer($this->event, $offer->user);
    $seated = overviewRacer($this->event);
    $own = overviewRacer($this->event);
    $waiting = overviewRacer($this->event);
    $missing = overviewRacer($this->event);

    $this->service->addPassengers($offer, [$seated->id], TransportDirection::There, $offer->user);
    $this->service->arrangeOwn($this->event, $own, TransportDirection::Both);
    $this->service->create($offer, $waiting->user, TransportDirection::Both, 1, null, $waiting);

    $overview = new TransportOverview($this->event->id);

    expect($overview->for($driver->id)->there)->toBe(TransportCoverage::Driver)
        ->and($overview->for($seated->id)->there)->toBe(TransportCoverage::Seat)
        ->and($overview->for($seated->id)->thereDriver)->toBe($offer->user?->name)
        ->and($overview->for($seated->id)->back)->toBe(TransportCoverage::Missing)
        ->and($overview->for($own->id)->back)->toBe(TransportCoverage::Own)
        ->and($overview->for($waiting->id)->there)->toBe(TransportCoverage::Pending)
        ->and($overview->counts(TransportDirection::There))->toBe(['total' => 5, 'in_car' => 2, 'own' => 1, 'pending' => 1, 'missing' => 1])
        ->and($overview->counts(TransportDirection::Back))->toBe(['total' => 5, 'in_car' => 1, 'own' => 1, 'pending' => 1, 'missing' => 2])
        ->and($overview->idsNeedingTransport())->toEqualCanonicalizing([$seated->id, $waiting->id, $missing->id]);
});

it('recognises the driver of an account with several racers only when named', function (): void {
    $offer = overviewOffer($this->event);
    $parent = overviewRacer($this->event, $offer->user);
    $child = overviewRacer($this->event, $offer->user);

    expect((new TransportOverview($this->event->id))->for($parent->id)->there)->toBe(TransportCoverage::Missing);

    $offer->update(['driver_race_profile_id' => $parent->id]);
    $overview = new TransportOverview($this->event->id);

    expect($overview->for($parent->id)->there)->toBe(TransportCoverage::Driver)
        ->and($overview->for($child->id)->there)->toBe(TransportCoverage::Missing)
        ->and($this->service->availablePassengers($this->event->id, TransportDirection::Both)->pluck('id')->all())->toBe([$child->id]);
});

it('counts seats without a named racer only when they cover the whole account', function (int $seats, TransportCoverage $expected): void {
    $parent = User::factory()->create();
    $racers = [overviewRacer($this->event, $parent), overviewRacer($this->event, $parent)];
    TransportRequest::factory()->approved()->create([
        'transport_offer_id' => overviewOffer($this->event)->id,
        'user_id' => $parent->id,
        'seats' => $seats,
    ]);

    $overview = new TransportOverview($this->event->id);

    expect($overview->for($racers[0]->id)->there)->toBe($expected)
        ->and($overview->for($racers[1]->id)->back)->toBe($expected);
})->with([
    'enough' => [2, TransportCoverage::Seat],
    'ambiguous' => [1, TransportCoverage::Missing],
]);

it('reports seats of racers who cancelled their entry', function (): void {
    $offer = overviewOffer($this->event);
    $racer = overviewRacer($this->event);
    overviewRacer($this->event);
    $this->service->addPassengers($offer, [$racer->id], TransportDirection::Both, $offer->user);
    UserEntry::query()->where('user_race_profile_id', $racer->id)->update(['entry_status' => EntryStatus::Cancel->value]);

    $overview = new TransportOverview($this->event->id);

    expect($overview->seatsWithoutEntry())->toHaveCount(1)
        ->and($overview->counts(TransportDirection::There)['total'])->toBe(1);

    $this->actingAs(User::factory()->create(['active' => true]));
    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->assertSee(__('transport.overview.without_entry_heading'))
        ->assertSee($racer->last_name);
});

it('replaces own transport by a seat only for the same way', function (): void {
    $offer = overviewOffer($this->event);
    $racer = overviewRacer($this->event);
    $this->service->arrangeOwn($this->event, $racer, TransportDirection::Both);

    $this->service->addPassengers($offer, [$racer->id], TransportDirection::There, $offer->user);
    expect(TransportSelfArrangement::query()->where('user_race_profile_id', $racer->id)->sole()->direction)->toBe(TransportDirection::Back);

    $request = $this->service->create($offer, $racer->user, TransportDirection::Back, 1, null, $racer);
    $this->service->approve($request);
    expect(TransportSelfArrangement::query()->where('user_race_profile_id', $racer->id)->exists())->toBeFalse();
});

it('keeps the way arranged before when the other one is added', function (): void {
    $racer = overviewRacer($this->event);

    $this->service->arrangeOwn($this->event, $racer, TransportDirection::There);
    $this->service->arrangeOwn($this->event, $racer, TransportDirection::Back);

    expect((new TransportOverview($this->event->id))->for($racer->id)->needsTransport())->toBeFalse();
});

it('lets racers mark own transport for themselves only', function (): void {
    $own = overviewRacer($this->event);
    $foreign = overviewRacer($this->event);
    $this->actingAs($own->user);

    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->assertTableActionHidden('markOwn', $foreign)
        ->assertTableActionHidden('assignToCar', $foreign)
        ->call('mountAction', 'markOwn', [], ['table' => true, 'recordKey' => (string) $foreign->getKey()])
        ->call('callMountedAction');
    expect(TransportSelfArrangement::query()->where('user_race_profile_id', $foreign->id)->exists())->toBeFalse();

    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->callTableAction('markOwn', $own, ['direction' => TransportDirection::There->value])
        ->assertHasNoTableActionErrors()
        ->assertDispatched('transport-requests-changed');
    expect(TransportSelfArrangement::query()->where('user_race_profile_id', $own->id)->sole()->direction)->toBe(TransportDirection::There);

    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->callTableAction('unmarkOwn', $own);
    expect(TransportSelfArrangement::query()->where('user_race_profile_id', $own->id)->exists())->toBeFalse();
});

it('lets a manager filter racers without transport and put them in a car', function (): void {
    $offer = overviewOffer($this->event);
    $missing = overviewRacer($this->event);
    $own = overviewRacer($this->event);
    $this->service->arrangeOwn($this->event, $own, TransportDirection::Both);

    $manager = User::factory()->create(['active' => true]);
    $manager->assignRole(AppRoles::EventMaster->value);
    $this->actingAs($manager);

    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->filterTable('needs_transport')
        ->assertCanSeeTableRecords([$missing])
        ->assertCanNotSeeTableRecords([$own])
        ->callTableAction('assignToCar', $missing, [
            'direction' => TransportDirection::Both->value,
            'transport_offer_id' => $offer->id,
        ])
        ->assertHasNoTableActionErrors();

    expect($offer->requests()->sole()->user_race_profile_id)->toBe($missing->id);
});

it('offers a driver only their own car', function (): void {
    $ownCar = overviewOffer($this->event);
    $foreignCar = overviewOffer($this->event);
    $racer = overviewRacer($this->event);
    $this->actingAs($ownCar->user);

    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->callTableAction('assignToCar', $racer, [
            'direction' => TransportDirection::Both->value,
            'transport_offer_id' => $foreignCar->id,
        ])
        ->assertHasTableActionErrors(['transport_offer_id']);

    expect(TransportRequest::query()->whereIn('transport_offer_id', [$ownCar->id, $foreignCar->id])->exists())->toBeFalse();
});
