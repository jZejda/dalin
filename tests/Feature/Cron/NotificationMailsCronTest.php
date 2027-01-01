<?php

declare(strict_types=1);

use App\Enums\ContentFormat;
use App\Enums\EntryStatus;
use App\Enums\MailNotificationSection;
use App\Enums\PostStatus;
use App\Filament\Resources\Posts\Jobs\SendNewsMail;
use App\Http\Controllers\Cron\Jobs\ReportEmailEventWeeklyEndsBySport;
use App\Http\Controllers\Cron\Jobs\ReportEmailPreRaceSummary;
use App\Jobs\SendNewPostsEmailJob;
use App\Jobs\SendSportEventEntryEndingEmailJob;
use App\Mail\EventEntryEnds;
use App\Mail\EventWeeklyEndsBySport;
use App\Mail\NewPost;
use App\Mail\NewPosts;
use App\Mail\PreRaceSummaryMail;
use App\Models\Post;
use App\Models\SportClassDefinition;
use App\Models\SportEvent;
use App\Models\User;
use App\Models\UserEntry;
use App\Models\UserRaceProfile;
use App\Models\UserSetting;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    Mail::fake();
});

/**
 * @param array<string, mixed> $options
 */
function notificationUser(array $options, bool $active = true): User
{
    $user = User::factory()->create(['active' => $active]);

    // Other setting rows exist for most users and must not shadow the mail one
    UserSetting::query()->create(['user_id' => $user->id, 'type' => UserSetting::USER_EVENT_FILTERS_NAME, 'options' => ['event_filters' => []]]);
    UserSetting::query()->create(['user_id' => $user->id, 'type' => 'usersAllowSignForRace', 'options' => ['users_allow_sign_up_for_race' => []]]);
    UserSetting::query()->create(['user_id' => $user->id, 'type' => UserSetting::TYPE_MAIL, 'options' => $options]);

    return $user;
}

function notificationPost(string $title, PostStatus $status, User $author): Post
{
    return Post::query()->create([
        'title' => $title,
        'content' => 'Obsah novinky',
        'content_mode' => ContentFormat::Markdown,
        'private' => $status,
        'user_id' => $author->id,
    ]);
}

function preRaceEntry(SportEvent $event, User $user, EntryStatus $status = EntryStatus::Create): UserEntry
{
    $definition = SportClassDefinition::query()->firstOrCreate(
        ['sport_id' => $event->sport_id, 'name' => 'H21'],
        ['age_from' => 21, 'age_to' => 34, 'gender' => 'M'],
    );
    $profile = UserRaceProfile::factory()->create(['user_id' => $user->id]);

    return UserEntry::query()->create([
        'sport_event_id' => $event->id,
        'class_definition_id' => $definition->id,
        'user_race_profile_id' => $profile->id,
        'class_name' => 'H21',
        'entry_status' => $status->value,
        'rent_si' => false,
        'entry_created' => now(),
    ]);
}

it('sends each post in exactly one news digest, even when the job runs repeatedly', function (): void {
    $user = notificationUser(['news' => ['0', '1'], 'news_time_trigger' => 8]);

    $this->travelTo(now()->subDay()->setTime(20, 15));
    notificationPost('Souboj v H45 rozhodlo 58 sekund', PostStatus::Public, $user);

    // Trigger hour, run twice (the scheduler URL used to fire at :00 and :30)
    $this->travelTo(now()->addDay()->setTime(8, 0));
    (new SendNewPostsEmailJob())->handle();
    $this->travelTo(now()->setTime(8, 30));
    (new SendNewPostsEmailJob())->handle();

    // Next day the same post is no longer in the window
    $this->travelTo(now()->addDay()->setTime(8, 0));
    (new SendNewPostsEmailJob())->handle();

    // Count only this subscriber's digests — the DB may hold other subscribers with the same trigger hour
    expect(Mail::queued(NewPosts::class, fn (NewPosts $mail): bool => $mail->hasTo($user->email)))->toHaveCount(1);
});

it('matches a single-digit news trigger hour and respects the public/internal choice', function (): void {
    $publicOnly = notificationUser(['news' => ['0'], 'news_time_trigger' => 7]);
    $legacyPadded = notificationUser(['news' => ['1'], 'news_time_trigger' => '07']);

    $this->travelTo(now()->setTime(6, 10));
    notificationPost('Interní: sraz na soustředění', PostStatus::Private, $publicOnly);

    $this->travelTo(now()->setTime(7, 0));
    (new SendNewPostsEmailJob())->handle();

    expect(Mail::queued(NewPosts::class, fn (NewPosts $mail): bool => $mail->hasTo($legacyPadded->email)))->toHaveCount(1)
        ->and(Mail::queued(NewPosts::class, fn (NewPosts $mail): bool => $mail->hasTo($publicOnly->email)))->toBeEmpty();
});

it('leaves a post mailed out manually out of the news digest', function (): void {
    $subscriber = notificationUser(['news' => ['0', '1'], 'news_time_trigger' => 17]);
    $author = User::factory()->create();

    // A fixed future day keeps demo posts in the testing DB out of the digest window
    $this->travelTo(Carbon::parse('2031-03-04 09:10'));
    $mailedPost = notificationPost('Důležité: změna termínu oddílového soustředění', PostStatus::Public, $author);
    $digestPost = notificationPost('Výsledky Jihomoravského žebříčku', PostStatus::Public, $author);
    $updatedAt = $mailedPost->updated_at;

    $this->travelTo(now()->setTime(10, 0));
    (new SendNewsMail($mailedPost, $mailedPost->title, 2))->send();

    expect($mailedPost->fresh()->news_mailed_at)->not->toBeNull()
        ->and($mailedPost->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();

    $this->travelTo(now()->setTime(17, 0));
    (new SendNewPostsEmailJob())->handle();

    Mail::assertQueued(NewPost::class, fn (NewPost $mail): bool => $mail->hasTo($subscriber->email));
    Mail::assertQueued(
        NewPosts::class,
        fn (NewPosts $mail): bool => $mail->hasTo($subscriber->email)
            && str_contains($mail->render(), $digestPost->title)
            && !str_contains($mail->render(), $mailedPost->title),
    );
});

it('skips the news digest when every post in the window was mailed out manually', function (): void {
    $subscriber = notificationUser(['news' => ['0', '1'], 'news_time_trigger' => 17]);

    $this->travelTo(Carbon::parse('2031-03-04 09:10'));
    $post = notificationPost('Důležité: změna termínu oddílového soustředění', PostStatus::Public, User::factory()->create());

    (new SendNewsMail($post, $post->title, 2))->send();

    $this->travelTo(now()->setTime(17, 0));
    (new SendNewPostsEmailJob())->handle();

    Mail::assertNotQueued(NewPosts::class);
    Mail::assertQueued(NewPost::class, fn (NewPost $mail): bool => $mail->hasTo($subscriber->email));
});

it('skips inactive users in the news digest', function (): void {
    notificationUser(['news' => ['0', '1'], 'news_time_trigger' => 9], active: false);

    $this->travelTo(now()->setTime(8, 10));
    notificationPost('Výsledky oblastního žebříčku', PostStatus::Public, User::factory()->create());

    $this->travelTo(now()->setTime(9, 0));
    (new SendNewPostsEmailJob())->handle();

    Mail::assertNothingQueued();
});

it('sends the pre-race summary from the mail setting row, once per trigger hour', function (): void {
    $this->travelTo(now()->setTime(22, 42));
    $user = notificationUser([
        'pre_race_summary_enabled' => true,
        'pre_race_summary_days_before' => 1,
        'pre_race_summary_time_trigger' => 22,
    ]);
    $event = SportEvent::factory()->create(['name' => 'Oblastní žebříček Testov', 'date' => now()->addDay()->toDateString()]);
    preRaceEntry($event, $user);

    (new ReportEmailPreRaceSummary())->run();
    (new ReportEmailPreRaceSummary())->run();

    Mail::assertSentCount(1);
    Mail::assertSent(PreRaceSummaryMail::class);
});

it('does not send the pre-race summary when it is disabled', function (): void {
    $this->travelTo(now()->setTime(17, 42));
    $user = notificationUser(['pre_race_summary_enabled' => false, 'pre_race_summary_time_trigger' => 17]);
    $event = SportEvent::factory()->create(['date' => now()->addDay()->toDateString()]);
    preRaceEntry($event, $user);

    (new ReportEmailPreRaceSummary())->run();

    Mail::assertNothingSent();
});

it('does not send the pre-race summary when every entry of the user is cancelled', function (): void {
    $this->travelTo(now()->setTime(17, 42));
    $user = notificationUser(['pre_race_summary_enabled' => true, 'pre_race_summary_time_trigger' => 17]);
    $event = SportEvent::factory()->create(['date' => now()->addDay()->toDateString()]);
    preRaceEntry($event, $user, EntryStatus::Cancel);

    (new ReportEmailPreRaceSummary())->run();

    Mail::assertNothingSent();
});

it('lists only active entries in the pre-race summary', function (): void {
    $this->travelTo(now()->setTime(17, 42));
    $user = notificationUser(['pre_race_summary_enabled' => true, 'pre_race_summary_time_trigger' => 17]);
    $event = SportEvent::factory()->create(['date' => now()->addDay()->toDateString()]);
    $cancelled = preRaceEntry($event, $user, EntryStatus::Cancel);
    $active = preRaceEntry($event, $user, EntryStatus::Edit);

    (new ReportEmailPreRaceSummary())->run();

    Mail::assertSent(PreRaceSummaryMail::class, function (PreRaceSummaryMail $mail) use ($active, $cancelled): bool {
        $entryIds = (fn (): array => $this->entries->pluck('id')->all())->call($mail);

        return $entryIds === [$active->id] && !in_array($cancelled->id, $entryIds, true);
    });
});

it('sends the weekly report for any selected sport, not only the first one', function (): void {
    $event = SportEvent::factory()->create(['entry_date_1' => now()->addDays(3)]);
    $user = notificationUser(['week_report_by_sport' => [(string) $event->sport_id]]);

    (new ReportEmailEventWeeklyEndsBySport())->run();

    Mail::assertQueued(EventWeeklyEndsBySport::class, fn (EventWeeklyEndsBySport $mail): bool => $mail->hasTo($user->email));
});

it('matches a single-digit entry deadline trigger hour', function (): void {
    $this->travelTo(now()->setTime(8, 0));
    $event = SportEvent::factory()->create(['entry_date_1' => now()->addDays(3)->setTime(12, 0)]);
    $user = notificationUser([
        'sport' => [(string) $event->sport_id],
        'sport_time_trigger' => 8,
        'days_before_event_entry_ends' => 3,
    ]);

    (new SendSportEventEntryEndingEmailJob())->handle();

    Mail::assertQueued(EventEntryEnds::class, fn (EventEntryEnds $mail): bool => $mail->hasTo($user->email));
});

/**
 * Runs the sender of the given section for users subscribed to it.
 *
 * @param array<int, array{all: bool, profiles: list<string|null>}> $accounts
 * @return array{class: class-string, users: list<User>}
 */
function runNotificationSection(MailNotificationSection $section, array $accounts): array
{
    // A fixed future day keeps demo data in the testing DB out of the way
    Carbon::setTestNow(Carbon::parse('2031-03-04 08:00'));

    $event = SportEvent::factory()->create([
        'date' => now()->addDay()->toDateString(),
        'entry_date_1' => now()->addDays(3)->setTime(12, 0),
    ]);
    $post = notificationPost('Pozvánka na oddílový závod', PostStatus::Public, User::factory()->create(['active' => false]));
    $post->forceFill(['created_at' => now()->subHours(2)])->save();

    $users = [];

    foreach ($accounts as $account) {
        $user = notificationUser([
            'news' => ['0', '1'],
            'news_time_trigger' => 8,
            'sport' => [(string) $event->sport_id],
            'sport_time_trigger' => 8,
            'days_before_event_entry_ends' => 3,
            'week_report_by_sport' => [(string) $event->sport_id],
            'pre_race_summary_enabled' => true,
            'pre_race_summary_days_before' => 1,
            'pre_race_summary_time_trigger' => 8,
            $section->value => $account['all'],
        ]);
        preRaceEntry($event, $user)->userRaceProfile?->update(['email' => $user->email]);

        foreach ($account['profiles'] as $email) {
            UserRaceProfile::factory()->create(['user_id' => $user->id, 'email' => $email]);
        }

        $users[] = $user;
    }

    match ($section) {
        MailNotificationSection::News => (new SendNewPostsEmailJob())->handle(),
        MailNotificationSection::EntryDeadline => (new SendSportEventEntryEndingEmailJob())->handle(),
        MailNotificationSection::WeeklySummary => (new ReportEmailEventWeeklyEndsBySport())->run(),
        MailNotificationSection::PreRaceSummary => (new ReportEmailPreRaceSummary())->run(),
    };

    return ['class' => match ($section) {
        MailNotificationSection::News => NewPosts::class,
        MailNotificationSection::EntryDeadline => EventEntryEnds::class,
        MailNotificationSection::WeeklySummary => EventWeeklyEndsBySport::class,
        MailNotificationSection::PreRaceSummary => PreRaceSummaryMail::class,
    }, 'users' => $users];
}

/** How many mails of the class went to the address, sent and queued together. */
function mailsTo(string $class, string $email): int
{
    $filter = fn (object $mail): bool => $mail->hasTo($email);

    return Mail::sent($class, $filter)->count() + Mail::queued($class, $filter)->count();
}

it('mails each address of the user once when the section goes to all addresses', function (MailNotificationSection $section): void {
    ['class' => $class, 'users' => [$user]] = runNotificationSection($section, [
        ['all' => true, 'profiles' => ['deti@example.com', ' Deti@Example.com ', 'babicka@example.com', null, 'nemá']],
    ]);

    expect(mailsTo($class, $user->email))->toBe(1)
        ->and(mailsTo($class, 'deti@example.com'))->toBe(1)
        ->and(mailsTo($class, 'babicka@example.com'))->toBe(1)
        ->and(Mail::sent($class)->count() + Mail::queued($class)->count())->toBe(3);
})->with(MailNotificationSection::cases());

it('mails only the account when the section does not go to all addresses', function (MailNotificationSection $section): void {
    ['class' => $class, 'users' => [$user]] = runNotificationSection($section, [
        ['all' => false, 'profiles' => ['deti@example.com']],
    ]);

    expect(mailsTo($class, $user->email))->toBe(1)
        ->and(mailsTo($class, 'deti@example.com'))->toBe(0);
})->with(MailNotificationSection::cases());

it('mails an address shared by two accounts the same content only once', function (MailNotificationSection $section): void {
    ['class' => $class, 'users' => $users] = runNotificationSection($section, [
        ['all' => true, 'profiles' => ['deti@example.com']],
        ['all' => true, 'profiles' => ['deti@example.com']],
    ]);

    expect(mailsTo($class, 'deti@example.com'))->toBe(1)
        ->and(mailsTo($class, $users[0]->email))->toBe(1)
        ->and(mailsTo($class, $users[1]->email))->toBe(1);
})->with([
    MailNotificationSection::News,
    MailNotificationSection::EntryDeadline,
    MailNotificationSection::WeeklySummary,
]);

it('sends an address shared by two accounts both pre-race summaries, as their entries differ', function (): void {
    ['class' => $class] = runNotificationSection(MailNotificationSection::PreRaceSummary, [
        ['all' => true, 'profiles' => ['deti@example.com']],
        ['all' => true, 'profiles' => ['deti@example.com']],
    ]);

    expect(mailsTo($class, 'deti@example.com'))->toBe(2);
});

it('sends the pre-race summary to the account, not to the entered profile, unless all addresses are on', function (): void {
    $this->travelTo(now()->setTime(17, 42));
    $user = notificationUser(['pre_race_summary_enabled' => true, 'pre_race_summary_time_trigger' => 17]);
    $event = SportEvent::factory()->create(['date' => now()->addDay()->toDateString()]);
    preRaceEntry($event, $user)->userRaceProfile?->update(['email' => 'zavodnik@example.com']);

    (new ReportEmailPreRaceSummary())->run();

    expect(mailsTo(PreRaceSummaryMail::class, $user->email))->toBe(1)
        ->and(mailsTo(PreRaceSummaryMail::class, 'zavodnik@example.com'))->toBe(0);
});

it('sends the pre-race summary to the remaining addresses and users when one address is rejected', function (): void {
    // The real mailer with the array transport, so that a rejected address throws as it does with SMTP
    Mail::swap(new MailManager(app()));
    config(['mail.default' => 'array']);

    $delivered = [];
    Event::listen(MessageSending::class, function (MessageSending $event) use (&$delivered): void {
        $address = $event->message->getTo()[0]->getAddress();

        if ($address === 'odmitnuta@example.com') {
            throw new TransportException('550 mailbox unavailable');
        }

        $delivered[] = $address;
    });

    ['users' => [$first, $second]] = runNotificationSection(MailNotificationSection::PreRaceSummary, [
        ['all' => true, 'profiles' => ['odmitnuta@example.com', 'deti@example.com']],
        ['all' => false, 'profiles' => []],
    ]);

    expect($delivered)->toEqualCanonicalizing([$first->email, 'deti@example.com', $second->email]);
});

it('leaves inactive race profiles out', function (): void {
    $user = notificationUser([MailNotificationSection::News->value => true]);
    UserRaceProfile::factory()->inactive()->create(['user_id' => $user->id, 'email' => 'neaktivni@example.com']);

    (new SendNewsMail(notificationPost('Novinka', PostStatus::Public, $user), 'Novinka', 2))->send();

    expect(mailsTo(NewPost::class, $user->email))->toBe(1)
        ->and(mailsTo(NewPost::class, 'neaktivni@example.com'))->toBe(0);
});

it('mails a manually sent post to the race profile addresses in the account locale', function (): void {
    $user = notificationUser([MailNotificationSection::News->value => true]);
    $user->update(['locale' => 'en']);
    UserRaceProfile::factory()->count(2)->create(['user_id' => $user->id, 'email' => 'child@example.com']);

    (new SendNewsMail(notificationPost('Club news', PostStatus::Public, $user), 'Club news', 2))->send();

    $mails = Mail::queued(NewPost::class, fn (NewPost $mail): bool => $mail->hasTo('child@example.com'));

    expect($mails)->toHaveCount(1)
        ->and($mails->first()->locale)->toBe('en');
});
