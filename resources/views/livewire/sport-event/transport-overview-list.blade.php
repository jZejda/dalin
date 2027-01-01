@php
    use App\Enums\TransportDirection;

    /** @var \App\Services\Transport\TransportOverview $overview */
@endphp
<div class="space-y-4">
    @unless ($overview->isEmpty())
        <div class="text-sm text-gray-700 dark:text-gray-300" style="display:flex;flex-direction:column;gap:0.5rem;">
            @foreach (['there' => TransportDirection::There, 'back' => TransportDirection::Back] as $name => $way)
                @php($counts = $overview->counts($way))
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:0.5rem;">
                    <span class="font-semibold text-gray-950 dark:text-white" style="min-width:3rem;">{{ __('transport.overview.'.$name) }}</span>
                    <x-filament::badge color="gray">{{ __('transport.overview.total', ['count' => $counts['total']]) }}</x-filament::badge>
                    <x-filament::badge color="success">{{ __('transport.overview.in_car', ['count' => $counts['in_car']]) }}</x-filament::badge>
                    <x-filament::badge color="info">{{ __('transport.overview.own', ['count' => $counts['own']]) }}</x-filament::badge>
                    @if ($counts['pending'] > 0)
                        <x-filament::badge color="warning">{{ __('transport.overview.pending', ['count' => $counts['pending']]) }}</x-filament::badge>
                    @endif
                    <x-filament::badge :color="$counts['missing'] > 0 ? 'danger' : 'gray'">{{ __('transport.overview.missing', ['count' => $counts['missing']]) }}</x-filament::badge>
                </div>
            @endforeach
        </div>

        @if ($overview->seatsWithoutEntry() !== [])
            <x-filament::callout
                color="warning"
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::TriangleAlert"
                :heading="__('transport.overview.without_entry_heading')"
            >
                <x-slot name="description">
                    @foreach ($overview->seatsWithoutEntry() as $seat)
                        <div>{{ __('transport.overview.without_entry_seat', ['name' => $seat->passengerName(), 'driver' => $seat->transportOffer?->user?->name]) }}</div>
                    @endforeach
                </x-slot>
            </x-filament::callout>
        @endif

        {{ $this->table }}
    @endunless
</div>
