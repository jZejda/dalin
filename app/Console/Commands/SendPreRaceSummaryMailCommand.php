<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\EntryStatus;
use App\Mail\PreRaceSummaryMail;
use App\Models\SportEvent;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendPreRaceSummaryMailCommand extends Command
{
    protected $signature = 'mail:pre-race-summary
                            {event_id : ID race}
                            {email : Target e-mail address}';

    protected $description = 'Send pre-race-summary summary, [eventID] [emailAddress]';

    public function handle(): int
    {
        $eventId = (int) $this->argument('event_id');
        $email = $this->argument('email');

        if (! is_string($email)) {
            $this->error('E-mail address must be a string.');

            return self::FAILURE;
        }

        $event = SportEvent::with([
            'userEntry' => fn ($q) => $q->whereIn('entry_status', EntryStatus::activeValues()),
            'userEntry.userRaceProfile',
            'userEntry.sportClassDefinition',
            'sportClasses',
            'sportEventNews' => fn ($q) => $q->orderByDesc('date')->limit(5),
            'sportEventLinks',
        ])->find($eventId);

        if ($event === null) {
            $this->error("Event ID {$eventId} was not found.");

            return self::FAILURE;
        }

        $entries = $event->userEntry;

        if ($entries->isEmpty()) {
            $this->warn("Race '{$event->name}' are no entries.");
        }

        Mail::to($email)->send(new PreRaceSummaryMail($event, $entries, User::query()->where('email', '=', $email)->value('id')));

        $this->info("Email send {$email} for eventID: {$event->name}");

        return self::SUCCESS;
    }
}
