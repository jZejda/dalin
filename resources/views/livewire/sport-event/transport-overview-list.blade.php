@php
    use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;

    /** @var \App\Services\Transport\TransportOverview $overview */
@endphp
<div class="space-y-4">
    @unless ($overview->isEmpty())
        @if ($overview->seatsWithoutEntry() !== [])
            <x-filament::callout
                color="warning"
                :icon="LucideIcon::TriangleAlert"
                :heading="__('transport.overview.without_entry_heading')"
            >
                <x-slot name="description">
                    @foreach ($overview->seatsWithoutEntry() as $seat)
                        <div>{{ __('transport.overview.without_entry_seat', ['name' => $seat->passengerName(), 'driver' => $seat->transportOffer?->driverName()]) }}</div>
                    @endforeach
                </x-slot>
            </x-filament::callout>
        @endif

        {{ $this->table }}
    @endunless
</div>
