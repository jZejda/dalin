<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\MailNotificationSection;
use App\Models\User;
use App\Models\UserRaceProfile;
use App\Models\UserSetting;
use Illuminate\Database\Seeder;

/**
 * A parent managing two children: both share one address, so the e-mail settings show that it is used only once.
 */
class DemoMailNotificationSeeder extends Seeder
{
    public function run(): void
    {
        $member = User::query()->where('email', '=', 'member@demo.cz')->firstOrFail();

        foreach ([['Eliška', 'D', 'ABC1351'], ['Matěj', 'H', 'ABC1502']] as [$firstName, $gender, $regNumber]) {
            UserRaceProfile::query()->create([
                'user_id' => $member->id,
                'first_name' => $firstName,
                'last_name' => 'Demo',
                'reg_number' => $regNumber,
                'gender' => $gender,
                'email' => 'deti@demo.cz',
                'active' => true,
            ]);
        }

        UserSetting::query()->updateOrCreate(
            ['user_id' => $member->id, 'type' => UserSetting::TYPE_MAIL],
            ['options' => [
                'news' => ['0', '1'],
                'news_time_trigger' => 17,
                MailNotificationSection::News->value => true,
                'sport' => ['1'],
                'sport_time_trigger' => 17,
                'days_before_event_entry_ends' => 4,
                MailNotificationSection::EntryDeadline->value => false,
                'week_report_by_sport' => ['1'],
                MailNotificationSection::WeeklySummary->value => false,
                'pre_race_summary_enabled' => true,
                'pre_race_summary_days_before' => 1,
                'pre_race_summary_time_trigger' => 17,
                MailNotificationSection::PreRaceSummary->value => true,
            ]],
        );
    }
}
