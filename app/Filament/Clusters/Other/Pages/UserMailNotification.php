<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Other\Pages;

use App\Enums\MailNotificationSection;
use App\Filament\Clusters\Other\OtherCluster;
use App\Models\SportList;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Mail\NotificationRecipients;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;

class UserMailNotification extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    private const int DEFAULT_TRIGGER_EVENT = 17;

    protected static ?string $cluster = OtherCluster::class;

    protected static ?int $navigationSort = 2;

    protected static string | \BackedEnum | null $navigationIcon = LucideIcon::Mail;

    protected string $view = 'filament.clusters.other.pages.settings-form';

    protected static ?string $slug = 'mail-notifications';

    /** @var array<int|string, bool> toggle state keyed by the post visibility; stored as a list of enabled keys */
    public array $news = [];
    public int $news_time_trigger = self::DEFAULT_TRIGGER_EVENT;
    public bool $news_all_emails = false;

    /** @var array<int|string, bool> toggle state keyed by sport id; stored as a list of enabled keys */
    public array $sport = [];
    public int $sport_time_trigger = self::DEFAULT_TRIGGER_EVENT;
    public int $days_before_event_entry_ends = 4;
    public bool $sport_all_emails = false;

    /** @var array<int|string, bool> toggle state keyed by sport id; stored as a list of enabled keys */
    public array $week_report_by_sport = [];
    public bool $week_report_all_emails = false;

    public bool $pre_race_summary_enabled = false;
    public int $pre_race_summary_days_before = 1;
    public int $pre_race_summary_time_trigger = self::DEFAULT_TRIGGER_EVENT;
    public bool $pre_race_summary_all_emails = false;

    public static function getNavigationLabel(): string
    {
        return __('user-mail-notification.mail_page.navigation_label');
    }

    public function getTitle(): string
    {
        return __('user-mail-notification.mail_page.title');
    }

    public function mount(): void
    {
        $options = $this->authUser()->getMailOptions();

        $this->news = self::toToggles(self::newsOptions(), $options['news'] ?? []);
        $this->news_time_trigger = (int) ($options['news_time_trigger'] ?? self::DEFAULT_TRIGGER_EVENT);

        $this->sport = self::toToggles(self::sportOptions(), $options['sport'] ?? []);
        $this->sport_time_trigger = (int) ($options['sport_time_trigger'] ?? self::DEFAULT_TRIGGER_EVENT);
        $this->days_before_event_entry_ends = (int) ($options['days_before_event_entry_ends'] ?? 4);

        $this->week_report_by_sport = self::toToggles(self::sportOptions(), $options['week_report_by_sport'] ?? []);

        $this->pre_race_summary_enabled = (bool) ($options['pre_race_summary_enabled'] ?? false);
        $this->pre_race_summary_days_before = (int) ($options['pre_race_summary_days_before'] ?? 1);
        $this->pre_race_summary_time_trigger = (int) ($options['pre_race_summary_time_trigger'] ?? self::DEFAULT_TRIGGER_EVENT);

        foreach (MailNotificationSection::cases() as $section) {
            $this->{$section->value} = (bool) ($options[$section->value] ?? false);
        }
    }

    public function submit(): void
    {
        $state = $this->getForm('form')?->getState() ?? [];

        $options = [
            'news' => self::fromToggles($state['news'] ?? []),
            'news_time_trigger' => $this->news_time_trigger,
            'sport' => self::fromToggles($state['sport'] ?? []),
            'sport_time_trigger' => $this->sport_time_trigger,
            'days_before_event_entry_ends' => $this->days_before_event_entry_ends,
            'week_report_by_sport' => self::fromToggles($state['week_report_by_sport'] ?? []),
            'pre_race_summary_enabled' => $this->pre_race_summary_enabled,
            'pre_race_summary_days_before' => $this->pre_race_summary_days_before,
            'pre_race_summary_time_trigger' => $this->pre_race_summary_time_trigger,
        ];

        foreach (MailNotificationSection::cases() as $section) {
            $options[$section->value] = $this->{$section->value};
        }

        UserSetting::query()->updateOrCreate(
            ['user_id' => $this->authUser()->id, 'type' => UserSetting::TYPE_MAIL],
            ['options' => $options],
        );

        Notification::make()
            ->title(__('user-mail-notification.actions.submit.notification_title'))
            ->success()
            ->body(__('user-mail-notification.actions.submit.notification_body'))
            ->send();
    }

    /**
     * Only switches the toggles on; the user still has to save the form.
     */
    public function enableAllEmails(): void
    {
        foreach (MailNotificationSection::cases() as $section) {
            $this->{$section->value} = true;
        }

        Notification::make()
            ->title(__('user-mail-notification.actions.enable_all_emails.notification_title'))
            ->info()
            ->body(__('user-mail-notification.actions.enable_all_emails.notification_body'))
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('enableAllEmails')
                ->label(__('user-mail-notification.actions.enable_all_emails.label'))
                ->icon(LucideIcon::Mails)
                ->color('gray')
                ->action(fn () => $this->enableAllEmails()),
        ];
    }

    protected function getFormSchema(): array
    {
        return [
            $this->notificationSection('news', MailNotificationSection::News, [
                Toggle::make('news.0')
                    ->label(__('user-mail-notification.form.news_option_public'))
                    ->helperText(__('user-mail-notification.form.news_option_public_helper')),
                Toggle::make('news.1')
                    ->label(__('user-mail-notification.form.news_option_members'))
                    ->helperText(__('user-mail-notification.form.news_option_members_helper')),
            ], [
                self::hourInput('news_time_trigger'),
            ]),
            $this->notificationSection('entry_deadline', MailNotificationSection::EntryDeadline, self::sportToggles('sport'), [
                self::hourInput('sport_time_trigger'),
                self::daysInput('days_before_event_entry_ends', 4),
            ]),
            $this->notificationSection('weekly_summary', MailNotificationSection::WeeklySummary, self::sportToggles('week_report_by_sport')),
            $this->notificationSection('other_mails', MailNotificationSection::PreRaceSummary, [
                Toggle::make('pre_race_summary_enabled')
                    ->label(__('user-mail-notification.form.pre_race_summary_enabled'))
                    ->helperText(__('user-mail-notification.form.pre_race_summary_enabled_helper')),
            ], [
                self::hourInput('pre_race_summary_time_trigger'),
                self::daysInput('pre_race_summary_days_before', 1),
            ]),
        ];
    }

    /**
     * Toggles below each other, the "all addresses" one split off by a line; the timing inputs go to a tinted box on the side.
     *
     * @param string $key key of the section texts in the lang file
     * @param list<Toggle> $toggles
     * @param list<TextInput> $inputs
     */
    private function notificationSection(string $key, MailNotificationSection $section, array $toggles, array $inputs = []): Section
    {
        $schema = [
            Group::make([
                ...$toggles,
                Html::make('<hr class="border-gray-200 dark:border-white/10">'),
                $this->allEmailsToggle($section),
            ])->columnSpan(['default' => 1, 'lg' => $inputs === [] ? 3 : 2]),
        ];

        if ($inputs !== []) {
            $schema[] = Section::make(__('user-mail-notification.timing.heading'))
                ->icon(LucideIcon::ClockPlus)
                ->compact()
                ->secondary()
                ->schema($inputs);
        }

        return Section::make(__("user-mail-notification.sections.{$key}.heading"))
            ->description(__("user-mail-notification.sections.{$key}.description"))
            ->columns(['default' => 1, 'lg' => 3])
            ->schema($schema);
    }

    /**
     * @return list<Toggle>
     */
    private static function sportToggles(string $name): array
    {
        $toggles = [];

        foreach (self::sportOptions() as $id => $shortName) {
            $toggle = Toggle::make($name.'.'.$id)->label($shortName);
            $fullNameKey = 'user-mail-notification.sport_names.'.$shortName;

            // A sport added by the club has no translated full name
            if (Lang::has($fullNameKey)) {
                $toggle->helperText(__($fullNameKey));
            }

            $toggles[] = $toggle;
        }

        return $toggles;
    }

    private static function hourInput(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('user-mail-notification.form.'.$name))
            ->numeric()
            ->minValue(0)
            ->maxValue(23)
            ->default(self::DEFAULT_TRIGGER_EVENT);
    }

    private static function daysInput(string $name, int $default): TextInput
    {
        return TextInput::make($name)
            ->label(__('user-mail-notification.form.'.$name))
            ->numeric()
            ->minValue(1)
            ->maxValue(14)
            ->default($default);
    }

    private function allEmailsToggle(MailNotificationSection $section): Toggle
    {
        return Toggle::make($section->value)
            ->label(__('user-mail-notification.all_emails.toggle'))
            ->helperText(fn (): string => $this->addressesHint());
    }

    private function addressesHint(): string
    {
        $addresses = once(fn (): array => NotificationRecipients::allFor($this->authUser())->pluck('email')->all());

        if (count($addresses) === 1) {
            return __('user-mail-notification.all_emails.only_account', ['email' => $addresses[0]]);
        }

        return __('user-mail-notification.all_emails.addresses', ['emails' => implode(', ', $addresses)]);
    }

    /**
     * @return array<int|string, string>
     */
    private static function newsOptions(): array
    {
        return [
            '0' => __('user-mail-notification.form.news_option_public'),
            '1' => __('user-mail-notification.form.news_option_members'),
        ];
    }

    /**
     * @return array<int|string, string>
     */
    private static function sportOptions(): array
    {
        return once(fn (): array => SportList::query()->pluck('short_name', 'id')->all());
    }

    /**
     * @param array<int|string, string> $options
     * @param array<int, int|string> $enabled
     * @return array<int|string, bool>
     */
    private static function toToggles(array $options, array $enabled): array
    {
        $enabled = array_map(strval(...), $enabled);
        $toggles = [];

        foreach (array_keys($options) as $key) {
            $toggles[$key] = in_array((string) $key, $enabled, true);
        }

        return $toggles;
    }

    /**
     * Keys stay strings: SendNewsMail looks them up in the JSON column as strings.
     *
     * @param array<int|string, bool> $toggles
     * @return list<string>
     */
    private static function fromToggles(array $toggles): array
    {
        return array_map(strval(...), array_keys(array_filter($toggles)));
    }

    private function authUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
