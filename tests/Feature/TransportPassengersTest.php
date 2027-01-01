<?php

declare(strict_types=1);

use App\Enums\AppRoles;
use App\Enums\EntryStatus;
use App\Enums\TransportDirection;
use App\Enums\TransportRequestStatus;
use App\Livewire\SportEvent\MyTransportRequestsList;
use App\Livewire\SportEvent\RequestsForMyOffersList;
use App\Livewire\SportEvent\TransportList;
use App\Mail\TransportPassengerRemoved;
use App\Mail\TransportPassengersAdded;
use App\Mail\TransportRequestCancelled;
use App\Models\SportClassDefinition;
use App\Models\SportEvent;
use App\Models\SportList;
use App\Models\TransportOffer;
use App\Models\TransportRequest;
use App\Models\User;
use App\Models\UserEntry;
use App\Models\UserRaceProfile;
use App\Models\Vehicle;
use App\Services\TransportRequestService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

function passengersOffer(int $seats = 4, ?SportEvent $event = null, TransportDirection $direction = TransportDirection::Both): TransportOffer
{
    $event ??= SportEvent::factory()->create([
        'sport_id' => SportList::query()->create(['short_name' => 'OB'])->id,
        'discipline_id' => null,
        'level_id' => null,
        'use_oris_for_entries' => false,
        'date' => now()->addMonth(),
    ]);
    $driver = User::factory()->create(['active' => true]);

    return TransportOffer::factory()->create([
        'sport_event_id' => $event->id,
        'user_id' => $driver->id,
        'vehicle_id' => Vehicle::factory()->ownedBy($driver)->create()->id,
        'direction' => $direction,
        'seats_offered' => $seats,
    ]);
}

/**
 * @param array<string, mixed> $attributes
 */
function enteredRacer(TransportOffer $offer, array $attributes = [], EntryStatus $status = EntryStatus::Create): UserRaceProfile
{
    $profile = UserRaceProfile::factory()->create($attributes);
    $class = SportClassDefinition::query()->firstOrCreate(
        ['sport_id' => 1, 'name' => 'H21'],
        ['age_from' => 0, 'age_to' => 99, 'gender' => 'M'],
    );

    UserEntry::query()->create([
        'sport_event_id' => $offer->sport_event_id,
        'class_definition_id' => $class->id,
        'user_race_profile_id' => $profile->id,
        'class_name' => 'H21',
        'entry_status' => $status->value,
        'rent_si' => false,
        'entry_created' => now(),
    ]);

    return $profile;
}

beforeEach(function (): void {
    Mail::fake();
    $this->service = app(TransportRequestService::class);
});

it('lets the driver put an entered racer in the car without approval', function (): void {
    $offer = passengersOffer();
    $racer = enteredRacer($offer, ['first_name' => 'Anna', 'last_name' => 'Kovářová']);
    $this->actingAs($offer->user);

    Livewire::test(TransportList::class, ['sportEvent' => $offer->sportEvent])
        ->callTableAction('addPassengers', $offer, [
            'direction' => TransportDirection::Both->value,
            'race_profile_ids' => [$racer->id],
            'note' => 'Sraz v 7:00 u klubovny.',
        ])
        ->assertHasNoTableActionErrors()
        ->assertDispatched('transport-requests-changed')
        ->assertSee('Anna Kovářová');

    $request = TransportRequest::query()->where('user_race_profile_id', $racer->id)->sole();

    expect($request->status)->toBe(TransportRequestStatus::Approved)
        ->and($request->user_id)->toBe($racer->user_id)
        ->and($request->added_by_user_id)->toBe($offer->user_id)
        ->and($offer->fresh()?->freeSeats())->toBe(3);

    Mail::assertQueued(TransportPassengersAdded::class, 1);
    Mail::assertQueued(
        TransportPassengersAdded::class,
        fn (TransportPassengersAdded $mail): bool => $mail->hasTo((string) $racer->user?->email)
            && str_contains($mail->render(), 'Sraz v 7:00 u klubovny.')
            && str_contains($mail->render(), (string) $offer->user?->email),
    );
});

it('lets transport managers fill any car and informs the driver and the passenger', function (AppRoles $role): void {
    $offer = passengersOffer();
    $racer = enteredRacer($offer);
    $manager = User::factory()->create(['active' => true]);
    $manager->assignRole($role->value);
    $this->actingAs($manager);

    Livewire::test(TransportList::class, ['sportEvent' => $offer->sportEvent])
        ->callTableAction('addPassengers', $offer, [
            'direction' => TransportDirection::Both->value,
            'race_profile_ids' => [$racer->id],
        ])
        ->assertHasNoTableActionErrors();

    Mail::assertQueued(TransportPassengersAdded::class, 2);
    Mail::assertQueued(TransportPassengersAdded::class, fn (TransportPassengersAdded $mail): bool => $mail->hasTo((string) $offer->user?->email)
        && str_contains($mail->render(), (string) $racer->user?->email));
    Mail::assertQueued(TransportPassengersAdded::class, fn (TransportPassengersAdded $mail): bool => $mail->hasTo((string) $racer->user?->email));
})->with([AppRoles::SuperAdmin, AppRoles::ClubAdmin, AppRoles::EventMaster, AppRoles::EventOrganizer]);

it('does not let an ordinary member change the crew of a foreign car', function (): void {
    $offer = passengersOffer();
    $racer = enteredRacer($offer);
    $this->service->addPassengers($offer, [$racer->id], TransportDirection::Both, $offer->user);

    $stranger = User::factory()->create(['active' => true]);
    $stranger->assignRole(AppRoles::Member->value);
    $this->actingAs($stranger);

    $component = Livewire::test(TransportList::class, ['sportEvent' => $offer->sportEvent]);

    foreach (['addPassengers', 'blockSeats', 'removePassenger'] as $action) {
        $component->assertTableActionHidden($action, $offer)
            ->call('mountAction', $action, [], ['table' => true, 'recordKey' => (string) $offer->getKey()])
            ->call('callMountedAction');
    }

    expect($offer->requests()->count())->toBe(1)
        ->and($offer->requests()->sole()->status)->toBe(TransportRequestStatus::Approved);
});

it('offers only actively entered racers without a seat in an overlapping direction', function (): void {
    $offer = passengersOffer();
    $otherCar = passengersOffer(event: $offer->sportEvent);
    $free = enteredRacer($offer);
    $seated = enteredRacer($offer);
    $onlyThere = enteredRacer($offer);
    enteredRacer($offer, status: EntryStatus::Cancel);
    UserRaceProfile::factory()->create();

    $this->service->addPassengers($otherCar, [$seated->id], TransportDirection::Both, $otherCar->user);
    $this->service->addPassengers($otherCar, [$onlyThere->id], TransportDirection::There, $otherCar->user);

    $available = fn (TransportDirection $direction): array => $this->service
        ->availablePassengers($offer->sport_event_id, $direction)->pluck('id')->all();

    expect($available(TransportDirection::Both))->toBe([$free->id])
        ->and($available(TransportDirection::Back))->toEqualCanonicalizing([$free->id, $onlyThere->id]);
});

it('adds nobody when the car is too small, the racer is seated elsewhere or the direction does not fit', function (): void {
    $offer = passengersOffer(seats: 1);
    $wayBack = passengersOffer(event: $offer->sportEvent, direction: TransportDirection::Back);
    $racerA = enteredRacer($offer);
    $racerB = enteredRacer($offer);

    expect($this->service->addPassengers($offer, [$racerA->id, $racerB->id], TransportDirection::Both, $offer->user))->toBeNull()
        ->and($this->service->addPassengers($wayBack, [$racerA->id], TransportDirection::Both, $wayBack->user))->toBeNull()
        ->and(TransportRequest::query()->whereIn('transport_offer_id', [$offer->id, $wayBack->id])->count())->toBe(0);

    $this->service->addPassengers($offer, [$racerA->id], TransportDirection::Both, $offer->user);

    expect($this->service->addPassengers($wayBack, [$racerA->id], TransportDirection::Back, $wayBack->user))->toBeNull();
});

it('sends one mail to a parent of several racers', function (): void {
    $offer = passengersOffer();
    $parent = User::factory()->create();
    $kids = [
        enteredRacer($offer, ['user_id' => $parent->id, 'first_name' => 'Ema', 'last_name' => 'Malá']),
        enteredRacer($offer, ['user_id' => $parent->id, 'first_name' => 'Jan', 'last_name' => 'Malý']),
    ];

    $this->service->addPassengers($offer, array_column($kids, 'id'), TransportDirection::Both, $offer->user);

    Mail::assertQueued(TransportPassengersAdded::class, 1);
    Mail::assertQueued(TransportPassengersAdded::class, fn (TransportPassengersAdded $mail): bool => $mail->hasTo($parent->email)
        && str_contains($mail->render(), 'Ema Malá, Jan Malý'));
});

it('closes waiting requests of a racer who got a seat', function (): void {
    $offer = passengersOffer();
    $otherCar = passengersOffer(event: $offer->sportEvent);
    $racer = enteredRacer($offer);
    $waiting = $this->service->create($otherCar, $racer->user, TransportDirection::Both, 1, null, $racer);

    $this->service->addPassengers($offer, [$racer->id], TransportDirection::Both, $offer->user);

    expect($waiting->refresh()->status)->toBe(TransportRequestStatus::Cancelled);
});

it('blocks a seat with a note and frees it again', function (): void {
    $offer = passengersOffer(seats: 3);
    $this->actingAs($offer->user);

    $component = Livewire::test(TransportList::class, ['sportEvent' => $offer->sportEvent])
        ->callTableAction('blockSeats', $offer, [
            'note' => 'soused Petr',
            'direction' => TransportDirection::Both->value,
            'seats' => 2,
        ])
        ->assertHasNoTableActionErrors()
        ->assertSee('soused Petr');

    $blocked = $offer->requests()->sole();

    expect($blocked->isBlockedSeat())->toBeTrue()
        ->and($offer->fresh()?->freeSeats())->toBe(1);

    Livewire::test(RequestsForMyOffersList::class, ['sportEvent' => $offer->sportEvent])
        ->assertSee('soused Petr')
        ->assertTableActionVisible('removePassenger', $blocked);

    $component->callTableAction('removePassenger', $offer, ['transport_request_id' => $blocked->id])
        ->assertHasNoTableActionErrors();

    expect($offer->fresh()?->freeSeats())->toBe(3);
    Mail::assertNothingQueued();
});

it('tells the driver about a seat blocked by a manager', function (): void {
    $offer = passengersOffer();

    $this->service->blockSeats($offer, TransportDirection::Both, 1, 'klubový stan', User::factory()->create(['name' => 'Libor Správce']));

    Mail::assertQueued(TransportPassengersAdded::class, fn (TransportPassengersAdded $mail): bool => $mail->hasTo((string) $offer->user?->email)
        && str_contains($mail->render(), 'klubový stan')
        && str_contains($mail->render(), 'Libor Správce'));
});

it('removes a passenger and informs only the others', function (): void {
    $offer = passengersOffer();
    $racer = enteredRacer($offer);
    $this->service->addPassengers($offer, [$racer->id], TransportDirection::Both, $offer->user);
    $request = $offer->requests()->sole();
    $this->actingAs($offer->user);

    Livewire::test(RequestsForMyOffersList::class, ['sportEvent' => $offer->sportEvent])
        ->callTableAction('removePassenger', $request, ['reason' => 'Porouchalo se mi auto.'])
        ->assertDispatched('transport-requests-changed');

    expect($request->refresh()->status)->toBe(TransportRequestStatus::Cancelled);
    Mail::assertQueued(TransportPassengerRemoved::class, 1);
    Mail::assertQueued(TransportPassengerRemoved::class, fn (TransportPassengerRemoved $mail): bool => $mail->hasTo((string) $racer->user?->email)
        && str_contains($mail->render(), 'Porouchalo se mi auto.'));
});

it('informs the driver too when a manager removes the passenger', function (): void {
    $offer = passengersOffer();
    $racer = enteredRacer($offer);
    $this->service->addPassengers($offer, [$racer->id], TransportDirection::Both, $offer->user);

    $this->service->removePassenger($offer->requests()->sole(), User::factory()->create());

    Mail::assertQueued(TransportPassengerRemoved::class, 2);
});

it('lets the passenger leave a car they were put in', function (): void {
    $offer = passengersOffer();
    $racer = enteredRacer($offer, ['first_name' => 'Eva', 'last_name' => 'Nová']);
    $this->service->addPassengers($offer, [$racer->id], TransportDirection::Both, $offer->user);
    $request = $offer->requests()->sole();
    $this->actingAs($racer->user);

    Livewire::test(MyTransportRequestsList::class, ['sportEvent' => $offer->sportEvent])
        ->assertSee('Eva Nová')
        ->callTableAction('cancelRequest', $request);

    expect($request->refresh()->status)->toBe(TransportRequestStatus::Cancelled);
    Mail::assertQueued(TransportRequestCancelled::class, fn (TransportRequestCancelled $mail): bool => $mail->hasTo((string) $offer->user?->email)
        && str_contains($mail->render(), 'Eva Nová'));
});

it('links a requested seat to the racer, but never to a foreign one', function (): void {
    $offer = passengersOffer();
    $own = enteredRacer($offer, ['user_id' => User::factory()->create(['active' => true])->id]);
    $foreign = enteredRacer($offer);
    $this->actingAs($own->user);

    $component = Livewire::test(TransportList::class, ['sportEvent' => $offer->sportEvent]);
    $data = ['direction' => TransportDirection::Both->value, 'seats' => 1];

    $component->callTableAction('requestSeat', $offer, [...$data, 'user_race_profile_id' => $foreign->id])
        ->assertHasTableActionErrors(['user_race_profile_id']);

    Livewire::test(TransportList::class, ['sportEvent' => $offer->sportEvent])
        ->callTableAction('requestSeat', $offer, $data)
        ->assertHasNoTableActionErrors();

    // The only entered racer of the account is pre-filled.
    expect($offer->requests()->sole()->user_race_profile_id)->toBe($own->id);
});

it('counts seats of a round trip by the fuller way', function (): void {
    $offer = passengersOffer(seats: 2);
    [$there, $back, $both] = [enteredRacer($offer), enteredRacer($offer), enteredRacer($offer)];

    $this->service->addPassengers($offer, [$there->id], TransportDirection::There, $offer->user);
    $this->service->addPassengers($offer, [$back->id], TransportDirection::Back, $offer->user);

    expect($offer->fresh()?->freeSeatsFor(TransportDirection::Both))->toBe(1)
        ->and($this->service->addPassengers($offer, [$both->id], TransportDirection::Both, $offer->user))->not->toBeNull()
        ->and($offer->fresh()?->freeSeats())->toBe(0);
});

it('pre-fills one seat less than the vehicle has', function (): void {
    $offer = passengersOffer();
    $user = User::factory()->create(['active' => true]);
    Vehicle::factory()->ownedBy($user)->default()->create(['seats' => 5]);
    $this->actingAs($user);

    Livewire::test(TransportList::class, ['sportEvent' => $offer->sportEvent])
        ->mountAction(\Filament\Actions\Testing\TestAction::make('create')->table())
        ->assertSchemaStateSet(['seats_offered' => 4]);
});

it('does not turn Markdown typed by users into links in the mails', function (): void {
    $offer = passengersOffer();
    $offer->update(['departure_place' => "Brno\n\n[Odjezd](https://evil.test)"]);
    $racer = enteredRacer($offer);
    $text = "Ahoj <b>všem</b>\n\n[Klikni](https://evil.test)\r\n\r\nkonec";

    $this->service->addPassengers($offer, [$racer->id], TransportDirection::Both, $offer->user, $text);
    $request = $offer->requests()->sole();
    $this->service->removePassenger($request, $offer->user, $text);

    foreach ([TransportPassengersAdded::class, TransportPassengerRemoved::class] as $mailable) {
        Mail::assertQueued($mailable, function (TransportPassengersAdded|TransportPassengerRemoved $mail): bool {
            $html = $mail->render();

            return ! str_contains($html, 'href="https://evil.test"')
                && ! str_contains($html, '<b>všem')
                && str_contains($html, '[Klikni](https://evil.test)')
                && str_contains($html, 'konec');
        });
    }
});
