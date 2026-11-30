<?php

declare(strict_types=1);

use App\Filament\Clusters\Config\Resources\Users\Pages\EditUser;
use App\Filament\Clusters\Config\Resources\Users\RelationManagers\UserRaceProfilesRelationManager;
use App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages\EditUserRaceProfile;
use App\Models\UserRaceProfile;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    actingAsSuperAdmin();
    $this->profile = UserRaceProfile::factory()->create(['gender' => 'H', 'email' => 'puvodni@example.com']);
});

dataset('invalid profile e-mails', [
    'not an address' => ['nema'],
    'two addresses' => ['a@example.com, b@example.com'],
    'no top level domain' => ['jan@localhost'],
]);

dataset('valid profile e-mails', [
    'address' => ['zavodnik@example.com', 'zavodnik@example.com'],
    'surrounding spaces' => [' zavodnik@example.com ', 'zavodnik@example.com'],
    'empty' => [null, null],
]);

it('rejects an invalid e-mail on the race profile page', function (string $email): void {
    Livewire::test(EditUserRaceProfile::class, ['record' => $this->profile->getRouteKey()])
        ->fillForm(['email' => $email])
        ->call('save')
        ->assertHasFormErrors(['email']);

    expect($this->profile->refresh()->email)->toBe('puvodni@example.com');
})->with('invalid profile e-mails');

it('saves a valid or empty e-mail on the race profile page', function (?string $email, ?string $stored): void {
    Livewire::test(EditUserRaceProfile::class, ['record' => $this->profile->getRouteKey()])
        ->fillForm(['email' => $email])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->profile->refresh()->email)->toBe($stored);
})->with('valid profile e-mails');

it('rejects an invalid e-mail in the user\'s race profile relation', function (string $email): void {
    Livewire::test(UserRaceProfilesRelationManager::class, ['ownerRecord' => $this->profile->user, 'pageClass' => EditUser::class])
        ->callAction(TestAction::make('edit')->table($this->profile), ['email' => $email])
        ->assertHasFormErrors(['email']);

    expect($this->profile->refresh()->email)->toBe('puvodni@example.com');
})->with('invalid profile e-mails');

it('saves a valid or empty e-mail in the user\'s race profile relation', function (?string $email, ?string $stored): void {
    Livewire::test(UserRaceProfilesRelationManager::class, ['ownerRecord' => $this->profile->user, 'pageClass' => EditUser::class])
        ->callAction(TestAction::make('edit')->table($this->profile), ['email' => $email])
        ->assertHasNoFormErrors();

    expect($this->profile->refresh()->email)->toBe($stored);
})->with('valid profile e-mails');
