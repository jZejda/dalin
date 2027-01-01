<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Sections of the e-mail settings page. The value is the key in the mail `user_settings` options
 * (and the page property) saying whether the section also goes to the race profile addresses.
 */
enum MailNotificationSection: string
{
    case News = 'news_all_emails';
    case EntryDeadline = 'sport_all_emails';
    case WeeklySummary = 'week_report_all_emails';
    case PreRaceSummary = 'pre_race_summary_all_emails';
}
