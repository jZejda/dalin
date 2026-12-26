<div class="space-y-4">
    @if($hasApiKey && $apiKey)
        <x-filament::callout
            color="success"
            :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::CircleCheck"
            :heading="__('user-mail-notification.api_key.hash.heading')"
            :description="__('user-mail-notification.api_key.hash.description')"
        >
            <x-slot name="footer">
                <div class="flex w-full items-center gap-2">
                    <div class="flex-1 bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-lg p-3 font-mono text-sm break-all">
                        {{ $apiKey }}
                    </div>
                    <x-filament::button
                        x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($apiKey) }}).then(() => $wire.copyApiKey())"
                        color="gray"
                        :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Copy"
                    >
                        {{ __('user-mail-notification.common.copy') }}
                    </x-filament::button>
                </div>
            </x-slot>
        </x-filament::callout>
    @endif

    @if($hasApiKey)
        <div class="space-y-3">
            <x-filament::callout
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::KeyRound"
                :heading="__('user-mail-notification.api_key.active.heading')"
                :description="__('user-mail-notification.api_key.active.description')"
            />

            <div class="flex flex-wrap gap-3">
                <x-filament::button
                    wire:click="regenerateApiKey"
                    :wire:confirm="__('user-mail-notification.api_key.buttons.regenerate_confirm')"
                    color="gray"
                    :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::RefreshCw"
                >
                    {{ __('user-mail-notification.api_key.buttons.regenerate') }}
                </x-filament::button>

                <x-filament::button
                    wire:click="deleteApiKey"
                    :wire:confirm="__('user-mail-notification.api_key.buttons.delete_confirm')"
                    color="danger"
                    :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Trash2"
                >
                    {{ __('user-mail-notification.api_key.buttons.delete') }}
                </x-filament::button>
            </div>
        </div>
    @else
        <div class="space-y-3">
            <x-filament::callout
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Lock"
                :heading="__('user-mail-notification.api_key.none.heading')"
                :description="__('user-mail-notification.api_key.none.description')"
            />

            <x-filament::button
                wire:click="generateApiKey"
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Plus"
            >
                {{ __('user-mail-notification.api_key.buttons.generate') }}
            </x-filament::button>
        </div>
    @endif

    <x-filament::callout
        color="info"
        :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Info"
        :heading="__('user-mail-notification.api_key.important.heading')"
    >
        <x-slot name="footer">
            <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1 list-disc list-inside">
                <li>{{ __('user-mail-notification.api_key.important.hash_visible') }}</li>
                <li>{{ __('user-mail-notification.api_key.important.header') }}</li>
                <li>{{ __('user-mail-notification.api_key.important.secret') }}</li>
                <li>{{ __('user-mail-notification.api_key.important.manage') }}</li>
                <li>{{ __('user-mail-notification.api_key.important.regenerate') }}</li>
            </ul>
        </x-slot>
    </x-filament::callout>
</div>
