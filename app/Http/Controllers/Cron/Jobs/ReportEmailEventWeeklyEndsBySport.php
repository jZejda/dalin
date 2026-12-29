<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cron\Jobs;

use App\Enums\MailNotificationSection;
use App\Mail\EventWeeklyEndsBySport;
use App\Models\SportEvent;
use App\Models\User;
use App\Services\Mail\NotificationRecipients;
use App\Shared\Helpers\AppHelper;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReportEmailEventWeeklyEndsBySport implements CommonCronJobs
{
    public function run(): void
    {
        $users = User::query()
            ->with('mailSetting')
            ->where('active', '=', 1)
            ->get();

        $notificationRecipients = new NotificationRecipients();

        /** @var User $user */
        foreach ($users as $user) {
            $sportIds = $user->getMailOptions()['week_report_by_sport'] ?? [];

            if (is_array($sportIds) && $sportIds !== []) {
                $eventFirstDateEnd = $this->eventsWithDeadlineThisWeek($sportIds, 'entry_date_1');
                $eventSecondDateEnd = $this->eventsWithDeadlineThisWeek($sportIds, 'entry_date_2');
                $eventThirdDateEnd = $this->eventsWithDeadlineThisWeek($sportIds, 'entry_date_3');

                if ($eventFirstDateEnd->isNotEmpty() || $eventSecondDateEnd->isNotEmpty() || $eventThirdDateEnd->isNotEmpty()) {
                    $contentKey = implode('|', [
                        implode(',', $eventFirstDateEnd->modelKeys()),
                        implode(',', $eventSecondDateEnd->modelKeys()),
                        implode(',', $eventThirdDateEnd->modelKeys()),
                    ]);

                    foreach ($notificationRecipients->claim($user, MailNotificationSection::WeeklySummary, $contentKey) as $recipient) {
                        Mail::to($recipient)
                            ->queue(new EventWeeklyEndsBySport($eventFirstDateEnd, $eventSecondDateEnd, $eventThirdDateEnd));
                    }

                    Log::channel('site')->info('MailWeeklyUserEventSummary mail for user: '.$user->email.' - '.$user->name);
                }
            }
        }
    }

    /**
     * @param array<int, string> $sportIds
     * @return Collection<int, SportEvent>
     */
    private function eventsWithDeadlineThisWeek(array $sportIds, string $deadlineColumn): Collection
    {
        return SportEvent::query()
            ->with('sportDiscipline')
            ->whereIn('sport_id', $sportIds)
            ->whereNotNull($deadlineColumn)
            ->where($deadlineColumn, '>=', Carbon::now()->addDay()->format(AppHelper::DB_DATE_TIME).' 00:00:00')
            ->where($deadlineColumn, '<=', Carbon::now()->addDays(8)->format(AppHelper::DB_DATE_TIME).' 23:59:59')
            ->orderBy($deadlineColumn)
            ->get();
    }
}
