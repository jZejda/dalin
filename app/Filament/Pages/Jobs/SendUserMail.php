<?php

declare(strict_types=1);

namespace App\Filament\Pages\Jobs;

use App\Mail\UserAppNotification;
use App\Models\User;
use App\Models\UserRaceProfile;
use App\Services\Mail\MailRecipient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class SendUserMail
{
    /** Pseudo-target selecting every active user regardless of their roles (incl. users without a role). */
    public const string TARGET_ALL = 'all';

    /** Pseudo-target: every active user plus the addresses on their active race profiles. */
    public const string TARGET_ALL_WITH_RACE_PROFILES = 'all_with_race_profiles';

    /**
     * @param array<int, string> $targetUsers role names (AppRoles values) and/or TARGET_* constants
     * @param User|null $sender who wrote the message; shown as the sender in the e-mail
     */
    public function __construct(
        private readonly string $subject,
        private readonly string $content,
        private readonly ?string $replyTo,
        private readonly array $targetUsers,
        private readonly ?User $sender = null,
    ) {
    }

    /**
     * Active users matching the selected target groups; inactive accounts never get the e-mail.
     *
     * @return Builder<User>
     */
    public function recipientsQuery(): Builder
    {
        $query = User::query()->where('active', '=', 1);

        if (array_intersect([self::TARGET_ALL, self::TARGET_ALL_WITH_RACE_PROFILES], $this->targetUsers) !== []) {
            return $query;
        }

        return $query->whereHas('roles', function (Builder $q): void {
            $q->whereIn('name', $this->targetUsers);
        });
    }

    /**
     * One recipient per unique e-mail address (case-insensitive). User accounts go first, so an address
     * shared with a race profile is mailed to the account.
     *
     * @return Collection<int, User|MailRecipient>
     */
    public function recipients(): Collection
    {
        /** @var Collection<int, User|MailRecipient> $recipients */
        $recipients = $this->recipientsQuery()->get()->toBase();

        if (in_array(self::TARGET_ALL_WITH_RACE_PROFILES, $this->targetUsers, true)) {
            $recipients = $recipients->concat($this->raceProfileRecipients());
        }

        return $recipients
            ->unique(fn (User|MailRecipient $recipient): string => Str::lower(trim($recipient->email)))
            ->values();
    }

    /**
     * Queues the e-mail to every recipient.
     *
     * @return int number of queued e-mails
     */
    public function send(): int
    {
        $recipients = $this->recipients();

        foreach ($recipients as $recipient) {
            Mail::to($recipient)
                ->queue(new UserAppNotification(
                    $this->sender,
                    $this->subject,
                    $this->content,
                    $this->replyTo,
                ));
        }

        Log::channel('site')->info('E-mail Users notifikace', [
            'target_users' => $this->targetUsers,
            'recipients' => $recipients->count(),
        ]);

        return $recipients->count();
    }

    /**
     * Addresses of active race profiles belonging to active users. Profiles saved before the forms
     * validated the address may hold an invalid one; it is skipped instead of ending up as a failed queue job.
     *
     * @return Collection<int, MailRecipient>
     */
    private function raceProfileRecipients(): Collection
    {
        $profiles = UserRaceProfile::query()
            ->with('user')
            ->where('active', '=', 1)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereHas('user', function (Builder $q): void {
                $q->where('active', '=', 1);
            })
            ->orderBy('id')
            ->get();

        $recipients = [];

        foreach ($profiles as $profile) {
            $email = trim((string) $profile->email);

            if (Validator::make(['email' => $email], ['email' => ['required', MailRecipient::EMAIL_RULE]])->fails()) {
                Log::channel('site')->warning('E-mail Users notifikace: neplatná adresa v závodním profilu', [
                    'user_race_profile_id' => $profile->id,
                ]);

                continue;
            }

            $recipients[] = new MailRecipient(
                $email,
                "{$profile->first_name} {$profile->last_name}",
                $profile->user->locale ?? (string) config('app.locale'),
            );
        }

        return collect($recipients);
    }
}
