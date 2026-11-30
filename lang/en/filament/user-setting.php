<?php

return [

    /*
    |--------------------------------------------------------------------------
    | UserSettings page
    |--------------------------------------------------------------------------
    |
    | Translations for the My overview page (UserSettings) and related
    | actions (sending mail, changing password).
    |
    */

    'heading' => 'My overview',
    'changelog_note' => 'The dalin app changelog is available in the documentation.',

    'actions' => [
        'send_mail' => [
            'label' => 'Send email',
            'modal_heading' => 'Sends an email to selected groups of system users.',
            'modal_description' => 'The email is sent from the queue every 5 minutes.',
            'modal_submit' => 'Send',
            'subject' => 'Message subject',
            'reply_to' => 'Reply-to address',
            'target_users' => 'Target group of recipients',
            'target_users_helper' => 'Only active users receive the email, optionally their active race profiles too. Each email address gets it just once.',
            'target_users_all' => 'All active users',
            'target_users_all_with_race_profiles' => 'All active users and their race profiles',
            'content' => 'Message',
            'notification_title' => 'Email sent',
            'notification_body' => '{1} The email has been queued for :count address.|[2,*] The email has been queued for :count addresses.',
            'notification_empty_title' => 'Email not sent',
            'notification_empty_body' => 'No active user matches the selected groups. Check the target group selection.',
        ],
    ],

];
