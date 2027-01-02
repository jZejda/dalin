<?php

declare(strict_types=1);

use App\Enums\AppRoles;
use App\Enums\EntryStatus;
use App\Enums\SportEventTransportType;
use App\Enums\TransportDirection;
use App\Enums\TransportDriverNotice;
use App\Enums\TransportRequestStatus;
use App\Http\Controllers\Cron\Jobs\ReportEmailPreRaceSummary;
use App\Livewire\SportEvent\TransportList;
use App\Livewire\SportEvent\TransportOverviewList;
use App\Livewire\SportEvent\TransportStats;
use App\Mail\PreRaceSummaryMail;
use App\Mail\TransportDriverChanged;
use App\Mail\TransportPassengersAdded;
use App\Mail\TransportRequestCreated;
use App\Models\AppSetting;
use App\Models\SportClassDefinition;
use App\Models\SportEvent;
use App\Models\SportList;
use App\Models\TransportOffer;
use App\Models\User;
use App\Models\UserEntry;
use App\Models\UserRaceProfile;
use App\Models\UserSetting;
use App\Models\Vehicle;
use App\Services\TransportRequestService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;

function driverTestEvent(SportEventTransportType $type = SportEventTransportType::Combined): SportEvent
{
    return SportEvent::factory()->create([
        'name' => 'Jarní žebříček',
        'sport_id' => SportList::query()->create(['short_name' => 'OB'])->id,
        'discipline_id' => null,
        'level_id' => null,
        'use_oris_for_entries' => false,
        'cancelled' => false,
        'place' => 'Jedovnice',
        'date' => now()->addDay()->startOfDay(),
        'transport_type' => $type,
    ]);
}

/**
 * @param array<string, mixed> $attributes
 */
function driverTestRacer(SportEvent $event, array $attributes = []): UserRaceProfile
{
    $profile = UserRaceProfile::factory()->create($attributes);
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
function driverTestOffer(SportEvent $event, User $driver, array $attributes = []): TransportOffer
{
    return TransportOffer::factory()->create([
        'sport_event_id' => $event->id,
        'user_id' => $driver->id,
        'vehicle_id' => Vehicle::factory()->ownedBy($driver)->create(['name' => 'Modrá Octavia'])->id,
        'departure_place' => 'Brno, Líšeň',
        'direction' => TransportDirection::Both,
        'seats_offered' => 4,
        ...$attributes,
    ]);
}

function driverTestManager(): User
{
    $manager = User::factory()->create(['active' => true, 'name' => 'Slávek Správce']);
    $manager->assignRole(AppRoles::EventMaster->value);

    return $manager;
}

beforeEach(function (): void {
    Mail::fake();
    AppSetting::set(AppSetting::TRANSPORT_MODULE_ENABLED, true);
    $this->event = driverTestEvent();
    $this->service = app(TransportRequestService::class);
});

it('lets a manager offer a club vehicle driven by an entered racer', function (): void {
    $driver = driverTestRacer($this->event);
    $van = Vehicle::factory()->create(['seats' => 9, 'user_id' => null, 'active' => true]);
    $this->service->arrangeOwn($this->event, $driver, TransportDirection::Both);
    $this->actingAs(driverTestManager());

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->callAction(TestAction::make('create')->table(), [
            'direction' => TransportDirection::Both->value,
            'driver_race_profile_id' => $driver->id,
            'vehicle_id' => $van->id,
            'departure_place' => 'Klubovna',
            'note' => 'Sraz v 7:00.',
            'seats_offered' => 8,
        ])
        ->assertHasNoFormErrors();

    $offer = TransportOffer::query()->where('vehicle_id', $van->id)->sole();

    expect($offer->user_id)->toBe($driver->user_id)
        ->and($offer->driver_race_profile_id)->toBe($driver->id)
        ->and($offer->note)->toBe('Sraz v 7:00.')
        ->and($this->service->availablePassengers($this->event->id, TransportDirection::Both)->pluck('id'))->not->toContain($driver->id);

    $this->assertDatabaseMissing('transport_self_arrangements', ['user_race_profile_id' => $driver->id]);
    Mail::assertQueued(TransportDriverChanged::class, 1);
    Mail::assertQueued(TransportDriverChanged::class, fn (TransportDriverChanged $mail): bool => $mail->hasTo((string) $driver->user?->email)
        && str_contains($mail->render(), 'Na závod řídíš ty.')
        && str_contains($mail->render(), 'Sraz v 7:00.'));
});

it('hands the car over to another driver and informs both of them', function (): void {
    $old = driverTestRacer($this->event);
    $new = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $old->user, ['driver_race_profile_id' => $old->id]);
    $this->actingAs(driverTestManager());

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->callAction(TestAction::make('edit')->table($offer), ['driver_race_profile_id' => $new->id])
        ->assertHasNoFormErrors();

    expect($offer->refresh()->user_id)->toBe($new->user_id)
        ->and($offer->driver_race_profile_id)->toBe($new->id);
    Mail::assertQueued(TransportDriverChanged::class, 2);
    Mail::assertQueued(TransportDriverChanged::class, fn (TransportDriverChanged $mail): bool => $mail->hasTo((string) $old->user?->email)
        && str_contains($mail->render(), 'Auto převzal jiný řidič.'));
});

it('keeps the offer with its driver when a manager edits only other details', function (): void {
    $driver = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $driver->user);
    $this->actingAs(driverTestManager());

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->callAction(TestAction::make('edit')->table($offer), ['departure_place' => 'Brno, Řečkovice'])
        ->assertHasNoFormErrors();

    expect($offer->refresh()->user_id)->toBe($driver->user_id)
        ->and($offer->departure_place)->toBe('Brno, Řečkovice');
    Mail::assertNothingQueued();
});

it('does not let a member put somebody else behind the wheel', function (): void {
    $member = driverTestRacer($this->event, ['user_id' => User::factory()->create(['active' => true])->id]);
    $foreign = driverTestRacer($this->event);
    $car = Vehicle::factory()->ownedBy($member->user)->create();
    $this->actingAs($member->user);

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->callAction(TestAction::make('create')->table(), [
            'direction' => TransportDirection::Both->value,
            'driver_race_profile_id' => $foreign->id,
            'vehicle_id' => $car->id,
            'departure_place' => 'Brno',
            'seats_offered' => 3,
        ])
        ->assertHasFormErrors(['driver_race_profile_id']);

    expect(TransportOffer::query()->where('sport_event_id', $this->event->id)->exists())->toBeFalse();
});

it('shows the assign button in its own column only when there is a car to manage', function (): void {
    $racer = driverTestRacer($this->event);
    driverTestOffer($this->event, User::factory()->create());

    $this->actingAs(driverTestManager());
    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->assertSee(__('transport.actions.assign_to_car.label'));

    $this->actingAs($racer->user);
    Livewire::test(TransportOverviewList::class, ['sportEvent' => $this->event])
        ->assertDontSee(__('transport.actions.assign_to_car.label'));
});

it('tells the driver in the pre-race summary where they go and whom they take', function (): void {
    $driver = driverTestRacer($this->event, ['first_name' => 'Radek', 'last_name' => 'Řidič']);
    $passenger = driverTestRacer($this->event, ['first_name' => 'Jana', 'last_name' => 'Sedící']);
    $offer = driverTestOffer($this->event, $driver->user, ['driver_race_profile_id' => $driver->id, 'note' => 'Odjezd v 7:00.']);
    $this->service->addPassengers($offer, [$passenger->id], TransportDirection::There, $driver->user, "Nastoupí u nádraží.\n\n[Klik](https://evil.test)");
    $this->service->blockSeats($offer, TransportDirection::Both, 1, 'soused Petr', $driver->user);

    (new PreRaceSummaryMail($this->event, collect(), $driver->user_id))
        ->assertSeeInHtml('Radek Řidič')
        ->assertSeeInHtml('Tam i zpět · Brno, Líšeň → Jedovnice')
        ->assertSeeInHtml('Modrá Octavia')
        ->assertSeeInHtml('Od řidiče: Odjezd v 7:00.')
        ->assertSeeInHtml('Jana Sedící · Jen tam · '.$passenger->user?->email.' · Nastoupí u nádraží.')
        ->assertDontSeeInHtml('href="https://evil.test"', false)
        ->assertSeeInHtml('soused Petr')
        ->assertSeeInText('Brno, Líšeň');
});

it('tells passengers who drives them and with whom, without the notes of the others', function (): void {
    $driverUser = User::factory()->create(['name' => 'Renata Řidičová']);
    $offer = driverTestOffer($this->event, $driverUser, ['note' => 'Vezměte si svačinu.']);
    $passenger = driverTestRacer($this->event, ['first_name' => 'Jana', 'last_name' => 'Sedící']);
    $other = driverTestRacer($this->event, ['first_name' => 'Karel', 'last_name' => 'Vedlejší']);
    $this->service->addPassengers($offer, [$passenger->id], TransportDirection::Both, $driverUser, 'Moje poznámka.');
    $this->service->addPassengers($offer, [$other->id], TransportDirection::Both, $driverUser, 'Cizí tajemství.');

    (new PreRaceSummaryMail($this->event, collect(), $passenger->user_id))
        ->assertSeeInHtml('Řidič: Renata Řidičová · Modrá Octavia · '.$driverUser->email)
        ->assertSeeInHtml('Dál jede: Karel Vedlejší')
        ->assertSeeInHtml('Od řidiče: Vezměte si svačinu.')
        ->assertSeeInHtml('Poznámka: Moje poznámka.')
        ->assertDontSeeInHtml('Cizí tajemství.')
        ->assertDontSeeInHtml((string) $other->user?->email);
});

it('leaves transport out of the summary when there is nothing to say or the module is off', function (): void {
    $racer = driverTestRacer($this->event);
    (new PreRaceSummaryMail($this->event, collect(), $racer->user_id))->assertDontSeeInHtml('Doprava');

    driverTestOffer($this->event, $racer->user);
    (new PreRaceSummaryMail($this->event, collect(), $racer->user_id))->assertSeeInHtml('Doprava');

    AppSetting::set(AppSetting::TRANSPORT_MODULE_ENABLED, false);
    (new PreRaceSummaryMail($this->event, collect(), $racer->user_id))->assertDontSeeInHtml('Doprava');
});

it('sends the summary also to a driver who is not entered', function (): void {
    driverTestRacer($this->event);
    $driver = User::factory()->create(['active' => true]);
    UserSetting::query()->create(['user_id' => $driver->id, 'type' => UserSetting::TYPE_MAIL, 'options' => []]);
    driverTestOffer($this->event, $driver);
    $options = $driver->getMailOptions();
    UserSetting::query()->where('user_id', $driver->id)->update(['options' => json_encode([
        ...$options,
        'pre_race_summary_enabled' => true,
        'pre_race_summary_days_before' => 1,
        'pre_race_summary_time_trigger' => now()->hour,
    ])]);

    (new ReportEmailPreRaceSummary())->run();

    Mail::assertSent(PreRaceSummaryMail::class, 1);
    Mail::assertSent(PreRaceSummaryMail::class, fn (PreRaceSummaryMail $mail): bool => $mail->hasTo($driver->email));
});

it('shows the numbers there and back on top of the tab and refreshes them', function (): void {
    $racer = driverTestRacer($this->event);
    $stats = Livewire::test(TransportStats::class, ['sportEvent' => $this->event])
        ->assertSee(__('transport.overview.seated'))
        ->assertViewHas('there', fn (array $counts): bool => $counts['total'] === 1 && $counts['missing'] === 1);

    $this->service->arrangeOwn($this->event, $racer, TransportDirection::There);

    $stats->dispatch('transport-requests-changed')
        ->assertViewHas('there', fn (array $counts): bool => $counts['own'] === 1 && $counts['missing'] === 0)
        ->assertViewHas('back', fn (array $counts): bool => $counts['missing'] === 1);

    driverTestRacer($this->event);

    $stats->dispatch('entry-created')
        ->assertViewHas('there', fn (array $counts): bool => $counts['total'] === 2);
});

it('voids the decision links of the previous driver and asks the new one', function (): void {
    $old = driverTestRacer($this->event);
    $new = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $old->user);
    $request = $this->service->create($offer, User::factory()->create(), TransportDirection::Both, 1);
    $approveUrlFor = function (User $driver): string {
        $mail = Mail::queued(TransportRequestCreated::class, fn (TransportRequestCreated $mail): bool => $mail->hasTo($driver->email))->sole();

        return (fn (): string => $this->approveUrl)->call($mail);
    };
    $oldUrl = $approveUrlFor($old->user);
    $this->actingAs(driverTestManager());

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->callAction(TestAction::make('edit')->table($offer), ['driver_race_profile_id' => $new->id])
        ->assertHasNoFormErrors();

    $this->get($oldUrl)->assertForbidden()->assertSee(__('transport.decision_link_invalid'))->assertDontSee($request->passengerName());
    $this->post($oldUrl)->assertForbidden();
    expect($request->refresh()->isPending())->toBeTrue();

    $this->post($approveUrlFor($new->user))->assertOk();
    expect($request->refresh()->isApproved())->toBeTrue();
});

it('gives the offer to the manager who takes the named driver off', function (): void {
    $driver = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $driver->user, ['driver_race_profile_id' => $driver->id]);
    $manager = driverTestManager();
    $this->actingAs($manager);

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->callAction(TestAction::make('edit')->table($offer), ['driver_race_profile_id' => null])
        ->assertHasNoFormErrors();

    expect($offer->refresh()->user_id)->toBe($manager->id)
        ->and($offer->driver_race_profile_id)->toBeNull();
    Mail::assertQueued(TransportDriverChanged::class, 1);
    Mail::assertQueued(TransportDriverChanged::class, fn (TransportDriverChanged $mail): bool => $mail->hasTo((string) $driver->user?->email));
});

it('tells the passengers with a seat who drives them after a handover', function (): void {
    $old = driverTestRacer($this->event);
    $new = driverTestRacer($this->event, ['first_name' => 'Petr', 'last_name' => 'Nový']);
    $passenger = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $old->user);
    $this->service->addPassengers($offer, [$passenger->id], TransportDirection::Both, $old->user);

    $offer->update(['user_id' => $new->user_id, 'driver_race_profile_id' => $new->id]);
    $this->service->driverSaved($offer, driverTestManager(), $old->user_id);

    Mail::assertQueued(TransportDriverChanged::class, 3);
    Mail::assertQueued(TransportDriverChanged::class, fn (TransportDriverChanged $mail): bool => $mail->hasTo((string) $passenger->user?->email)
        && str_contains($mail->render(), 'Veze tě jiný řidič.')
        && str_contains($mail->render(), 'Petr Nový')
        && str_contains($mail->render(), (string) $new->user?->email));
});

it('tells the driver when a manager deletes their offer, but not when they do it themselves', function (): void {
    $driver = User::factory()->create(['active' => true]);
    $offer = driverTestOffer($this->event, $driver);
    $own = driverTestOffer($this->event, $driver);

    $this->actingAs($driver);
    Livewire::test(TransportList::class, ['sportEvent' => $this->event])->callAction(TestAction::make('delete')->table($own));
    Mail::assertNotQueued(TransportDriverChanged::class);

    $this->actingAs(driverTestManager());
    Livewire::test(TransportList::class, ['sportEvent' => $this->event])->callAction(TestAction::make('delete')->table($offer));
    Mail::assertQueued(TransportDriverChanged::class, fn (TransportDriverChanged $mail): bool => $mail->hasTo($driver->email)
        && str_contains($mail->render(), 'Správce zrušil tvoji nabídku.'));
});

it('names the racer who drives, not the account, in the table and in the mails', function (): void {
    $account = User::factory()->create(['name' => 'Jana Účtová']);
    $driver = driverTestRacer($this->event, ['user_id' => $account->id, 'first_name' => 'Petr', 'last_name' => 'Volant']);
    $passenger = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $account, ['driver_race_profile_id' => $driver->id]);
    $this->service->addPassengers($offer, [$passenger->id], TransportDirection::Both, $account);
    $this->actingAs($passenger->user);

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->assertSee('Petr Volant')
        ->assertSee($account->email)
        ->searchTable('Volant')
        ->assertCanSeeTableRecords([$offer])
        ->searchTable('Nikdo takový')
        ->assertCanNotSeeTableRecords([$offer]);
    Mail::assertQueued(TransportPassengersAdded::class, fn (TransportPassengersAdded $mail): bool => $mail->hasTo((string) $passenger->user?->email)
        && str_contains($mail->render(), 'Petr Volant'));
});

it('saves an offer whose driver is no longer entered', function (): void {
    $driver = driverTestRacer($this->event);
    driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $driver->user, ['driver_race_profile_id' => $driver->id]);
    UserEntry::query()->where('user_race_profile_id', $driver->id)->update(['entry_status' => EntryStatus::Cancel->value]);
    $this->actingAs(driverTestManager());

    Livewire::test(TransportList::class, ['sportEvent' => $this->event])
        ->callAction(TestAction::make('edit')->table($offer), ['departure_place' => 'Brno, Komín'])
        ->assertHasNoFormErrors();

    expect($offer->refresh()->departure_place)->toBe('Brno, Komín')
        ->and($offer->driver_race_profile_id)->toBe($driver->id);
});

it('does not ask the new driver to approve their own unnamed request', function (): void {
    $old = User::factory()->create();
    $new = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $old);
    $request = $this->service->create($offer, $new->user, TransportDirection::Both, 1);

    $offer->update(['user_id' => $new->user_id, 'driver_race_profile_id' => $new->id]);
    $this->service->driverSaved($offer, driverTestManager(), $old->id);

    expect($request->refresh()->status)->toBe(TransportRequestStatus::Cancelled);
    Mail::assertNotQueued(TransportRequestCreated::class, fn (TransportRequestCreated $mail): bool => $mail->hasTo((string) $new->user?->email));
});

it('informs the others even when the address of the new driver is rejected', function (): void {
    $old = User::factory()->create();
    $new = driverTestRacer($this->event);
    $offer = driverTestOffer($this->event, $old, ['user_id' => $new->user_id, 'driver_race_profile_id' => $new->id]);

    Mail::swap(new MailManager(app()));
    config(['mail.default' => 'array', 'queue.default' => 'sync']);
    $delivered = [];
    Event::listen(MessageSending::class, function (MessageSending $event) use (&$delivered, $new): void {
        $address = $event->message->getTo()[0]->getAddress();
        throw_if($address === $new->user?->email, new TransportException('550 mailbox unavailable'));
        $delivered[] = $address;
    });

    $this->service->driverSaved($offer, driverTestManager(), $old->id);

    expect($delivered)->toBe([$old->email]);
});

it('keeps multi-byte characters intact in the mail components', function (): void {
    $racer = driverTestRacer($this->event, ['first_name' => 'Åsa', 'last_name' => 'Wąsik']);
    $offer = driverTestOffer($this->event, $racer->user, ['driver_race_profile_id' => $racer->id, 'note' => "Sraz ✅ v 7:00\nu Åsy", 'departure_place' => 'Kraków Dąbie']);

    (new PreRaceSummaryMail($this->event, collect(), $racer->user_id))
        ->assertSeeInHtml('Åsa Wąsik')
        ->assertSeeInHtml('Sraz ✅ v 7:00 u Åsy');
    (new TransportDriverChanged($offer, 'Správce', TransportDriverNotice::Assigned))
        ->assertSeeInHtml('Kraków Dąbie')
        ->assertSeeInHtml('Sraz ✅ v 7:00<br', false);
});
