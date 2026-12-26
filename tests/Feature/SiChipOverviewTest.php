<?php

declare(strict_types=1);

use App\Enums\SiChipSport;
use App\Enums\SiChipType;
use App\Enums\SiSyncStatus;
use App\Filament\Clusters\Config\Pages\SiChipOverview;
use App\Models\User;
use App\Models\UserRaceProfile;
use App\Models\UserRaceProfileChip;
use App\Services\SiChips\OrisClubMember;
use App\Services\SiChips\OrisSiClient;
use App\Services\SiChips\OrisSiException;
use App\Services\SiChips\SiChipComparator;
use App\Services\SiChips\SiChipData;
use App\Services\SiChips\SiChipImporter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function orisMember(int $userId, array $chips, string $regNum = 'ABM0001'): OrisClubMember
{
    return new OrisClubMember($userId, $userId + 1000, $regNum, $chips);
}

function fakeOris(array $members): void
{
    $client = Mockery::mock(OrisSiClient::class);
    $client->shouldReceive('clubMembers')->andReturn($members);
    $client->shouldReceive('forget');
    $client->shouldReceive('isConfigured')->andReturn(false);
    app()->instance(OrisSiClient::class, $client);
}

describe('ORIS payload parsing', function (): void {
    it('parses chip slots, skipping empty ones', function (): void {
        $members = (new OrisSiClient())->parseMembers([
            'ClubMember_5' => [
                'ID' => '5', 'UserID' => '77', 'RegNum' => 'ABM0005',
                'SI' => '332964', 'SISport' => 0, 'SIType' => 0,
                'SI2' => '', 'SISport2' => 0, 'SIType2' => 0,
                'SI3' => '8000123', 'SISport3' => '3', 'SIType3' => 2,
            ],
        ]);

        expect($members)->toHaveKey(77)
            ->and($members[77]->clubUserId)->toBe(5)
            ->and($members[77]->regNum)->toBe('ABM0005')
            ->and($members[77]->chips)->toHaveCount(2)
            ->and($members[77]->chips[1]->si)->toBe(8000123)
            ->and($members[77]->chips[1]->sport)->toBe(SiChipSport::Mtbo)
            ->and($members[77]->chips[1]->type)->toBe(SiChipType::Contactless);
    });

    it('maps unknown sport and type values to "all"', function (): void {
        $members = (new OrisSiClient())->parseMembers([
            ['ID' => 1, 'UserID' => 1, 'SI' => '123', 'SISport' => 99, 'SIType' => 99],
        ]);

        expect($members[1]->chips[0]->sport)->toBe(SiChipSport::All)
            ->and($members[1]->chips[0]->type)->toBe(SiChipType::All);
    });

    it('fails without a club key', function (): void {
        config(['site-config.oris_credentials.general.clubkey' => null]);
        Cache::forget(OrisSiClient::CACHE_KEY);

        (new OrisSiClient())->clubMembers();
    })->throws(OrisSiException::class);
});

describe('comparison', function (): void {
    it('reports the status of a profile against ORIS', function (
        ?int $dalinSi,
        array $orisChips,
        SiSyncStatus $expected,
    ): void {
        $profile = UserRaceProfile::factory()->create(['si' => $dalinSi, 'oris_id' => '77']);
        $members = [77 => orisMember(77, $orisChips)];

        expect((new SiChipComparator())->compare($profile, $members)->status)->toBe($expected);
    })->with([
        'same chip' => [111, [new SiChipData(111)], SiSyncStatus::InSync],
        'both empty' => [null, [], SiSyncStatus::InSync],
        'different chip' => [111, [new SiChipData(222)], SiSyncStatus::Differs],
        'same chip, other sport' => [111, [new SiChipData(111, SiChipSport::Ob)], SiSyncStatus::Differs],
        'ORIS empty' => [111, [], SiSyncStatus::MissingInOris],
        'Dalin empty' => [null, [new SiChipData(222)], SiSyncStatus::MissingInDalin],
    ]);

    it('ignores the order of chips', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77']);
        UserRaceProfileChip::factory()->create(['user_race_profile_id' => $profile->id, 'si' => 222]);

        $members = [77 => orisMember(77, [new SiChipData(222), new SiChipData(111)])];

        expect((new SiChipComparator())->compare($profile->refresh(), $members)->status)->toBe(SiSyncStatus::InSync);
    });

    it('matches a profile without ORIS id by registration number', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => null, 'reg_number' => 'ABM0042']);
        $members = [9 => orisMember(9, [new SiChipData(111)], 'ABM0042')];

        expect((new SiChipComparator())->compare($profile, $members)->status)->toBe(SiSyncStatus::InSync);
    });

    it('marks profiles missing in ORIS as not linked and unreadable ORIS as unknown', function (): void {
        $profile = UserRaceProfile::factory()->create(['oris_id' => '404', 'reg_number' => 'ZZZ1']);

        expect((new SiChipComparator())->compare($profile, [])->status)->toBe(SiSyncStatus::NotLinked)
            ->and((new SiChipComparator())->compare($profile, null)->status)->toBe(SiSyncStatus::Unknown);
    });
});

describe('pull from ORIS', function (): void {
    it('replaces Dalin chips with the ORIS ones', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111]);
        UserRaceProfileChip::factory()->create(['user_race_profile_id' => $profile->id, 'si' => 999]);

        (new SiChipImporter())->pullFromOris($profile, orisMember(1, [
            new SiChipData(222, SiChipSport::Ob, SiChipType::Contact),
            new SiChipData(333, SiChipSport::Mtbo, SiChipType::Contactless),
        ]));

        $profile->refresh();

        expect($profile->si)->toBe(222)
            ->and($profile->si_sport)->toBe(SiChipSport::Ob)
            ->and($profile->si_type)->toBe(SiChipType::Contact)
            ->and($profile->chips)->toHaveCount(1)
            ->and($profile->chips->first()->si)->toBe(333)
            ->and($profile->chips->first()->sport)->toBe(SiChipSport::Mtbo);
    });

    it('never wipes Dalin chips when ORIS has none', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111]);

        (new SiChipImporter())->pullFromOris($profile, orisMember(1, []));

        expect($profile->refresh()->si)->toBe(111);
    });
});

describe('overview page', function (): void {
    it('renders for super admin and denies plain members', function (): void {
        fakeOris([]);

        $this->actingAs(User::factory()->create(['active' => true]))->get('/admin/config/si-chips')->assertForbidden();

        actingAsSuperAdmin();
        $this->get('/admin/config/si-chips')->assertOk();
    });

    it('shows chips from both systems and pulls ORIS chips after confirmation', function (): void {
        actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'active' => true]);
        fakeOris([77 => orisMember(77, [new SiChipData(222)])]);

        Livewire::test(SiChipOverview::class)
            ->searchTable($profile->reg_number)
            ->assertCanSeeTableRecords([$profile])
            ->assertTableActionVisible('pull_from_oris', $profile)
            ->callTableAction('pull_from_oris', $profile);

        expect($profile->refresh()->si)->toBe(222);
    });

    it('hides the pull action for profiles already in sync', function (): void {
        actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'active' => true]);
        fakeOris([77 => orisMember(77, [new SiChipData(111)])]);

        Livewire::test(SiChipOverview::class)
            ->removeTableFilter('only_differences')
            ->searchTable($profile->reg_number)
            ->assertTableActionHidden('pull_from_oris', $profile);
    });

    it('shows only differences by default and everything once the filter is removed', function (): void {
        actingAsSuperAdmin();
        $same = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'active' => true]);
        $differs = UserRaceProfile::factory()->create(['si' => 333, 'oris_id' => '78', 'active' => true]);
        fakeOris([
            77 => orisMember(77, [new SiChipData(111)]),
            78 => orisMember(78, [new SiChipData(444)], 'ABM0002'),
        ]);

        Livewire::test(SiChipOverview::class)
            ->assertCanSeeTableRecords([$differs])
            ->assertCanNotSeeTableRecords([$same])
            ->removeTableFilter('only_differences')
            ->searchTable($same->reg_number)
            ->assertCanSeeTableRecords([$same]);
    });

    it('lets a picked status win over the default differences filter', function (): void {
        actingAsSuperAdmin();
        $same = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'active' => true]);
        fakeOris([77 => orisMember(77, [new SiChipData(111)])]);

        Livewire::test(SiChipOverview::class)
            ->filterTable('status', SiSyncStatus::InSync->value)
            ->assertCanSeeTableRecords([$same]);
    });

    it('says that everything matches when there is no difference', function (): void {
        actingAsSuperAdmin();
        fakeOris([]);

        Livewire::test(SiChipOverview::class)->assertSee(__('si-chip.overview.empty_no_differences'));
    });

    it('stays usable when ORIS cannot be read', function (): void {
        actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['active' => true]);
        $client = Mockery::mock(OrisSiClient::class);
        $client->shouldReceive('clubMembers')->andThrow(new OrisSiException('boom'));
        $client->shouldReceive('isConfigured')->andReturn(false);
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(SiChipOverview::class)
            ->searchTable($profile->reg_number)
            ->assertCanSeeTableRecords([$profile])
            ->assertTableActionHidden('pull_from_oris', $profile);
    });
});

function completePerson(array $override = []): array
{
    return array_merge([
        'firstname' => 'Jana', 'lastname' => 'Nováková', 'email' => 'jana@example.cz',
        'street' => 'Lesní 1', 'city' => 'Praha', 'zip' => '11000', 'country' => 'CZ',
    ], $override);
}

describe('editPerson payload', function (): void {
    it('replaces all three chip slots and keeps the person data', function (): void {
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(111)], completePerson(['phone' => '123456789']));

        $payload = (new OrisSiClient())->buildEditPayload($member, [
            new SiChipData(222, SiChipSport::Ob, SiChipType::Contact),
            new SiChipData(333, SiChipSport::Mtbo, SiChipType::Contactless),
        ]);

        expect($payload)->toMatchArray([
            'userid' => 77, 'firstname' => 'Jana', 'email' => 'jana@example.cz', 'phone' => '123456789',
            'si' => 222, 'sisport' => 1, 'sitype' => 1,
            'si2' => 333, 'sisport2' => 3, 'sitype2' => 2,
            'si3' => '', 'sisport3' => 0, 'sitype3' => 0,
        ]);
    });

    it('refuses to write when ORIS lacks a required person field', function (): void {
        $person = completePerson();
        unset($person['email']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [], $person);

        (new OrisSiClient())->buildEditPayload($member, [new SiChipData(222)]);
    })->throws(OrisSiException::class);

    it('refuses more than three chips', function (): void {
        $member = new OrisClubMember(77, 1077, 'ABM0001', [], completePerson());

        (new OrisSiClient())->buildEditPayload($member, array_map(fn (int $si): SiChipData => new SiChipData($si), [1, 2, 3, 4]));
    })->throws(OrisSiException::class);

    it('keeps blank optional ORIS fields out of the parsed person', function (): void {
        $members = (new OrisSiClient())->parseMembers([[
            'ID' => 1, 'UserID' => 1, 'FirstName' => 'Jana', 'LastName' => 'N', 'Email' => 'a@b.cz',
            'Street' => 'x', 'City' => 'y', 'Zip' => '1', 'Country' => 'CZ',
            'Phone' => '', 'AddressGPSLat' => 0, 'IOFID' => '0',
        ]]);

        expect($members[1]->person)->not->toHaveKeys(['phone', 'gpslat', 'iofid'])
            ->and($members[1]->person['email'])->toBe('a@b.cz');
    });
});

describe('push to ORIS', function (): void {
    function pushableClient(array $members): Mockery\MockInterface
    {
        $client = Mockery::mock(OrisSiClient::class)->makePartial();
        $client->shouldReceive('isConfigured')->andReturn(true);
        $client->shouldReceive('clubMembers')->andReturn($members);

        return $client;
    }

    it('sends the Dalin chips after reading ORIS fresh', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(999)], completePerson());

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('editChips')->once()->withArgs(
            fn (OrisClubMember $m, array $chips): bool => $m->userId === 77 && $chips[0]->si === 111
        );

        (new App\Services\SiChips\SiChipPusher($client, new SiChipComparator()))->push($profile);
    });

    it('sends nothing when the chips already match', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(111)], completePerson());

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('editChips')->never();

        (new App\Services\SiChips\SiChipPusher($client, new SiChipComparator()))->push($profile);
    });

    it('never wipes ORIS when Dalin has no chip', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => null, 'oris_id' => '77']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(111)], completePerson());

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('editChips')->never();

        (new App\Services\SiChips\SiChipPusher($client, new SiChipComparator()))->push($profile);
    })->throws(OrisSiException::class);

    it('does nothing in demo mode or without a club key', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77']);
        config(['demo.enabled' => true]);

        (new App\Services\SiChips\SiChipPusher(new OrisSiClient(), new SiChipComparator()))->push($profile);
    })->throws(OrisSiException::class);

    it('shows the push action in the overview and sends after confirmation', function (): void {
        actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'active' => true]);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(999)], completePerson());

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('editChips')->once();
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(SiChipOverview::class)
            ->searchTable($profile->reg_number)
            ->assertTableActionVisible('push_to_oris', $profile)
            ->callTableAction('push_to_oris', $profile)
            ->assertNotified(__('si-chip.overview.actions.push.notification_title'));
    });

    it('disables the push action and names the data missing in ORIS', function (): void {
        actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'active' => true]);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(999)], [], ['email', 'zip']);

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('editChips')->never();
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(SiChipOverview::class)
            ->searchTable($profile->reg_number)
            ->assertTableActionVisible('push_to_oris', $profile)
            ->assertTableActionDisabled('push_to_oris', $profile)
            ->assertTableActionEnabled('pull_from_oris', $profile)
            ->assertSee(__('si-chip.overview.missing_in_oris', ['fields' => 'e-mail, PSČ']));
    });

    it('does not report missing data for a profile that has nothing to push', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(111)], [], ['email']);

        expect((new SiChipComparator())->compare($profile, [77 => $member])->pushBlockedReason())->toBeNull();
    });

    it('remembers the names of blank required fields in the cached member', function (): void {
        $member = (new OrisSiClient())->parseMembers([[
            'ID' => 1, 'UserID' => 1, 'FirstName' => 'Jana', 'LastName' => 'N', 'Email' => '',
            'Street' => 'x', 'City' => 'y', 'Zip' => '1', 'Country' => 'CZ',
        ]])[1];

        $cached = OrisClubMember::fromArray($member->withoutPerson()->toArray());

        expect($cached->missingFields)->toBe(['email'])
            ->and($cached->person)->toBe([]);
    });

    it('hides the push action when ORIS is not configured', function (): void {
        actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'active' => true]);
        $client = Mockery::mock(OrisSiClient::class);
        $client->shouldReceive('isConfigured')->andReturn(false);
        $client->shouldReceive('clubMembers')->andReturn([77 => orisMember(77, [new SiChipData(999)])]);
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(SiChipOverview::class)
            ->searchTable($profile->reg_number)
            ->assertTableActionHidden('push_to_oris', $profile);
    });
});

describe('profile edit page', function (): void {
    it('offers to update ORIS after the chip is saved', function (): void {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'user_id' => $user->id, 'gender' => 'H']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(111)], completePerson());

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('forget');
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()])
            ->fillForm(['si' => 555])
            ->call('save')
            ->assertActionMounted('syncSiToOris');
    });

    it('explains what is missing in ORIS instead of asking after the chip is saved', function (): void {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'user_id' => $user->id, 'gender' => 'H']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(111)], [], ['email']);

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('forget');
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()])
            ->fillForm(['si' => 555])
            ->call('save')
            ->assertActionNotMounted('syncSiToOris')
            ->assertSee(__('si-chip.errors.person_incomplete', ['fields' => 'e-mail']));
    });

    it('does not ask when the chips are the same in both systems', function (): void {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'user_id' => $user->id, 'gender' => 'H']);
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(555)], completePerson());

        $client = pushableClient([77 => $member]);
        $client->shouldReceive('forget');
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()])
            ->fillForm(['si' => 555])
            ->call('save')
            ->assertActionNotMounted('syncSiToOris');
    });
});

describe('ORIS member cache', function (): void {
    it('round-trips members through the cache as plain arrays', function (): void {
        $member = new OrisClubMember(77, 1077, 'ABM0001', [
            new SiChipData(222, SiChipSport::Mtbo, SiChipType::Manual),
        ], completePerson());

        $copy = OrisClubMember::fromArray($member->toArray());

        expect($copy)->toEqual($member);
    });

    it('serves club members from the cache without custom class objects', function (): void {
        $member = new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(222)], completePerson());
        config(['site-config.oris_credentials.general.clubkey' => 'test-key', 'demo.enabled' => false]);
        Cache::put(OrisSiClient::CACHE_KEY, [77 => $member->withoutPerson()->toArray()], 60);

        $members = (new OrisSiClient())->clubMembers();

        expect($members[77])->toEqual($member->withoutPerson())
            ->and($members[77]->person)->toBe([]);

        Cache::forget(OrisSiClient::CACHE_KEY);
    });

    it('returns the person record from a fresh read but never caches it', function (): void {
        Cache::forget(OrisSiClient::CACHE_KEY);
        config(['site-config.oris_credentials.general.clubkey' => 'test-key']);

        $client = Mockery::mock(OrisSiClient::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $client->shouldReceive('post')->once()->andReturn(['Status' => 'OK', 'Data' => ['ClubMembers' => [[
            'ID' => 1, 'UserID' => 77, 'RegNum' => 'ABM0001', 'SI' => '111', 'FirstName' => 'Jana', 'LastName' => 'N',
            'Email' => 'jana@example.cz', 'Street' => 'x', 'City' => 'y', 'Zip' => '1', 'Country' => 'CZ',
        ]]]]);

        $fresh = $client->clubMembers(true);

        expect($fresh[77]->person['email'])->toBe('jana@example.cz');

        // second (cached) read does not call ORIS again and carries no personal data
        $cached = $client->clubMembers();

        expect($cached[77]->chips[0]->si)->toBe(111)
            ->and($cached[77]->person)->toBe([])
            ->and(json_encode(Cache::get(OrisSiClient::CACHE_KEY)))->not->toContain('jana@example.cz');

        Cache::forget(OrisSiClient::CACHE_KEY);
    });
});

describe('review fixes', function (): void {
    function partialClient(): Mockery\MockInterface
    {
        config(['site-config.oris_credentials.general.clubkey' => 'test-key', 'demo.enabled' => false]);
        Cache::forget(OrisSiClient::CACHE_KEY);
        Cache::forget(OrisSiClient::ERROR_CACHE_KEY);

        return Mockery::mock(OrisSiClient::class)->makePartial()->shouldAllowMockingProtectedMethods();
    }

    it('pulls from a fresh ORIS read, not from the cached list', function (): void {
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77']);

        $client = Mockery::mock(OrisSiClient::class);
        // the cached (stale) list would still say 222 ...
        $client->shouldReceive('clubMembers')->with(false)->andReturn([77 => orisMember(77, [new SiChipData(222)])]);
        // ... but the member changed the chip in ORIS meanwhile
        $client->shouldReceive('clubMembers')->with(true)->once()->andReturn([77 => orisMember(77, [new SiChipData(333)])]);

        (new SiChipImporter($client))->pullFresh($profile);

        expect($profile->refresh()->si)->toBe(333);
    });

    it('remembers a failed ORIS read briefly instead of calling ORIS on every request', function (): void {
        $client = partialClient();
        $client->shouldReceive('post')->once()->andThrow(new OrisSiException('ORIS is down'));

        try {
            $client->clubMembers();
        } catch (OrisSiException) {
        }

        expect(fn () => $client->clubMembers())->toThrow(OrisSiException::class, 'ORIS is down');

        Cache::forget(OrisSiClient::ERROR_CACHE_KEY);
    });

    it('does not call ORIS at all when it is not configured', function (): void {
        config(['site-config.oris_credentials.general.clubkey' => null]);

        $client = Mockery::mock(OrisSiClient::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $client->shouldReceive('post')->never();

        expect(fn () => $client->clubMembers())->toThrow(OrisSiException::class);
    });

    it('shows a neutral warning instead of a persistent error on an unconfigured site', function (): void {
        actingAsSuperAdmin();
        $client = Mockery::mock(OrisSiClient::class);
        $client->shouldReceive('isConfigured')->andReturn(false);
        $client->shouldReceive('clubMembers')->andThrow(new OrisSiException('not configured'));
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(SiChipOverview::class)
            ->assertSee(__('si-chip.overview.not_configured'))
            ->assertSeeHtml('fi-color-warning')
            ->assertNotNotified();
    });

    it('keeps an error callout above the table when ORIS cannot be read', function (): void {
        actingAsSuperAdmin();
        $client = Mockery::mock(OrisSiClient::class);
        $client->shouldReceive('isConfigured')->andReturn(true);
        $client->shouldReceive('clubMembers')->andThrow(new OrisSiException('ORIS is down'));
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(SiChipOverview::class)
            ->assertSee([__('si-chip.overview.load_failed'), 'ORIS is down']);
    });

    it('logs a rejected editPerson call without personal data', function (): void {
        Log::spy();
        $client = partialClient();
        $client->shouldReceive('post')->once()->andReturn(['Status' => 'ERR', 'Data' => ['Email' => 'jana@example.cz']]);

        $member = new OrisClubMember(77, 1077, 'ABM0001', [], completePerson());

        expect(fn () => $client->editChips($member, [new SiChipData(111)]))->toThrow(OrisSiException::class);

        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $context['method'] === 'editPerson'
                && ! str_contains(json_encode($context), 'jana@example.cz')
        );
    });

    it('does not contact ORIS when saving a profile without a chip change', function (): void {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'user_id' => $user->id, 'gender' => 'H']);

        $client = pushableClient([77 => new OrisClubMember(77, 1077, 'ABM0001', [new SiChipData(999)], completePerson())]);
        $client->shouldReceive('forget')->never();
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()])
            ->fillForm(['phone' => '123456789'])
            ->call('save')
            ->assertActionNotMounted('syncSiToOris');
    });

    it('keeps the profile page working when the ORIS lookup throws an unexpected error', function (): void {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'user_id' => $user->id, 'gender' => 'H']);

        $client = Mockery::mock(OrisSiClient::class);
        $client->shouldReceive('isConfigured')->andReturn(true);
        $client->shouldReceive('clubMembers')->andThrow(new ErrorException('broken cache entry'));
        app()->instance(OrisSiClient::class, $client);

        Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()])
            ->assertSuccessful();
    });

    it('rejects an extra chip equal to the default chip and out-of-range numbers', function (): void {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'user_id' => $user->id, 'gender' => 'H']);

        $page = fn () => Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()]);

        $page()->fillForm(['si' => 111, 'chips' => [['si' => 111, 'sport' => 3, 'type' => 0]]])
            ->call('save')
            ->assertHasFormErrors(['chips.0.si']);

        $page()->fillForm(['si' => 111, 'chips' => [['si' => 4294967296, 'sport' => 0, 'type' => 0]]])
            ->call('save')
            ->assertHasFormErrors(['chips.0.si']);

        $page()->fillForm(['si' => 5000000000])
            ->call('save')
            ->assertHasFormErrors(['si']);
    });
});

describe('sync dialog text', function (): void {
    it('puts every chip on its own bullet and escapes the text', function (): void {
        $html = (string) App\Filament\Support\SiChipModalText::make(
            [
                ['label' => 'V ORISu máš:', 'chips' => ['8525164 · OB · SI bezkontaktní', '897375 · OB · SI kontaktní']],
                ['label' => 'V Dalinu máš:', 'chips' => []],
            ],
            note: 'Chceš <b>aktualizovat</b>?',
        );

        expect(substr_count($html, '<li>'))->toBe(3)
            ->and($html)->toContain('<li>8525164 · OB · SI bezkontaktní</li>')
            ->and($html)->toContain('<li>897375 · OB · SI kontaktní</li>')
            ->and($html)->toContain('<li>—</li>')
            ->and($html)->toContain('&lt;b&gt;aktualizovat&lt;/b&gt;');
    });

    it('shows the profile dialog with one bullet per chip', function (): void {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 555, 'oris_id' => '77', 'user_id' => $user->id, 'gender' => 'H']);
        UserRaceProfileChip::factory()->create(['user_race_profile_id' => $profile->id, 'si' => 897375, 'sport' => SiChipSport::Ob, 'type' => SiChipType::Contact]);

        $client = pushableClient([77 => new OrisClubMember(77, 1077, 'ABM0001', [
            new SiChipData(111, SiChipSport::Ob, SiChipType::Contactless),
            new SiChipData(897375, SiChipSport::Ob, SiChipType::Contact),
        ], completePerson())]);
        app()->instance(OrisSiClient::class, $client);

        $component = Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()])
            ->mountAction('syncSiToOris');

        $content = (string) $component->instance()->getMountedAction()->getModalContent();

        expect($content)
            ->toContain('<li>111 · OB · SI bezkontaktní</li>')
            ->toContain('<li>897375 · OB · SI kontaktní</li>')
            ->toContain('<li>555</li>')
            ->and(substr_count($content, '<li>'))->toBe(4);
    });
});

describe('profile callouts', function (): void {
    function profilePage(array $orisChips, int $orisUserId = 77): Testable
    {
        $user = actingAsSuperAdmin();
        $profile = UserRaceProfile::factory()->create(['si' => 111, 'oris_id' => '77', 'user_id' => $user->id, 'gender' => 'H']);
        $member = new OrisClubMember($orisUserId, 1077, 'XYZ9999', $orisChips, completePerson());
        app()->instance(OrisSiClient::class, pushableClient([$orisUserId => $member]));

        return Livewire::test(App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile::class, ['record' => $profile->getKey()]);
    }

    it('warns about different chips and offers the sync right there', function (): void {
        profilePage([new SiChipData(999)])
            ->assertSee([__('si-chip.profile.differs_heading'), __('si-chip.profile.sync_action')])
            ->assertDontSee(__('si-chip.profile.not_linked_heading'));
    });

    it('says nothing when the chips match', function (): void {
        profilePage([new SiChipData(111)])
            ->assertDontSee([__('si-chip.profile.differs_heading'), __('si-chip.profile.not_linked_heading')]);
    });

    it('says that the registration was not found in ORIS', function (): void {
        profilePage([new SiChipData(111)], orisUserId: 88)
            ->assertSee(__('si-chip.profile.not_linked_heading'))
            ->assertDontSee(__('si-chip.profile.differs_heading'));
    });
});
