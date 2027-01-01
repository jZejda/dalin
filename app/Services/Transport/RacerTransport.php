<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Enums\TransportCoverage;
use App\Enums\TransportDirection;

/**
 * Transport of one racer, resolved separately for the way there and back.
 */
final class RacerTransport
{
    public TransportCoverage $there = TransportCoverage::Missing;

    public TransportCoverage $back = TransportCoverage::Missing;

    /** Who drives the racer there; null unless they have a seat or wait for one. */
    public ?string $thereDriver = null;

    public ?string $backDriver = null;

    /**
     * Applies the state to the ways of the trip not resolved by a stronger one yet.
     */
    public function resolve(TransportDirection $direction, TransportCoverage $coverage, ?string $driver = null): void
    {
        if ($direction->coversThere() && $this->there === TransportCoverage::Missing) {
            $this->there = $coverage;
            $this->thereDriver = $driver;
        }

        if ($direction->coversBack() && $this->back === TransportCoverage::Missing) {
            $this->back = $coverage;
            $this->backDriver = $driver;
        }
    }

    public function needsTransport(): bool
    {
        return $this->there->needsTransport() || $this->back->needsTransport();
    }

    public function isInCar(TransportDirection $direction): bool
    {
        return ($direction->coversThere() && $this->there->isInCar())
            || ($direction->coversBack() && $this->back->isInCar());
    }

    /**
     * Widest trip for which the racer does not sit in any car yet.
     */
    public function freeDirection(): ?TransportDirection
    {
        return match (true) {
            ! $this->there->isInCar() && ! $this->back->isInCar() => TransportDirection::Both,
            ! $this->there->isInCar() => TransportDirection::There,
            ! $this->back->isInCar() => TransportDirection::Back,
            default => null,
        };
    }
}
