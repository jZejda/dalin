@php
    use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;

    /** @var array{total: int, seated: int, own: int, pending: int, missing: int} $there */
    /** @var array{total: int, seated: int, own: int, pending: int, missing: int} $back */
    $stats = [
        ['key' => 'total', 'icon' => LucideIcon::Users, 'color' => 'var(--gray-500)'],
        ['key' => 'seated', 'icon' => LucideIcon::TicketCheck, 'color' => 'var(--success-600)'],
        ['key' => 'own', 'icon' => LucideIcon::Route, 'color' => 'var(--info-600)'],
        ['key' => 'missing', 'icon' => LucideIcon::CircleAlert, 'color' => 'var(--danger-600)'],
    ];
@endphp
<div>
    @unless ($isEmpty)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(13rem,1fr));gap:1rem;">
            @foreach ($stats as $stat)
                <x-filament::section compact>
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400" style="display:flex;align-items:center;gap:0.5rem;">
                        <span style="color:{{ $stat['color'] }};"><x-filament::icon :icon="$stat['icon']" class="h-5 w-5" /></span>
                        {{ __('transport.overview.'.$stat['key']) }}
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-top:0.75rem;">
                        @foreach (['there' => $there, 'back' => $back] as $way => $counts)
                            <div style="padding:0.5rem;border-radius:0.5rem;text-align:center;background-color:color-mix(in srgb, {{ $stat['color'] }} 10%, transparent);">
                                <div class="text-xs font-medium text-gray-500 dark:text-gray-400" style="text-transform:uppercase;letter-spacing:0.05em;">{{ __('transport.overview.'.$way) }}</div>
                                <div class="text-xl font-semibold text-gray-950 dark:text-white">{{ $stat['key'] === 'missing' ? $counts['missing'] + $counts['pending'] : $counts[$stat['key']] }}</div>
                                {{-- Waiting for the driver is not transport yet, so it belongs to those without it. --}}
                                @if ($stat['key'] === 'missing' && $counts['pending'] > 0)
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ __('transport.overview.of_that_pending', ['count' => $counts['pending']]) }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    @endunless
</div>
