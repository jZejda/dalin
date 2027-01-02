<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Who is told about a change of the driver; the value is the key of the texts under transport.mail.
 */
enum TransportDriverNotice: string
{
    case Assigned = 'driver_assigned';
    case Replaced = 'driver_replaced';
    case Passenger = 'driver_changed';
    case OfferCancelled = 'driver_offer_cancelled';

    /**
     * The new driver is worth naming only to those who do not drive.
     */
    public function namesDriver(): bool
    {
        return $this === self::Replaced || $this === self::Passenger;
    }
}
