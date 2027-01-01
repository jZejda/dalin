<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Concerns\DescribesTransportRequest;
use App\Models\TransportRequest;
use App\Services\Mail\MailBranding;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Somebody else (the driver or a transport manager) put people in a car. Sent to the passenger's
 * account, which may cover several racers, and to the driver unless they did it themselves.
 */
class TransportPassengersAdded extends Mailable
{
    use DescribesTransportRequest;
    use Queueable;
    use SerializesModels;

    /** Branded club layout, see resources/views/vendor/mail/html/themes/club.blade.php. */
    public $theme = 'club';

    /**
     * @param Collection<int, TransportRequest> $transportRequests non-empty, all in the same offer and direction
     */
    public function __construct(
        private readonly Collection $transportRequests,
        private readonly string $addedByName,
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
        $request = $this->transportRequests->firstOrFail();
        $seats = (int) $this->transportRequests->sum('seats');
        $passengers = $this->transportRequests
            ->map(fn (TransportRequest $transportRequest): string => $transportRequest->isBlockedSeat()
                ? __('transport.blocked_seat')
                : $transportRequest->passengerName())
            ->implode(', ');

        $contacts = $this->forDriver
            ? $this->transportRequests->map(fn (TransportRequest $transportRequest): ?string => $transportRequest->user?->email)->filter()->unique()->implode(', ')
            : (string) $this->transportOffer($request)?->user?->email;

        return new Content(
            markdown: 'emails.transport.passengersAdded',
            with: [
                'key' => $this->key(),
                'eventName' => (string) $this->transportEvent($request)?->name,
                'eventDate' => $this->transportEventDate($request),
                'note' => $request->note,
                'facts' => $this->filledFacts([
                    ['icon' => 'user', 'label' => __('transport.mail.club.passenger_label'), 'value' => $passengers],
                    $this->forDriver ? $this->vehicleFact($request) : $this->driverFact($request),
                    $this->directionFact($request),
                    ['icon' => 'users', 'label' => __('transport.mail.club.reserved_seats_label'), 'value' => trans_choice('transport.mail.club.seats_value', $seats, ['count' => $seats])],
                    $this->departureFact($request),
                    ['icon' => 'user', 'label' => __('transport.mail.club.added_by_label'), 'value' => $this->addedByName],
                    $this->contactFact($this->forDriver ? 'passenger_contact_label' : 'driver_contact_label', $contacts),
                ]),
                'transportUrl' => $this->transportPageUrl($request),
            ],
        );
    }

    private function key(): string
    {
        return $this->forDriver ? 'transport.mail.passengers_added_driver' : 'transport.mail.passengers_added';
    }
}
