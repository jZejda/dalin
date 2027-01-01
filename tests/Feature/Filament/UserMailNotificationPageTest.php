<?php

declare(strict_types=1);

use App\Enums\MailNotificationSection;
use App\Filament\Clusters\Other\Pages\UserMailNotification;
use App\Filament\Clusters\Other\Pages\UserPreferences;
use App\Models\SportList;
use App\Models\User;
use App\Models\UserRaceProfile;
use App\Models\UserSetting;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function storedMailOptions(User $user): array
{
    return UserSetting::query()
        ->where('user_id', '=', $user->id)
        ->where('type', '=', UserSetting::TYPE_MAIL)
        ->sole()
        ->options;
}

it('serves the e-mail settings and the remaining settings on separate pages', function (): void {
    actingAsSuperAdmin();

    $this->get('/admin/other/mail-notifications')
        ->assertOk()
        ->assertSee(__('user-mail-notification.sections.news.heading'));

    $this->get('/admin/other/user-settings')
        ->assertOk()
        ->assertSee(__('user-mail-notification.tabs.calendar'))
        ->assertDontSee(__('user-mail-notification.sections.news.heading'));
});

it('guards both pages by the original permission', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    expect(UserMailNotification::canAccess())->toBeFalse()
        ->and(UserPreferences::canAccess())->toBeFalse();

    Permission::findOrCreate('View:UserMailNotification', 'web');
    $user->givePermissionTo('View:UserMailNotification');

    expect(UserMailNotification::canAccess())->toBeTrue()
        ->and(UserPreferences::canAccess())->toBeTrue();
});

it('loads the stored lists into toggles and saves them back in the same format', function (): void {
    $user = actingAsSuperAdmin();
    $sports = SportList::query()->orderBy('id')->take(2)->pluck('id');

    if ($sports->count() < 2) {
        $sports = collect([
            SportList::query()->create(['short_name' => 'OB'])->id,
            SportList::query()->create(['short_name' => 'LOB'])->id,
        ]);
    }

    [$first, $second] = $sports->all();

    UserSetting::query()->create([
        'user_id' => $user->id,
        'type' => UserSetting::TYPE_MAIL,
        'options' => ['news' => ['1'], 'sport' => [(string) $first], 'week_report_by_sport' => []],
    ]);

    Livewire::test(UserMailNotification::class)
        ->assertSet('news.0', false)
        ->assertSet('news.1', true)
        ->assertSet("sport.{$first}", true)
        ->assertSet("sport.{$second}", false)
        ->set("sport.{$first}", false)
        ->set("sport.{$second}", true)
        ->call('submit')
        ->assertHasNoErrors();

    expect(storedMailOptions($user))
        ->toMatchArray(['news' => ['1'], 'sport' => [(string) $second], 'week_report_by_sport' => []]);
});

it('saves the all addresses choice of each section separately', function (): void {
    $user = actingAsSuperAdmin();

    Livewire::test(UserMailNotification::class)
        ->assertSet(MailNotificationSection::News->value, false)
        ->set(MailNotificationSection::WeeklySummary->value, true)
        ->call('submit')
        ->assertHasNoErrors();

    expect(storedMailOptions($user))->toMatchArray([
        MailNotificationSection::News->value => false,
        MailNotificationSection::EntryDeadline->value => false,
        MailNotificationSection::WeeklySummary->value => true,
        MailNotificationSection::PreRaceSummary->value => false,
    ]);

    // A new request loads the user anew, without the cached relation
    $this->actingAs($user->fresh());

    Livewire::test(UserMailNotification::class)
        ->assertSet(MailNotificationSection::WeeklySummary->value, true);
});

it('turns on every section from the header without saving', function (): void {
    $user = actingAsSuperAdmin();

    $page = Livewire::test(UserMailNotification::class)->callAction('enableAllEmails');

    foreach (MailNotificationSection::cases() as $section) {
        $page->assertSet($section->value, true);
    }

    expect(UserSetting::query()->where('user_id', '=', $user->id)->exists())->toBeFalse();
});

it('shows which addresses the e-mails will go to', function (): void {
    $user = actingAsSuperAdmin();

    Livewire::test(UserMailNotification::class)
        ->assertSee(__('user-mail-notification.all_emails.only_account', ['email' => $user->email]));

    UserRaceProfile::factory()->count(2)->create(['user_id' => $user->id, 'email' => 'deti@example.com']);

    Livewire::test(UserMailNotification::class)
        ->assertSee(__('user-mail-notification.all_emails.addresses', ['emails' => $user->email.', deti@example.com']));
});

it('describes the choices and names a known sport in full', function (): void {
    actingAsSuperAdmin();
    SportList::query()->firstOrCreate(['short_name' => 'OB']);
    SportList::query()->create(['short_name' => 'XYZ']);

    Livewire::test(UserMailNotification::class)
        ->assertSee(__('user-mail-notification.form.news_option_public_helper'))
        ->assertSee(__('user-mail-notification.sport_names.OB'))
        ->assertSee('XYZ')
        ->assertDontSee('user-mail-notification.sport_names');
});
