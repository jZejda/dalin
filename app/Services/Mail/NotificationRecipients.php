<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Enums\MailNotificationSection;
use App\Models\User;
use App\Models\UserRaceProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Resolves the addresses a notification for a user goes to: the account, plus the active race profiles
 * when the user turned that on for the given section.
 *
 * Use one instance per sending run — it remembers what was sent where, so the same content reaches
 * an address only once even when several accounts share it.
 */
final class NotificationRecipients
{
    /** @var array<string, true> */
    private array $claimed = [];

    /**
     * @param string $contentKey identifies the content of the mail; equal keys mean an identical mail
     * @return Collection<int, User|MailRecipient>
     */
    public function claim(User $user, MailNotificationSection $section, string $contentKey): Collection
    {
        $allEmails = (bool) ($user->getMailOptions()[$section->value] ?? false);

        /** @var Collection<int, User|MailRecipient> $recipients */
        $recipients = $allEmails ? self::allFor($user) : collect([$user]);

        return $recipients
            ->filter(function (User|MailRecipient $recipient) use ($contentKey): bool {
                $key = $contentKey.'|'.self::normalize($recipient->email);

                if (isset($this->claimed[$key])) {
                    return false;
                }

                return $this->claimed[$key] = true;
            })
            ->values();
    }

    /**
     * The account and its active race profiles, one recipient per unique address; the account goes first.
     *
     * @return Collection<int, User|MailRecipient>
     */
    public static function allFor(User $user): Collection
    {
        $profiles = $user->userRaceProfiles()
            ->where('active', '=', 1)
            ->orderBy('id')
            ->get();

        /** @var Collection<int, User|MailRecipient> $recipients */
        $recipients = collect([$user]);

        foreach ($profiles as $profile) {
            if (blank($profile->email)) {
                continue;
            }

            $recipient = MailRecipient::fromRaceProfile($profile, $user->locale);

            if ($recipient === null) {
                self::logInvalidAddress($profile);

                continue;
            }

            $recipients->push($recipient);
        }

        return self::unique($recipients);
    }

    /**
     * One recipient per address (case-insensitive), the first one wins.
     *
     * @param Collection<int, User|MailRecipient> $recipients
     * @return Collection<int, User|MailRecipient>
     */
    public static function unique(Collection $recipients): Collection
    {
        return $recipients
            ->unique(fn (User|MailRecipient $recipient): string => self::normalize($recipient->email))
            ->values();
    }

    public static function logInvalidAddress(UserRaceProfile $profile): void
    {
        Log::channel('site')->warning('E-mail notifikace: neplatná adresa v závodním profilu', [
            'user_race_profile_id' => $profile->id,
        ]);
    }

    private static function normalize(string $email): string
    {
        return Str::lower(trim($email));
    }
}
