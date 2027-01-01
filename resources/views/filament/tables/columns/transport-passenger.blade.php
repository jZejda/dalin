<?php

/** @var \App\Models\TransportRequest $record */
$record = $getRecord();
?>

<div>
    @if ($record->userRaceProfile)
        <x-race-profile-identity :profile="$record->userRaceProfile" size="sm" />
        @if ($record->user)
            <div class="text-sm text-gray-500 dark:text-gray-400" style="margin-top:0.25rem;">{{ $record->user->email }}</div>
        @endif
    @elseif ($record->user)
        <x-user-identity :user="$record->user" size="sm" />
    @else
        <div class="text-sm" style="display:flex;align-items:center;gap:0.5rem;">
            <x-filament::icon :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Lock" class="h-4 w-4 shrink-0 text-gray-400" />
            <div>
                <div class="font-semibold text-gray-950 dark:text-white">{{ $record->passengerName() }}</div>
                <div class="text-gray-500 dark:text-gray-400">{{ __('transport.blocked_seat') }}</div>
            </div>
        </div>
    @endif
</div>
