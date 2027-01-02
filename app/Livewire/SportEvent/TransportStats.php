<?php

declare(strict_types=1);

namespace App\Livewire\SportEvent;

use App\Enums\TransportDirection;
use App\Models\SportEvent;
use App\Services\Transport\TransportOverview;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * How many of the entered racers have transport there and back, shown on top of the transport tab.
 */
#[On('transport-requests-changed')]
#[On('entry-created')]
class TransportStats extends Component
{
    #[Locked]
    public SportEvent $sportEvent;

    public function render(): View
    {
        $overview = new TransportOverview($this->sportEvent->id);

        return view('livewire.sport-event.transport-stats', [
            'isEmpty' => $overview->isEmpty(),
            'there' => $overview->counts(TransportDirection::There),
            'back' => $overview->counts(TransportDirection::Back),
        ]);
    }
}
