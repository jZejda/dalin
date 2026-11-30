<?php

declare(strict_types=1);

use App\Enums\AppRoles;
use App\Filament\Actions\HelpLinkAction;
use App\Filament\Pages\Actions\UserSendMail;
use App\Filament\Pages\Jobs\SendUserMail;
use App\Filament\Pages\UserSettings;
use App\Mail\UserAppNotification;
use App\Models\User;
use App\Models\UserRaceProfile;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    foreach ([AppRoles::Member, AppRoles::EventMaster] as $role) {
        Role::firstOrCreate(['name' => $role->value, 'guard_name' => 'web']);
    }

    $this->member = User::factory()->create()->assignRole(AppRoles::Member->value);
    $this->eventMaster = User::factory()->create()->assignRole([AppRoles::Member->value, AppRoles::EventMaster->value]);
    $this->withoutRole = User::factory()->create();
    $this->inactiveMember = User::factory()->create(['active' => false])->assignRole(AppRoles::Member->value);
});

function recipientIds(array $targets): array
{
    return (new SendUserMail('Předmět', 'Obsah', null, $targets))->recipientsQuery()->pluck('id')->all();
}

it('selects every active user for the "all" target, including users without a role', function (): void {
    $ids = recipientIds([SendUserMail::TARGET_ALL]);

    expect($ids)
        ->toContain($this->member->id, $this->eventMaster->id, $this->withoutRole->id)
        ->not->toContain($this->inactiveMember->id)
        ->and(count($ids))->toBe(User::query()->where('active', 1)->count());
});

it('selects only active users with the chosen role', function (): void {
    expect(recipientIds([AppRoles::EventMaster->value]))
        ->toContain($this->eventMaster->id)
        ->not->toContain($this->member->id, $this->withoutRole->id, $this->inactiveMember->id);
});

it('mails a user with several selected roles only once', function (): void {
    $ids = recipientIds([AppRoles::Member->value, AppRoles::EventMaster->value]);

    expect(array_count_values($ids)[$this->eventMaster->id])->toBe(1)
        ->and($ids)->not->toContain($this->inactiveMember->id);
});

it('queues the mail to each recipient and returns their count', function (): void {
    Mail::fake();

    $count = (new SendUserMail('Předmět', 'Obsah', null, [AppRoles::EventMaster->value]))->send();

    expect($count)->toBe(User::query()->where('active', 1)->role(AppRoles::EventMaster->value)->count());
    Mail::assertQueued(UserAppNotification::class, fn (UserAppNotification $mail): bool => $mail->hasTo($this->eventMaster->email));
    Mail::assertNotQueued(UserAppNotification::class, fn (UserAppNotification $mail): bool => $mail->hasTo($this->inactiveMember->email));
});

function recipientEmails(array $targets): array
{
    return (new SendUserMail('Předmět', 'Obsah', null, $targets))->recipients()->pluck('email')->all();
}

it('adds addresses of active race profiles of active users', function (): void {
    UserRaceProfile::factory()->create(['user_id' => $this->member->id, 'email' => 'dite@example.com']);
    UserRaceProfile::factory()->inactive()->create(['user_id' => $this->member->id, 'email' => 'neaktivni-profil@example.com']);
    UserRaceProfile::factory()->create(['user_id' => $this->inactiveMember->id, 'email' => 'profil-neaktivniho@example.com']);

    expect(recipientEmails([SendUserMail::TARGET_ALL_WITH_RACE_PROFILES]))
        ->toContain($this->member->email, $this->withoutRole->email, 'dite@example.com')
        ->not->toContain($this->inactiveMember->email, 'neaktivni-profil@example.com', 'profil-neaktivniho@example.com')
        ->and(recipientEmails([SendUserMail::TARGET_ALL]))->not->toContain('dite@example.com');
});

it('mails every unique address only once', function (): void {
    Mail::fake();
    UserRaceProfile::factory()->create(['user_id' => $this->member->id, 'email' => Str::upper($this->member->email)]);
    UserRaceProfile::factory()->create(['user_id' => $this->member->id, 'email' => 'rodic@example.com']);
    UserRaceProfile::factory()->create(['user_id' => $this->eventMaster->id, 'email' => ' Rodic@Example.com ']);

    $targets = [SendUserMail::TARGET_ALL, SendUserMail::TARGET_ALL_WITH_RACE_PROFILES, AppRoles::Member->value];
    $emails = array_map(Str::lower(...), recipientEmails($targets));
    $count = (new SendUserMail('Předmět', 'Obsah', null, $targets))->send();

    expect($emails)->toBe(array_values(array_unique($emails)))
        ->toContain('rodic@example.com', Str::lower($this->member->email))
        ->and($count)->toBe(count($emails));
    Mail::assertQueuedCount($count);
    expect(Mail::queued(UserAppNotification::class, fn (UserAppNotification $mail): bool => $mail->hasTo('rodic@example.com')))
        ->toHaveCount(1);
});

it('skips empty and invalid race profile addresses', function (?string $email): void {
    $usersOnly = count(recipientEmails([SendUserMail::TARGET_ALL]));
    UserRaceProfile::factory()->create(['user_id' => $this->member->id, 'email' => $email]);

    expect(recipientEmails([SendUserMail::TARGET_ALL_WITH_RACE_PROFILES]))->toHaveCount($usersOnly);
})->with([
    'missing' => [null],
    'empty' => [''],
    'not an address' => ['nemá'],
    'two addresses' => ['a@example.com, b@example.com'],
    'no top level domain' => ['jan@localhost'],
]);

it('localizes the mail to a race profile address by the account locale', function (): void {
    Mail::fake();
    $this->member->update(['locale' => 'en']);
    UserRaceProfile::factory()->create(['user_id' => $this->member->id, 'email' => 'child@example.com']);

    (new SendUserMail('Subject', 'Content', null, [SendUserMail::TARGET_ALL_WITH_RACE_PROFILES]))->send();

    Mail::assertQueued(
        UserAppNotification::class,
        fn (UserAppNotification $mail): bool => $mail->hasTo('child@example.com') && $mail->locale === 'en',
    );
});

it('builds a help link to a docs page anchor', function (): void {
    expect(HelpLinkAction::to('stranka-uzivatelska-nastaveni', 'komu-se-e-mail-pošle')->getUrl())
        ->toBe('https://docs.dalin.cz/napoveda/stranka-uzivatelska-nastaveni#komu-se-e-mail-po%C5%A1le')
        ->and(HelpLinkAction::to('stranka-finance')->getUrl())
        ->toBe('https://docs.dalin.cz/napoveda/stranka-finance');
});

it('sends the mail to all active users from the admin modal', function (): void {
    Mail::fake();
    actingAsSuperAdmin();

    Livewire::test(UserSettings::class)
        ->callAction('sendUserNotification', [
            'subject' => 'Klubová schůze',
            'replyTo' => 'predseda@example.com',
            'targetUsers' => [SendUserMail::TARGET_ALL],
            'content' => 'Zveme vás na klubovou schůzi.',
        ])
        ->assertHasNoActionErrors()
        ->assertNotified(__('filament/user-setting.actions.send_mail.notification_title'));

    Mail::assertQueued(UserAppNotification::class, fn (UserAppNotification $mail): bool => $mail->hasTo($this->withoutRole->email));
    Mail::assertQueuedCount(User::query()->where('active', 1)->count());
});

it('warns instead of reporting success when no active user matches', function (): void {
    Mail::fake();
    actingAsSuperAdmin();
    Role::firstOrCreate(['name' => AppRoles::Redactor->value, 'guard_name' => 'web']);
    // Only an inactive redactor exists (rolled back by DatabaseTransactions)
    User::role(AppRoles::Redactor->value)->update(['active' => false]);
    User::factory()->create(['active' => false])->assignRole(AppRoles::Redactor->value);

    Livewire::test(UserSettings::class)
        ->callAction('sendUserNotification', [
            'subject' => 'Redakční porada',
            'replyTo' => null,
            'targetUsers' => [AppRoles::Redactor->value],
            'content' => 'Porada redaktorů.',
        ])
        ->assertHasNoActionErrors()
        ->assertNotified(__('filament/user-setting.actions.send_mail.notification_empty_title'));

    Mail::assertNothingQueued();
});

it('lets only the sender roles send the e-mail', function (AppRoles $role, bool $canSend): void {
    Role::firstOrCreate(['name' => $role->value, 'guard_name' => 'web']);

    expect(UserSendMail::canSend(User::factory()->create()->assignRole($role->value)))->toBe($canSend);
})->with([
    'super admin' => [AppRoles::SuperAdmin, true],
    'event master' => [AppRoles::EventMaster, true],
    'billing specialist' => [AppRoles::BillingSpecialist, true],
    'event organizer' => [AppRoles::EventOrganizer, true],
    'redactor' => [AppRoles::Redactor, false],
    'member' => [AppRoles::Member, false],
]);

it('labels the target groups by the role names used across the app', function (): void {
    actingAsSuperAdmin();

    Livewire::test(UserSettings::class)
        ->mountAction('sendUserNotification')
        ->assertFormFieldExists('targetUsers', 'mountedActionSchema0', function (Select $field): bool {
            return $field->getOptions()[AppRoles::BillingSpecialist->value] === AppRoles::BillingSpecialist->getLabel()
                && $field->getOptions()[SendUserMail::TARGET_ALL] === __('filament/user-setting.actions.send_mail.target_users_all');
        });
});
