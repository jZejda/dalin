<?php

/** @var \App\Models\TransportOffer $record */
$record = $getRecord();
$crew = $record->crew();
?>

<div class="px-3 py-2 text-sm">
    @forelse ($crew as $seat)
        <div class="text-gray-700 dark:text-gray-300" style="display:flex;align-items:center;gap:0.375rem;">
            <x-filament::icon
                :icon="$seat->isBlockedSeat() ? \CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Lock : \CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::User"
                class="h-4 w-4 shrink-0 text-gray-400"
            />
            <span>
                {{ $seat->passengerName() }}@if ($seat->seats > 1) ({{ $seat->seats }}×)@endif
                @if ($seat->direction !== $record->direction)
                    <span class="text-gray-500 dark:text-gray-400">· {{ $seat->direction->label() }}</span>
                @endif
            </span>
        </div>
    @empty
        <span class="text-gray-400 dark:text-gray-500">—</span>
    @endforelse
</div>
