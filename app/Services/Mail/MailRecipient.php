<?php

declare(strict_types=1);

namespace App\Services\Mail;

use Illuminate\Contracts\Translation\HasLocalePreference;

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

    public function preferredLocale(): string
    {
        return $this->locale;
    }
}
