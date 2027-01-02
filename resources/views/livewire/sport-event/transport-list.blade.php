<div class="space-y-4">
    @livewire(\App\Livewire\SportEvent\TransportStats::class, ['sportEvent' => $sportEvent], key('transport-stats-'.$sportEvent->id))

    {{ $this->table }}

    @livewire(\App\Livewire\SportEvent\RequestsForMyOffersList::class, ['sportEvent' => $sportEvent], key('requests-for-my-offers-'.$sportEvent->id))
    @livewire(\App\Livewire\SportEvent\MyTransportRequestsList::class, ['sportEvent' => $sportEvent], key('my-transport-requests-'.$sportEvent->id))
    @livewire(\App\Livewire\SportEvent\TransportOverviewList::class, ['sportEvent' => $sportEvent], key('transport-overview-'.$sportEvent->id))
</div>
