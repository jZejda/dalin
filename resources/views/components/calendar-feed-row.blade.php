@props(['label', 'url'])

@php
    use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;

    $webcalUrl = str_replace(['https://', 'http://'], 'webcal://', $url);
@endphp

<div {{ $attributes }}>
    <div class="mb-1 text-xs font-medium text-gray-600 dark:text-gray-400">{{ $label }}</div>
    <div class="flex flex-wrap items-center gap-2">
        <div class="min-w-48 flex-1 rounded-lg border border-gray-300 bg-white p-2 font-mono text-xs break-all dark:border-gray-700 dark:bg-gray-800">
            {{ $url }}
        </div>
        <div
            class="flex gap-2"
            x-data="{
                copied: false,
                copy() {
                    navigator.clipboard.writeText(@js($url))
                        .then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000) })
                        .catch(() => $wire.copyCalendarUrlFailed())
                },
            }"
        >
            <x-filament::button color="gray" x-show="! copied" x-on:click="copy()" :icon="LucideIcon::Copy" :tooltip="__('user-mail-notification.common.copy')" :aria-label="__('user-mail-notification.common.copy')" />
            <x-filament::button color="success" x-show="copied" x-cloak :icon="LucideIcon::Check" :aria-label="__('user-mail-notification.common.copied_title')" />
            <x-filament::button
                tag="a"
                color="gray"
                :href="$webcalUrl"
                target="_blank"
                rel="noopener noreferrer"
                :icon="LucideIcon::Calendar"
                :tooltip="__('user-mail-notification.calendar.buttons.add_to_calendar')"
                :aria-label="__('user-mail-notification.calendar.buttons.add_to_calendar')"
            />
            <x-filament::button
                tag="a"
                color="gray"
                :href="'https://calendar.google.com/calendar/render?cid=' . urlencode($webcalUrl)"
                target="_blank"
                rel="noopener noreferrer"
                :icon="LucideIcon::CalendarPlus"
                :tooltip="__('user-mail-notification.calendar.buttons.add_to_google')"
                :aria-label="__('user-mail-notification.calendar.buttons.add_to_google')"
            />
        </div>
    </div>
</div>
