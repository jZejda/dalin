@unless ($isClickDisabled())
    {{-- The click is handled by the action of the column, so this is only the look of a button. --}}
    <x-filament::button tag="span" size="sm" :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::CarFront">
        {{ __('transport.actions.assign_to_car.label') }}
    </x-filament::button>
@endunless
