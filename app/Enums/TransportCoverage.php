<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a racer gets to the event (or back), from the strongest state to the weakest.
 */
enum TransportCoverage: string
{
    case Driver = 'driver';
    case Seat = 'seat';
    case Own = 'own';
    case Pending = 'pending';
    case Missing = 'missing';

    public function label(): string
    {
        return __('transport.coverage_enum.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Driver, self::Seat => 'success',
            self::Own => 'info',
            self::Pending => 'warning',
            self::Missing => 'danger',
        };
    }

    /**
     * Sits in one of the offered cars.
     */
    public function isInCar(): bool
    {
        return $this === self::Driver || $this === self::Seat;
    }

    public function needsTransport(): bool
    {
        return $this === self::Pending || $this === self::Missing;
    }
}
