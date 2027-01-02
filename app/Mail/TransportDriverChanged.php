<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\TransportDriverNotice;
use App\Filament\Resources\SportEvents\SportEventResource;
use App\Models\TransportOffer;
use App\Services\Mail\MailBranding;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A transport manager changed who drives, or cancelled the offer: for the drivers and the passengers concerned.
 */
class TransportDriverChanged extends Mailable
{
    use Queueable;
    use SerializesModels;

    /** Branded club layout, see resources/views/vendor/mail/html/themes/club.blade.php. */
    public $theme = 'club';

    public function __construct(
        private readonly TransportOffer $transportOffer,
        private readonly string $changedByName,
        private readonly TransportDriverNotice $notice,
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
        $offer = $this->transportOffer;
        $event = $offer->sportEvent;
        $seats = $offer->seats_offered;

        return new Content(
            markdown: 'emails.transport.driverChanged',
            with: [
                'key' => $this->key(),
                'eventName' => (string) $event?->name,
                'eventDate' => (string) $event?->date?->isoFormat('LL'),
                'note' => $offer->note,
                'facts' => array_values(array_filter([
                    ['icon' => 'car', 'label' => __('transport.vehicle'), 'value' => (string) $offer->vehicle?->name],
                    ['icon' => 'user', 'label' => __('transport.mail.club.driver_label'), 'value' => $this->notice->namesDriver() ? $offer->driverName() : ''],
                    ['icon' => 'mail', 'label' => __('transport.mail.club.driver_contact_label'), 'value' => $this->notice === TransportDriverNotice::Passenger ? (string) $offer->user?->email : '', 'wide' => true],
                    ['icon' => 'repeat-2', 'label' => __('transport.mail.club.direction_label'), 'value' => $offer->direction->label()],
                    ['icon' => 'map-pin', 'label' => __('transport.mail.club.departure_label'), 'value' => $offer->departure_place],
                    ['icon' => 'users', 'label' => __('transport.seats_offered'), 'value' => trans_choice('transport.mail.club.seats_value', $seats, ['count' => $seats])],
                    ['icon' => 'user', 'label' => __('transport.mail.club.added_by_label'), 'value' => $this->changedByName],
                ], static fn (array $fact): bool => $fact['value'] !== '')),
                'transportUrl' => $event !== null ? SportEventResource::getUrl('entry', ['record' => $event], panel: 'admin') : null,
            ],
        );
    }

    private function key(): string
    {
        return 'transport.mail.'.$this->notice->value;
    }
}
