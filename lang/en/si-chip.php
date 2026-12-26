<?php

return [

    'sport' => [
        0 => 'All',
        1 => 'Foot-O',
        2 => 'Ski-O',
        3 => 'MTBO',
        4 => 'TRAIL',
    ],

    'type' => [
        0 => 'All',
        1 => 'SI contact',
        2 => 'SI contactless',
        3 => 'SI contactless BS11',
        4 => 'manual',
        5 => 'ToePunch',
    ],

    'form' => [
        'si' => 'Chip number',
        'sport' => 'Sport',
        'type' => 'Chip type',
        'extra_chips' => 'Additional chips',
        'extra_chips_helper' => 'Up to two additional chips, e.g. for another sport. An entry is pre-filled with the chip matching the event sport, otherwise the default one.',
        'add_chip' => 'Add chip',
    ],

    'table' => [
        'extra_chips' => 'Additional chips',
    ],

    'status' => [
        'in_sync' => 'In sync',
        'differs' => 'Differs',
        'missing_in_oris' => 'Missing in ORIS',
        'missing_in_dalin' => 'Missing in Dalin',
        'not_linked' => 'Not found in ORIS',
        'unknown' => 'Unknown',
    ],

    'person_fields' => [
        'firstname' => 'first name',
        'lastname' => 'last name',
        'email' => 'e-mail',
        'street' => 'street',
        'city' => 'city',
        'zip' => 'ZIP code',
        'country' => 'country',
    ],

    'errors' => [
        'not_configured' => 'The ORIS club key is missing or demo mode is on.',
        'too_many_chips' => 'ORIS can store at most :max chips.',
        'person_incomplete' => 'ORIS is missing required person data (:fields), so the chips cannot be written. Fill it in in ORIS, Dalin picks the change up within 10 minutes.',
        'edit_failed' => 'ORIS rejected the chip change (status: :status).',
        'not_linked' => 'The registration was not found in ORIS.',
        'nothing_to_push' => 'The registration has no chip in Dalin, nothing is sent.',
        'pull_failed' => 'Could not take the chips over.',
        'no_club_key' => 'The ORIS club key (ORIS_GENERAL_CLUBKEY) is not configured.',
        'request_failed' => 'Could not connect to ORIS.',
        'invalid_response' => 'ORIS returned an unexpected response. Check the club key.',
    ],

    'overview' => [
        'missing_in_oris' => 'Missing in ORIS: :fields',
        'navigation_label' => 'Chips Dalin × ORIS',
        'title' => 'SI chips comparison Dalin × ORIS',
        'description' => 'Overview of registrations and their SI chips in Dalin and in ORIS. You can take the chips over from ORIS into Dalin for each registration separately.',
        'not_configured' => 'ORIS connection is not set up',
        'load_failed' => 'Could not load ORIS',
        'columns' => [
            'member' => 'Registration',
            'dalin' => 'Chips in Dalin',
            'oris' => 'Chips in ORIS',
            'status' => 'Status',
            'none' => '—',
        ],
        'filters' => [
            'only_differences' => 'Differences only',
            'status' => 'Status',
            'active' => 'Active registrations only',
        ],
        'actions' => [
            'refresh' => [
                'label' => 'Refresh from ORIS',
                'notification_title' => 'ORIS data refreshed',
            ],
            'pull' => [
                'label' => 'Take over from ORIS',
                'modal_heading' => 'Take over chips from ORIS',
                'modal_intro' => 'Registration :name',
                'modal_new' => 'In Dalin it will be set to:',
                'modal_old' => 'Current Dalin chips that will be overwritten:',
                'modal_submit' => 'Take over',
                'notification_title' => 'Chips taken over from ORIS',
                'notification_body' => ':name now has the same chips as ORIS.',
            ],
            'push' => [
                'label' => 'Send to ORIS',
                'modal_heading' => 'Send chips to ORIS',
                'modal_intro' => 'Registration :name',
                'modal_new' => 'In ORIS it will be set to:',
                'modal_old' => 'Current ORIS chips that will be overwritten:',
                'modal_note' => 'Other personal data in ORIS stays unchanged.',
                'modal_submit' => 'Send to ORIS',
                'notification_title' => 'Chips sent to ORIS',
                'notification_body' => ':name now has the same chips in ORIS as in Dalin.',
                'notification_failed' => 'Could not send the chips to ORIS',
            ],
        ],
        'empty_no_differences' => 'All chips match ORIS',
        'empty_heading' => 'No registrations',
    ],

    'profile' => [
        'differs_heading' => 'The chip in ORIS differs',
        'not_linked_heading' => 'Registration not found in ORIS',
        'not_linked_description' => 'This registration is not among the club members in ORIS, so the chips cannot be compared or sent there. Check the registration number.',
        'sync_action' => 'Sync chip to ORIS',
        'differs_notice' => 'In ORIS: :oris. In Dalin: :dalin.',
        'modal_heading' => 'Update the chip in ORIS too?',
        'modal_oris' => 'In ORIS you have (these chips will be overwritten):',
        'modal_dalin' => 'In Dalin you have:',
        'modal_note' => 'It is better to keep the chip up to date in both systems - entering directly at races and relay rosters use the chip from ORIS. Do you want to update it in ORIS too?',
        'modal_submit' => 'Yes, update in ORIS',
        'modal_cancel' => 'No, keep it',
        'notification_title' => 'The chip was updated in ORIS',
        'notification_failed' => 'Could not update the chip in ORIS',
    ],

    'validation' => [
        'same_as_primary' => 'This chip is already set as the default one.',
    ],

];
