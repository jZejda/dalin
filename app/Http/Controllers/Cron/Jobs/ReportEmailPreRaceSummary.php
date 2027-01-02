<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cron\Jobs;

use App\Enums\EntryStatus;
use App\Enums\MailNotificationSection;
use App\Enums\SportEventTransportType;
use App\Mail\PreRaceSummaryMail;
use App\Models\AppSetting;
use App\Models\SportEvent;
use App\Models\TransportOffer;
use App\Models\User;
use App\Models\UserEntry;
use App\Services\Mail\NotificationRecipients;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ReportEmailPreRaceSummary implements CommonCronJobs
{
    private const int MAX_DAYS_BEFORE = 14;

    public function run(): void
    {
        $notificationRecipients = new NotificationRecipients();

        for ($daysBefore = 1; $daysBefore <= self::MAX_DAYS_BEFORE; $daysBefore++) {
            $targetDate = now()->addDays($daysBefore)->toDateString();

            // Cancelled entries stay in the table, so they must not count as being entered
            $activeEntries = static fn (Builder $query): Builder => $query->whereIn('entry_status', EntryStatus::activeValues());

            $events = SportEvent::whereDate('date', $targetDate)
                ->whereHas('userEntry', $activeEntries)
                ->with([
                    'userEntry' => $activeEntries,
                    'userEntry.userRaceProfile.user.mailSetting',
                    'userEntry.sportClassDefinition',
                    'sportClasses',
                    'sportEventNews' => fn ($q) => $q->orderByDesc('date')->limit(5),
                    'sportEventLinks',
                ])
                ->get();

            foreach ($events as $event) {
                /** @var array<int, list<UserEntry>> $entriesByUser */
                $entriesByUser = [];
                /** @var array<int, User|null> $users */
                $users = [];

                foreach ($event->userEntry as $entry) {
                    $userId = $entry->userRaceProfile?->user_id;
                    if ($userId === null) {
                        continue;
                    }
                    $entriesByUser[$userId][] = $entry;
                    $users[$userId] = $entry->userRaceProfile->user;
                }

                // A driver does not have to be entered, e.g. a parent or a coach
                foreach ($this->drivers($event) as $driver) {
                    $entriesByUser[$driver->id] ??= [];
                    $users[$driver->id] = $driver;
                }

                foreach ($entriesByUser as $userId => $entries) {
                    $user = $users[$userId] ?? null;

                    if ($user === null || !$user->isActive()) {
                        continue;
                    }

                    $options = $user->getMailOptions();

                    if (!($options['pre_race_summary_enabled'] ?? false)) {
                        continue;
                    }
                    if ((int) ($options['pre_race_summary_days_before'] ?? 1) !== $daysBefore) {
                        continue;
                    }
                    if ((int) ($options['pre_race_summary_time_trigger'] ?? 17) !== now()->hour) {
                        continue;
                    }

                    // The hourly cron URL may be hit more than once within the trigger hour
                    if (!Cache::add(self::sentCacheKey($event, $user->id), true, now()->addDays(2))) {
                        continue;
                    }

                    $contentKey = $event->id.':'.($entries !== [] ? collect($entries)->pluck('id')->implode(',') : 'driver-'.$user->id);

                    foreach ($notificationRecipients->claim($user, MailNotificationSection::PreRaceSummary, $contentKey) as $recipient) {
                        // Sent synchronously: one rejected address must not cost the others their mail
                        try {
                            Mail::to($recipient)->send(new PreRaceSummaryMail($event, collect($entries), $user->id));
                        } catch (Throwable $e) {
                            Log::channel('site')->warning('PreRaceSummary mail failed: '.$e->getMessage(), [
                                'user_id' => $user->id,
                                'sport_event_id' => $event->id,
                            ]);
                        }
                    }

                    Log::channel('site')->info('PreRaceSummary mail for user: ' . $user->email);
                }
            }
        }
    }

    /**
     * Accounts with an active transport offer for the event.
     *
     * @return list<User>
     */
    private function drivers(SportEvent $event): array
    {
        if (! AppSetting::isTransportModuleEnabled() || $event->transport_type === SportEventTransportType::None) {
            return [];
        }

        return array_values($event->transportOffers()
            ->active()
            ->with('user.mailSetting')
            ->get()
            ->map(fn (TransportOffer $offer): ?User => $offer->user)
            ->filter()
            ->all());
    }

    private static function sentCacheKey(SportEvent $event, int $userId): string
    {
        return sprintf('mail:pre-race-summary:%d:%d:%s', $event->id, $userId, now()->toDateString());
    }
}
