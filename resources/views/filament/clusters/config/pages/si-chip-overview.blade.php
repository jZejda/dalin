<x-filament::page>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        {{ __('si-chip.overview.description') }}
    </p>

    @if ($problem = $this->orisProblem())
        {{-- A site without the club key (or the demo) is not an error, only a missing setup. --}}
        <x-filament::callout
            :color="$problem['configured'] ? 'danger' : 'warning'"
            :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::TriangleAlert"
            :heading="__($problem['configured'] ? 'si-chip.overview.load_failed' : 'si-chip.overview.not_configured')"
            :description="$problem['message']"
        />
    @endif

    {{ $this->table }}
</x-filament::page>
