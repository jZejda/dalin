<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Models\UserRaceProfile;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Support\Facades\Validator;

/**
 * A mail recipient that is not a user account (e.g. the address of a race profile).
 * Mail::to() reads the public `email` and `name` and localizes the mail by the preferred locale.
 */
final readonly class MailRecipient implements HasLocalePreference
{
    /** Validation rule an address has to pass to be mailed; the race profile forms enforce it on input. */
    public const string EMAIL_RULE = 'email:rfc,filter';

    public function __construct(
        public string $email,
        public string $name,
        public string $locale,
    ) {
    }

    /**
     * Profiles saved before the forms validated the address may hold an invalid one; null is returned for it,
     * so that it is skipped instead of ending up as a failed queue job.
     */
    public static function fromRaceProfile(UserRaceProfile $profile, ?string $locale): ?self
    {
        $email = trim((string) $profile->email);

        if (Validator::make(['email' => $email], ['email' => ['required', self::EMAIL_RULE]])->fails()) {
            return null;
        }

        return new self(
            $email,
            "{$profile->first_name} {$profile->last_name}",
            $locale ?? (string) config('app.locale'),
        );
    }

    public function preferredLocale(): string
    {
        return $this->locale;
    }
}
