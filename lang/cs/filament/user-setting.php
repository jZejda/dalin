<?php

return [

    /*
    |--------------------------------------------------------------------------
    | UserSettings page
    |--------------------------------------------------------------------------
    |
    | Překlady pro stránku Můj přehled (UserSettings) a související akce
    | (odeslání e-mailu, změna hesla).
    |
    */

    'heading' => 'Můj přehled',
    'changelog_note' => 'Přehled změn aplikace dalin najdeš v dokumentaci.',

    'actions' => [
        'send_mail' => [
            'label' => 'Pošli e-mail',
            'modal_heading' => 'Pošle e-mail vybraným skupinám uživatelů systému.',
            'modal_description' => 'E-mail je odesílán z fronty každý 5 minut.',
            'modal_submit' => 'Odeslat',
            'subject' => 'Předmět zprávy',
            'reply_to' => 'Adresa pro odpovědi',
            'target_users' => 'Cílová skupina příjemců',
            'target_users_helper' => 'E-mail dostanou jen aktivní uživatelé, případně i jejich aktivní závodní profily. Na každou e-mailovou adresu přijde jen jednou.',
            'target_users_all' => 'Všem aktivním uživatelům',
            'target_users_all_with_race_profiles' => 'Všem aktivním uživatelům a jejich závodním profilům',
            'content' => 'Zpráva',
            'notification_title' => 'E-mail rozeslán',
            'notification_body' => '{1} E-mail byl zařazen k odeslání na :count adresu.|[2,4] E-mail byl zařazen k odeslání na :count adresy.|[5,*] E-mail byl zařazen k odeslání na :count adres.',
            'notification_empty_title' => 'E-mail nebyl odeslán',
            'notification_empty_body' => 'Zvoleným skupinám neodpovídá žádný aktivní uživatel. Zkontrolujte výběr cílové skupiny.',
        ],
    ],

];
