<div class="space-y-4">
    <div class="space-y-3 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
        <div class="flex items-center gap-2 text-sm font-medium text-gray-900 dark:text-gray-100">
            <x-filament::icon :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::CalendarDays" class="size-5 text-success-600 dark:text-success-400" />
            {{ __('user-mail-notification.calendar.public.heading') }}
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('user-mail-notification.calendar.public.description') }}</p>

        <x-calendar-feed-row :label="__('user-mail-notification.calendar.feeds.races')" :url="url('/api/feed/kalendar/zavody/all/')" />
        <x-calendar-feed-row :label="__('user-mail-notification.calendar.feeds.trainings')" :url="url('/api/feed/kalendar/treninky/all/')" />
    </div>

    @if($this->has_calendar_token)
        <div class="space-y-3 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-2 text-sm font-medium text-gray-900 dark:text-gray-100">
                <x-filament::icon :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::CalendarDays" class="size-5 text-success-600 dark:text-success-400" />
                {{ __('user-mail-notification.calendar.private.heading') }}
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('user-mail-notification.calendar.private.description') }}</p>

            <x-calendar-feed-row :label="__('user-mail-notification.calendar.feeds.races')" :url="url('/api/feed/kalendar/zavody/me') . '/' . $this->calendar_token" />
            <x-calendar-feed-row :label="__('user-mail-notification.calendar.feeds.trainings')" :url="url('/api/feed/kalendar/treninky/me') . '/' . $this->calendar_token" />

            <div class="flex flex-wrap gap-3">
                <x-filament::button
                    wire:click="regenerateCalendarToken"
                    :wire:confirm="__('user-mail-notification.calendar.buttons.regenerate_confirm')"
                    color="gray"
                    :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::RefreshCw"
                >
                    {{ __('user-mail-notification.calendar.buttons.regenerate') }}
                </x-filament::button>
                <x-filament::button
                    wire:click="revokeCalendarToken"
                    :wire:confirm="__('user-mail-notification.calendar.buttons.revoke_confirm')"
                    color="danger"
                    :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Trash2"
                >
                    {{ __('user-mail-notification.calendar.buttons.revoke') }}
                </x-filament::button>
            </div>
        </div>
    @else
        <div class="space-y-3">
            <x-filament::callout
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Lock"
                :heading="__('user-mail-notification.calendar.none.heading')"
                :description="__('user-mail-notification.calendar.none.description')"
            />

            <x-filament::button
                wire:click="generateCalendarToken"
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Plus"
            >
                {{ __('user-mail-notification.calendar.buttons.generate') }}
            </x-filament::button>
        </div>
    @endif

    <x-filament::callout
        color="info"
        :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Info"
        :heading="__('user-mail-notification.calendar.important.heading')"
    >
        <x-slot name="footer">
            <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1 list-disc list-inside">
                <li>{{ __('user-mail-notification.calendar.important.purpose') }}</li>
                <li>{{ __('user-mail-notification.calendar.important.visible') }}</li>
                <li>{{ __('user-mail-notification.calendar.important.manage') }}</li>
                <li>{{ __('user-mail-notification.calendar.important.regenerate') }}</li>
                <li>{{ __('user-mail-notification.calendar.important.apps') }}</li>
            </ul>
        </x-slot>
    </x-filament::callout>
</div>
