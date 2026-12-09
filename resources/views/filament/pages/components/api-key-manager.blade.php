<div class="space-y-4">
    @if($hasApiKey && $apiKey)
        <x-filament::callout
            color="success"
            :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::CircleCheck"
            :heading="__('user-mail-notification.api_key.hash.heading')"
            :description="__('user-mail-notification.api_key.hash.description')"
        >
            <x-slot name="footer">
                <div class="flex w-full gap-2">
                    <div class="flex-1 bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-lg p-3 font-mono text-sm break-all">
                        {{ $apiKey }}
                    </div>
                    <button
                        type="button"
                        onclick="navigator.clipboard.writeText('{{ $apiKey }}'); $wire.call('copyApiKey')"
                        class="flex-shrink-0 px-4 py-2 bg-success-600 hover:bg-success-700 text-white rounded-lg transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                    </button>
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

            <div class="flex gap-3">
                <button
                    type="button"
                    wire:click="regenerateApiKey"
                    wire:confirm="Opravdu chcete přegenerovat API klíč? Starý klíč přestane fungovat."
                    class="flex-1 px-4 py-2 bg-warning-600 hover:bg-warning-700 text-white rounded-lg transition-colors flex items-center justify-center gap-2"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Přegenerovat klíč
                </button>

                <button
                    type="button"
                    wire:click="deleteApiKey"
                    wire:confirm="Opravdu chcete smazat API klíč? Tuto akci nelze vrátit zpět."
                    class="flex-1 px-4 py-2 bg-danger-600 hover:bg-danger-700 text-white rounded-lg transition-colors flex items-center justify-center gap-2"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    Smazat klíč
                </button>
            </div>
        </div>
    @else
        <div class="space-y-3">
            <x-filament::callout
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::Lock"
                :heading="__('user-mail-notification.api_key.none.heading')"
                :description="__('user-mail-notification.api_key.none.description')"
            />

            <button
                type="button"
                wire:click="generateApiKey"
                class="w-full px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors flex items-center justify-center gap-2"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                Vygenerovat API klíč
            </button>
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
