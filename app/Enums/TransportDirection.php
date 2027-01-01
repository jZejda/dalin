<?php

declare(strict_types=1);

namespace App\Enums;

enum TransportDirection: string
{
    case There = 'there';
    case Back = 'back';
    case Both = 'both';

    /** @return array<string, string> */
    public static function enumArray(): array
    {
        return [
            self::There->value => __('transport.direction_enum.'.self::There->value),
            self::Back->value => __('transport.direction_enum.'.self::Back->value),
            self::Both->value => __('transport.direction_enum.'.self::Both->value),
        ];
    }

    public function label(): string
    {
        return __('transport.direction_enum.'.$this->value);
    }

    public function coversThere(): bool
    {
        return $this === self::There || $this === self::Both;
    }

    public function coversBack(): bool
    {
        return $this === self::Back || $this === self::Both;
    }

    /**
     * Every part of the other trip is also part of this one.
     */
    public function covers(self $other): bool
    {
        return $this === self::Both || $this === $other;
    }

    /**
     * Values of the directions sharing at least one way with this one.
     *
     * @return list<string>
     */
    public function overlappingValues(): array
    {
        return array_values(array_map(
            static fn (self $direction): string => $direction->value,
            array_filter(self::cases(), fn (self $direction): bool => $this->overlaps($direction)),
        ));
    }

    public function overlaps(self $other): bool
    {
        return ($this->coversThere() && $other->coversThere())
            || ($this->coversBack() && $other->coversBack());
    }
}
