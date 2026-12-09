@props(['user'])

@php
    use App\Enums\UserParamType;
    use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;

    /** @var \App\Models\User $user */
    $balance = $user->getParam(UserParamType::UserActualBalance);
    // Same rule that really blocks the entry, so the warning never disagrees with the form.
    $blocked = ! $user->canCreateEntry();
@endphp

@if ($blocked || $balance < 0)
    <x-filament::callout
        :color="$blocked ? 'danger' : 'warning'"
        :icon="$blocked ? LucideIcon::CircleX : LucideIcon::TriangleAlert"
        :heading="__('user-credit.balance_warning.heading')"
        :description="__('user-credit.balance_warning.' . ($blocked ? 'blocked' : 'negative'), ['balance' => $balance ?? 0])"
        {{ $attributes }}
    />
@endif
