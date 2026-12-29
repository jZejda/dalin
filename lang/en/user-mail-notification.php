<?php

return [

    /*
    |--------------------------------------------------------------------------
    | User Mail Notification Page
    |--------------------------------------------------------------------------
    |
    | Translations for the user settings page (UserMailNotification).
    |
    */

    'navigation_label' => 'User settings',
    'title'            => 'User settings',

    'mail_page' => [
        'navigation_label' => 'E-mail settings',
        'title'            => 'E-mail settings',
    ],

    'sport_names' => [
        'OB'    => 'Foot orienteering',
        'LOB'   => 'Ski orienteering',
        'MTBO'  => 'Mountain bike orienteering',
        'TRAIL' => 'Trail orienteering',
    ],

    'timing' => [
        'heading' => 'When to send the e-mail',
    ],

    'all_emails' => [
        'toggle'       => 'Send to all my e-mail addresses',
        'addresses'    => 'When on, e-mails go to: :emails',
        'only_account' => 'You only have the account address so far (:email). Add more addresses in your race profiles.',
    ],

    'breadcrumbs' => [
        'users'    => 'User',
        'settings' => 'Settings',
    ],

    'tabs' => [
        'group_label'      => 'Tabs',
        'display_filters'  => 'Display filters',
        'other'            => 'Other',
        'api_key'          => 'API Key',
        'calendar'         => 'Calendar',
    ],

    'sections' => [
        'news' => [
            'heading'     => 'News notifications',
            'description' => 'Here you can set up notifications for public news and news from the members section. New posts arrive once a day as a digest at the hour you set.',
        ],
        'entry_deadline' => [
            'heading'     => 'Notifications about the approaching end of race entries',
            'description' => 'If the entry deadline for races is approaching, you will be notified by e-mail at the specified time, in advance according to the number of days before the entry deadline that you set.',
        ],
        'weekly_summary' => [
            'heading'     => 'Summary of races whose entry deadline ends next week',
            'description' => 'In the settings you define which sports will be summarized in the e-mail. The summary contains races whose entry deadline ends next week.',
        ],
        'other_mails' => [
            'heading'     => 'Other e-mails',
            'description' => 'The pre-race summary e-mail contains information about the event, the start times of entered racers and the parameters of their classes.',
        ],
        'sign_up_permissions' => [
            'heading'     => 'Entry permissions',
            'description' => 'In the settings you can grant selected users the right to enter and withdraw all registrations you manage. Suitable for example for family members or friends. The right can be revoked at any time.',
        ],
        'api_key' => [
            'heading'     => 'API key management',
            'description' => 'The API key is used for authentication when using the API. Keep it secret.',
        ],
        'calendar' => [
            'heading'     => 'Calendar feeds',
            'description' => 'Public feeds are available without logging in. Personal feeds require generating a token and show only your races and trainings. Feeds can be added to Google Calendar, Apple Calendar and other applications supporting iCal.',
        ],
    ],

    'form' => [
        'submit'                       => 'Save user settings',
        'news_option_public'           => 'Public news',
        'news_option_public_helper'    => 'Articles on the club website that every visitor can see.',
        'news_option_members'          => 'Members section news',
        'news_option_members_helper'   => 'Internal articles for signed-in club members only.',
        'news_time_trigger'            => 'Approximate notification hour',
        'sport_time_trigger'           => 'Approximate notification hour',
        'days_before_event_entry_ends' => 'Days before entry deadline',
        'pre_race_summary_enabled'     => 'Pre-race summary',
        'pre_race_summary_enabled_helper' => 'Race information and start times of the entered racers you manage.',
        'pre_race_summary_days_before' => 'Days before the race',
        'pre_race_summary_time_trigger' => 'Approximate sending hour',
        'event_filters'                => 'User filters for the race and event list.',
        'event_filters_add_action'     => 'Add new filter',
        'filter_name'                  => 'Name',
        'filter_name_hint'             => 'Filter title.',
        'filter_sport_list'            => 'Sport',
        'filter_sport_event_type'      => 'Event type',
        'filter_icon'                  => 'Icon',
        'users_allow_sign_up_for_race' => 'Users who can sign me up and withdraw me from races',
    ],

    'common' => [
        'copy' => 'Copy',
        'copied_title' => 'Copied',
        'error_title'  => 'Error',
    ],

    'api_key' => [
        'buttons' => [
            'generate' => 'Generate API key',
            'regenerate' => 'Regenerate key',
            'regenerate_confirm' => 'Really regenerate the API key? The old key stops working.',
            'delete' => 'Delete key',
            'delete_confirm' => 'Really delete the API key? This cannot be undone.',
        ],
        'hash' => [
            'heading' => 'API key hash',
            'description' => 'Send this hash in the x-apikey header when calling the API. It stays visible after reloading the page.',
        ],
        'active' => [
            'heading' => 'Active API key',
            'description' => 'You have an active API key. Its hash is shown above. You can regenerate it (the old key stops working) or delete it.',
        ],
        'none' => [
            'heading' => 'No API key',
            'description' => 'You have not generated an API key yet. Generate one to access the API.',
        ],
        'important' => [
            'heading' => 'Important information',
            'hash_visible' => 'The API key hash is shown above and stays visible after reloading the page',
            'header' => 'Send the hash in the x-apikey header when calling the API',
            'secret' => 'Keep the hash secret and do not share it with anyone',
            'manage' => 'You can regenerate or delete the key at any time',
            'regenerate' => 'After regeneration the old key stops working',
        ],
    ],

    'calendar' => [
        'buttons' => [
            'generate' => 'Generate token',
            'regenerate' => 'Regenerate token',
            'regenerate_confirm' => 'Really regenerate the token? The old token stops working and all feed links become invalid.',
            'revoke' => 'Revoke token',
            'revoke_confirm' => 'Really revoke the token? All feed links become invalid.',
            'add_to_calendar' => 'Add to calendar',
            'add_to_google' => 'Add to Google Calendar',
        ],
        'feeds' => [
            'races' => 'Races',
            'trainings' => 'Trainings',
        ],
        'public' => [
            'heading' => 'Public calendars',
            'description' => 'Public iCal feeds are available without logging in. Add them to Google Calendar, Apple Calendar or another app.',
        ],
        'private' => [
            'heading' => 'Private calendars',
            'description' => 'You have an active token for your iCalendar feeds. Use the addresses below in apps that support the iCalendar format.',
        ],
        'none' => [
            'heading' => 'No calendar token',
            'description' => 'You have not generated a token yet. Generate one to access your personal iCalendar feeds.',
        ],
        'important' => [
            'heading' => 'Important information',
            'purpose' => 'The token gives access to your personal iCalendar feeds',
            'visible' => 'Feed addresses stay visible as long as you have an active token',
            'manage' => 'You can regenerate or revoke the token at any time',
            'regenerate' => 'After regeneration the old token stops working',
            'apps' => 'Use the feed link in apps that support iCalendar (e.g. Google Calendar, Apple Calendar, Outlook)',
        ],
    ],

    'actions' => [
        'generate_api_key' => [
            'notification_title' => 'API key generated',
            'notification_body'  => 'A new API key has been successfully generated. The key hash is shown below and remains visible even after the page is refreshed.',
        ],
        'regenerate_api_key' => [
            'notification_title' => 'API key regenerated',
            'notification_body'  => 'The API key has been successfully regenerated. The old key is no longer valid. The new key hash is shown below.',
        ],
        'delete_api_key' => [
            'notification_title' => 'API key deleted',
            'notification_body'  => 'The API key has been successfully deleted.',
        ],
        'copy_api_key' => [
            'notification_body' => 'The API key has been copied to the clipboard.',
        ],
        'generate_calendar_token' => [
            'notification_title' => 'Calendar token generated',
            'notification_body'  => 'A new token has been successfully generated.',
        ],
        'regenerate_calendar_token' => [
            'notification_title' => 'Calendar token regenerated',
            'notification_body'  => 'The old token has been invalidated. A new token has been successfully generated.',
        ],
        'revoke_calendar_token' => [
            'notification_title' => 'Calendar token revoked',
            'notification_body'  => 'The token has been successfully revoked.',
        ],
        'copy_calendar_token' => [
            'notification_body' => 'The calendar token has been copied to the clipboard.',
        ],
        'copy_calendar_url' => [
            'notification_body' => 'The calendar feed address has been copied to the clipboard.',
        ],
        'copy_calendar_url_failed' => [
            'notification_body' => 'The address could not be copied to the clipboard.',
        ],
        'enable_all_emails' => [
            'label'              => 'Turn on all addresses in every section',
            'notification_title' => 'Toggles turned on',
            'notification_body'  => 'Save the settings for the change to take effect.',
        ],
        'submit' => [
            'notification_title' => 'Settings saved',
            'notification_body'  => 'The settings changes have been saved.',
        ],
    ],

];
