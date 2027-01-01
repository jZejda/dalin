<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\DescribesTransportRequest;
use App\Models\TransportRequest;
use App\Services\Mail\MailBranding;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The driver or a transport manager took a passenger out of the car.
 */
class TransportPassengerRemoved extends Mailable
{
    use DescribesTransportRequest;
    use Queueable;
    use SerializesModels;

    /** Branded club layout, see resources/views/vendor/mail/html/themes/club.blade.php. */
    public $theme = 'club';

    public function __construct(
        private readonly TransportRequest $transportRequest,
        private readonly string $removedByName,
        private readonly ?string $reason = null,
        private readonly bool $forDriver = false,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: MailBranding::subject(__($this->key().'.subject')),
        );
    }

    public function content(): Content
    {
        $request = $this->transportRequest;

        return new Content(
            markdown: 'emails.transport.passengerRemoved',
            with: [
                'key' => $this->key(),
                'eventName' => (string) $this->transportEvent($request)?->name,
                'eventDate' => $this->transportEventDate($request),
                'reason' => $this->reason,
                'facts' => $this->filledFacts([
                    $this->passengerFact($request),
                    $this->forDriver ? $this->vehicleFact($request) : $this->driverFact($request),
                    $this->directionFact($request),
                    $this->seatsFact($request, 'cancelled_seats_label'),
                    ['icon' => 'user', 'label' => __('transport.mail.club.removed_by_label'), 'value' => $this->removedByName],
                ]),
                'transportUrl' => $this->transportPageUrl($request),
            ],
        );
    }

    private function key(): string
    {
        return $this->forDriver ? 'transport.mail.passenger_removed_driver' : 'transport.mail.passenger_removed';
    }
}
