@props([
    'user',
    'size' => 'md',
    // Another person of the same account, e.g. the racer who drives
    'name' => null,
])
@php
    $isOther = filled($name) && $name !== $user->name;
    $initials = $isOther
        ? collect(explode(' ', $name))->filter()->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('')
        : $user->initials;
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}>
    <x-user-badge
        :initials="$initials"
        :color="$user->badge_color"
        :avatar-url="$isOther ? null : $user->avatar_url"
        :dot-color="$user->isActive() ? null : \App\Enums\BadgeColor::Red"
        :size="$size"
    />
    <div class="min-w-0 leading-tight">
        <div class="font-semibold text-gray-950 dark:text-white truncate">{{ $isOther ? $name : $user->name }}</div>
        <div class="text-sm text-gray-500 dark:text-gray-400 truncate">{{ $user->email }}</div>
    </div>
</div>
