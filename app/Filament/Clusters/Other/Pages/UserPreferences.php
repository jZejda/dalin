<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Other\Pages;

use App\Filament\Clusters\Config\Resources\Users\UserResource;
use App\Filament\Clusters\Other\OtherCluster;
use App\Enums\AppHeroIcons;
use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;
use App\Models\SportList;
use App\Models\User;
use App\Models\UserSetting;
use App\Enums\SportEventType;
use App\Shared\Helpers\EmptyType;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\CalendarTokenService;
use Override;

class UserPreferences extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $cluster = OtherCluster::class;

    // Same as the e-mail settings, so that it follows right after them
    protected static ?int $navigationSort = 2;

    protected static string | \BackedEnum | null $navigationIcon = LucideIcon::UserRoundCog;
    protected string $view = 'filament.clusters.other.pages.settings-form';
    protected static ?string $slug = 'user-settings';

    public static function getNavigationLabel(): string
    {
        return __('user-mail-notification.navigation_label');
    }

    public function getTitle(): string
    {
        return __('user-mail-notification.title');
    }

    /**
     * Split off the e-mail settings page and guarded by its permission, so that nobody loses access
     * to these settings on already deployed sites.
     */
    #[Override]
    public static function canAccess(): bool
    {
        return UserMailNotification::canAccess();
    }

    public array $users_allow_sign_up_for_race = [];

    public array $event_filters = [];

    public ?string $api_key = null;
    public bool $has_api_key = false;
    public bool $show_api_key = false;

    public ?string $calendar_token = null;
    public bool $has_calendar_token = false;

    public function mount(): void
    {
        $usersAllowSingUpForRace = UserSetting::where('user_id', '=', Auth::user()?->id)
            ->where('type', '=', 'usersAllowSignForRace')
            ->first();

        $this->users_allow_sign_up_for_race = $usersAllowSingUpForRace?->options['users_allow_sign_up_for_race'] ?? [];

        $filtersSetting = UserSetting::where('user_id', '=', Auth::user()?->id)
            ->where('type', '=', UserSetting::USER_EVENT_FILTERS_NAME)
            ->first();

        $this->event_filters = $filtersSetting?->options['event_filters'] ?? [];

        // Add ID to existing filters without ID
        $this->event_filters = array_map(function ($filter) {
            if (!isset($filter['id']) || EmptyType::stringEmpty($filter['id'])) {
                $filter['id'] = (string) Str::uuid();
            }
            return $filter;
        }, $this->event_filters);

        /** @var User $user */
        $user = Auth::user();
        $this->has_api_key = !is_null($user?->api_key_hash);

        if ($this->has_api_key && $user?->api_key_hash !== null) {
            $this->api_key = $user->api_key_hash;
            $this->show_api_key = true;
        }

        $this->has_calendar_token = $user->calendar_token !== null;
        if ($this->has_calendar_token) {
            $this->calendar_token = $user->calendar_token;
        }
    }
    public function generateApiKey(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $plainApiKey = bin2hex(random_bytes(32));
        $user->setApiKey($plainApiKey);

        // Load Hash from DB
        $user->refresh();
        $this->api_key = $user->api_key_hash;
        $this->has_api_key = true;
        $this->show_api_key = true;

        Notification::make()
            ->title(__('user-mail-notification.actions.generate_api_key.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.generate_api_key.notification_body'))
            ->send();
    }

    public function regenerateApiKey(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $plainApiKey = bin2hex(random_bytes(32));
        $user->setApiKey($plainApiKey);

        // Load Hash from DB
        $user->refresh();
        $this->api_key = $user->api_key_hash;
        $this->has_api_key = true;
        $this->show_api_key = true;

        Notification::make()
            ->title(__('user-mail-notification.actions.regenerate_api_key.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.regenerate_api_key.notification_body'))
            ->send();
    }

    public function deleteApiKey(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $user->api_key_hash = null;
        $user->saveOrFail();

        $this->api_key = null;
        $this->has_api_key = false;
        $this->show_api_key = false;

        Notification::make()
            ->title(__('user-mail-notification.actions.delete_api_key.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.delete_api_key.notification_body'))
            ->send();
    }

    public function copyApiKey(): void
    {
        Notification::make()
            ->title(__('user-mail-notification.common.copied_title'))
            ->success()
            ->body(__('user-mail-notification.actions.copy_api_key.notification_body'))
            ->send();
    }

    public function generateCalendarToken(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $service = new CalendarTokenService();
        $this->calendar_token = $service->generate($user);
        $this->has_calendar_token = true;

        Notification::make()
            ->title(__('user-mail-notification.actions.generate_calendar_token.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.generate_calendar_token.notification_body'))
            ->send();
    }

    public function regenerateCalendarToken(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $service = new CalendarTokenService();
        $this->calendar_token = $service->regenerate($user);
        $this->has_calendar_token = true;

        Notification::make()
            ->title(__('user-mail-notification.actions.regenerate_calendar_token.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.regenerate_calendar_token.notification_body'))
            ->send();
    }

    public function revokeCalendarToken(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $service = new CalendarTokenService();
        $service->revoke($user);
        $this->calendar_token = null;
        $this->has_calendar_token = false;

        Notification::make()
            ->title(__('user-mail-notification.actions.revoke_calendar_token.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.revoke_calendar_token.notification_body'))
            ->send();
    }

    public function copyCalendarToken(): void
    {
        Notification::make()
            ->title(__('user-mail-notification.common.copied_title'))
            ->success()
            ->body(__('user-mail-notification.actions.copy_calendar_token.notification_body'))
            ->send();
    }

    public function copyCalendarUrl(): void
    {
        Notification::make()
            ->title(__('user-mail-notification.common.copied_title'))
            ->success()
            ->body(__('user-mail-notification.actions.copy_calendar_url.notification_body'))
            ->send();
    }

    public function copyCalendarUrlFailed(): void
    {
        Notification::make()
            ->title(__('user-mail-notification.common.error_title'))
            ->danger()
            ->body(__('user-mail-notification.actions.copy_calendar_url_failed.notification_body'))
            ->send();
    }

    public function submit(): void
    {
        $this->getForm('form')?->getState();

        /**
         * Allow user sign for race Options
         */
        $allowUsersOptions['users_allow_sign_up_for_race'] = $this->users_allow_sign_up_for_race;
        $this->storeUsersAllowSingUpForRace($allowUsersOptions);

        /**
         * Filters Options
         */
        $filtersOptions['event_filters'] = $this->event_filters;
        $this->storeFilters($filtersOptions);

        Notification::make()
            ->title(__('user-mail-notification.actions.submit.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.submit.notification_body'))
            ->send();
    }

    public function getBreadcrumbs(): array
    {
        return [
            UserResource::getUrl() => __('user-mail-notification.breadcrumbs.users'),
            url()->current() => __('user-mail-notification.breadcrumbs.settings'),
        ];
    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make(__('user-mail-notification.tabs.group_label'))
            ->tabs([
                Tab::make(__('user-mail-notification.tabs.display_filters'))
                    ->schema([
                        Repeater::make('event_filters')
                            ->label(__('user-mail-notification.form.event_filters'))
                            ->schema([
                                Hidden::make('id')
                                    ->default(fn () => (string) Str::uuid()),
                                TextInput::make('name')
                                    ->label(__('user-mail-notification.form.filter_name'))
                                    ->hint(__('user-mail-notification.form.filter_name_hint'))
                                    ->required(),
                                Select::make('sport_list')
                                    ->label(__('user-mail-notification.form.filter_sport_list'))
                                    ->options(SportList::whereIn('short_name', ['OB', 'LOB', 'MTBO', 'TRAIL'])->pluck('short_name', 'id'))
                                    ->multiple()
                                    ->default([])
                                    ->required(),
                                Select::make('sport_event_type')
                                    ->label(__('user-mail-notification.form.filter_sport_event_type'))
                                    ->options(SportEventType::enumArray())
                                    ->multiple()
                                    ->default([])
                                    ->required(),
                                Select::make('icon')
                                    ->label(__('user-mail-notification.form.filter_icon'))
                                    ->options(AppHeroIcons::enumArray())
                                    ->required(),
                            ])
                            ->columns(4)
                            ->addActionLabel(__('user-mail-notification.form.event_filters_add_action'))
                            ->reorderable(false)
                            ->default([])
                    ]),

                Tab::make(__('user-mail-notification.tabs.other'))
                    ->schema([
                        Section::make(__('user-mail-notification.sections.sign_up_permissions.heading'))
                            ->description(__('user-mail-notification.sections.sign_up_permissions.description'))
                            ->schema([
                                Select::make('users_allow_sign_up_for_race')
                                    ->label(__('user-mail-notification.form.users_allow_sign_up_for_race'))
                                    ->multiple()
                                    ->searchable()
                                    ->options(User::all()->where('active', '=', 1)->pluck('user_identification', 'id'))
                                    ->preload()
                            ]),
                    ]),

                Tab::make(__('user-mail-notification.tabs.api_key'))
                    ->schema([
                        Section::make(__('user-mail-notification.sections.api_key.heading'))
                            ->description(__('user-mail-notification.sections.api_key.description'))
                            ->schema([
                                View::make('filament.pages.components.api-key-manager')
                                    ->viewData([
                                        'hasApiKey' => $this->has_api_key,
                                        'showApiKey' => $this->show_api_key,
                                        'apiKey' => $this->api_key,
                                    ])
                            ]),
                    ]),

                Tab::make(__('user-mail-notification.tabs.calendar'))
                    ->schema([
                        Section::make(__('user-mail-notification.sections.calendar.heading'))
                            ->description(__('user-mail-notification.sections.calendar.description'))
                            ->schema([
                                View::make('filament.pages.components.calendar-token-manager')
                            ]),
                    ]),
            ])
            ->vertical()
        ];
    }

    private function storeUsersAllowSingUpForRace(array $allowUsersOptions): void
    {
        $usersAllowSingUpForRace = UserSetting::where('user_id', '=', Auth::user()?->id)
            ->where('type', '=', 'usersAllowSignForRace')
            ->first();

        if (is_null($usersAllowSingUpForRace) && Auth::user()?->id !== null) {
            $usersAllowSingUpForRace = new UserSetting();
            $usersAllowSingUpForRace->user_id = Auth::user()->id;
            $usersAllowSingUpForRace->type = 'usersAllowSignForRace';
        }

        if ($usersAllowSingUpForRace !== null) {
            $usersAllowSingUpForRace->options = $allowUsersOptions;
            $usersAllowSingUpForRace->save();
        }
    }

    private function storeFilters(array $filtersOptions): void
    {
        $filtersSetting = UserSetting::where('user_id', '=', Auth::user()?->id)
            ->where('type', '=', UserSetting::USER_EVENT_FILTERS_NAME)
            ->first();

        if (is_null($filtersSetting) && Auth::user()?->id !== null) {
            $filtersSetting = new UserSetting();
            $filtersSetting->user_id = Auth::user()->id;
            $filtersSetting->type = 'event_filters';
        }

        if ($filtersSetting !== null) {
            if (isset($filtersOptions['event_filters'])) {
                $filtersOptions['event_filters'] = array_map(function ($filter) {
                    if (!isset($filter['id']) || empty($filter['id'])) {
                        $filter['id'] = (string) Str::uuid();
                    }
                    return $filter;
                }, array_values($filtersOptions['event_filters']));
            }
            $filtersSetting->options = $filtersOptions;
            $filtersSetting->save();
        }
    }
}
