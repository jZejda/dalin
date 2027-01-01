<?php

declare(strict_types=1);

namespace App\Livewire\SportEvent\Concerns;

use Filament\Forms\Components\Textarea;

/**
 * Optional reason sent to the people affected when a passenger is taken out of a car.
 */
trait HasRemovalReasonField
{
    private function removalReasonField(): Textarea
    {
        return Textarea::make('reason')
            ->label(__('transport.actions.remove_passenger.reason'))
            ->placeholder(__('transport.actions.remove_passenger.reason_placeholder'))
            ->rows(3)
            ->maxLength(1000);
    }
}
