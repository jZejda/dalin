<?php

return [

    /*
    |--------------------------------------------------------------------------
    | User Mail Notification Page
    |--------------------------------------------------------------------------
    |
    | Překlady pro stránku uživatelských nastavení (UserMailNotification).
    |
    */

    'navigation_label' => 'Uživatelská nastavení',
    'title'            => 'Uživatelská nastavení',

    'mail_page' => [
        'navigation_label' => 'E-mailové nastavení',
        'title'            => 'E-mailové nastavení',
    ],

    'sport_names' => [
        'OB'    => 'Orientační běh',
        'LOB'   => 'Lyžařský orientační běh',
        'MTBO'  => 'Orientace na horských kolech',
        'TRAIL' => 'Trail orienteering',
    ],

    'timing' => [
        'heading' => 'Kdy e-mail poslat',
    ],

    'all_emails' => [
        'toggle'       => 'Posílat na všechny moje e-maily',
        'addresses'    => 'Po zapnutí půjdou e-maily na: :emails',
        'only_account' => 'Zatím máte jen e-mail účtu (:email). Další adresy doplníte u svých závodních profilů.',
    ],

    'breadcrumbs' => [
        'users'    => 'Uživatel',
        'settings' => 'Nastavení',
    ],

    'tabs' => [
        'group_label'      => 'Tabs',
        'display_filters'  => 'Filtry zobrazení',
        'other'            => 'Ostatní',
        'api_key'          => 'API Klíč',
        'calendar'         => 'Kalendář',
    ],

    'sections' => [
        'news' => [
            'heading'     => 'Upozornění na Novinky',
            'description' => 'Zde si můžete nastavit upozornění na novinky veřejné a novinky z členské sekce. Nové novinky vám přijdou jednou denně souhrnně v nastavenou hodinu.',
        ],
        'entry_deadline' => [
            'heading'     => 'Upozornění na blížící se konec přihlášek k závodům',
            'description' => 'Pokud se bude blížit konec přihlášek k závodům, budete na toto upozorněni v e-mailu v uvedený čas s předstihem nastaveným ve volbě počtu dnů před koncem přihlášek.',
        ],
        'weekly_summary' => [
            'heading'     => 'Souhrn závodů u kterých končí termín přihlášek následující týden',
            'description' => 'V nastaveni definujete, které sporty budou v e-mailu souhrnně uvedeny. Souhrn obsahuje závody u kterých končí termín přihlášek následující týden.',
        ],
        'other_mails' => [
            'heading'     => 'Ostatní e-maily',
            'description' => 'Souhrný e-mail před závodem obsahuje informace o akci, startovní časy přihlášených závodníků a parametry jejich kategorií.',
        ],
        'sign_up_permissions' => [
            'heading'     => 'Oprávnění k přihlašování',
            'description' => 'V nastavení můžete udělit právo přihlašovat všechny vámi spravované registrace vybraným uživatelům. Vhodné například pro rodinné příslušníky, kamarády. Právo můžete kdykoliv odvolat.',
        ],
        'api_key' => [
            'heading'     => 'Správa API klíče',
            'description' => 'API klíč slouží pro autentizaci při používání API. Uchovávejte jej v tajnosti.',
        ],
        'calendar' => [
            'heading'     => 'Kalendářové feedy',
            'description' => 'Veřejné feedy jsou dostupné bez přihlášení. Osobní feedy vyžadují vygenerování tokenu a zobrazují pouze vaše závody a tréninky. Feedy lze přidat do Google Calendar, Apple Calendar a dalších aplikací podporujících iCal.',
        ],
    ],

    'form' => [
        'submit'                       => 'Ulož uživatelská nastavení',
        'news_option_public'           => 'Novinky veřejné',
        'news_option_public_helper'    => 'Články z webu klubu, které vidí každý návštěvník.',
        'news_option_members'          => 'Novinky členské sekce',
        'news_option_members_helper'   => 'Interní články jen pro přihlášené členy klubu.',
        'news_time_trigger'            => 'Přibližná hodina upozornění',
        'sport_time_trigger'           => 'Přibližná hodina upozornění',
        'days_before_event_entry_ends' => 'Dnů před ukončením přihlášek',
        'pre_race_summary_enabled'     => 'Souhrn před závodem',
        'pre_race_summary_enabled_helper' => 'Informace o závodě a startovní časy přihlášených závodníků, které spravujete.',
        'pre_race_summary_days_before' => 'Dnů před závodem',
        'pre_race_summary_time_trigger' => 'Přibližná hodina odeslání',
        'event_filters'                => 'Uživatelské filtry listu závodů a událostí.',
        'event_filters_add_action'     => 'Přidej nový filtr',
        'filter_name'                  => 'Název',
        'filter_name_hint'             => 'Titulek filtru.',
        'filter_sport_list'            => 'Sport',
        'filter_sport_event_type'      => 'Typ akce',
        'filter_icon'                  => 'Ikona',
        'users_allow_sign_up_for_race' => 'Uživatelé kteří mě mohou přihlašovat a odhlašovat ze závodů',
    ],

    'common' => [
        'copy' => 'Zkopírovat',
        'copied_title' => 'Zkopírováno',
        'error_title'  => 'Chyba',
    ],

    'api_key' => [
        'buttons' => [
            'generate' => 'Vygenerovat API klíč',
            'regenerate' => 'Přegenerovat klíč',
            'regenerate_confirm' => 'Opravdu chcete přegenerovat API klíč? Starý klíč přestane fungovat.',
            'delete' => 'Smazat klíč',
            'delete_confirm' => 'Opravdu chcete smazat API klíč? Tuto akci nelze vrátit zpět.',
        ],
        'hash' => [
            'heading' => 'Hash API klíče',
            'description' => 'Tento hash použijte v hlavičce x-apikey při volání API. Zůstane viditelný i po obnovení stránky.',
        ],
        'active' => [
            'heading' => 'Aktivní API klíč',
            'description' => 'Máte aktivní API klíč. Hash klíče je zobrazen výše. Můžete jej přegenerovat (starý klíč přestane fungovat) nebo smazat.',
        ],
        'none' => [
            'heading' => 'Žádný API klíč',
            'description' => 'Nemáte vygenerovaný API klíč. Vygenerujte si jej pro přístup k API.',
        ],
        'important' => [
            'heading' => 'Důležité informace',
            'hash_visible' => 'Hash API klíče je zobrazen výše a zůstane viditelný i po obnovení stránky',
            'header' => 'Použijte hash v hlavičce x-apikey při volání API',
            'secret' => 'Uchovávejte hash v tajnosti a nesdílejte jej s nikým',
            'manage' => 'Klíč můžete kdykoliv přegenerovat nebo smazat',
            'regenerate' => 'Po přegenerování přestane starý klíč fungovat',
        ],
    ],

    'calendar' => [
        'buttons' => [
            'generate' => 'Vygenerovat token',
            'regenerate' => 'Přegenerovat token',
            'regenerate_confirm' => 'Opravdu chcete přegenerovat token? Starý token přestane fungovat a všechny odkazy na kanály budou neplatné.',
            'revoke' => 'Zrušit token',
            'revoke_confirm' => 'Opravdu chcete zrušit token? Všechny odkazy na kanály budou neplatné.',
            'add_to_calendar' => 'Přidat do kalendáře',
            'add_to_google' => 'Přidat do Google Kalendáře',
        ],
        'feeds' => [
            'races' => 'Závody',
            'trainings' => 'Tréninky',
        ],
        'public' => [
            'heading' => 'Veřejné kalendáře',
            'description' => 'Veřejné iCal feedy jsou dostupné bez přihlášení. Přidejte je do Google Calendar, Apple Calendar nebo jiné aplikace.',
        ],
        'private' => [
            'heading' => 'Soukromé kalendáře',
            'description' => 'Máte aktivní token pro přístup k iCalendar kanálům. Používejte níže uvedené adresy v aplikacích, které podporují iCalendar formát.',
        ],
        'none' => [
            'heading' => 'Žádný kalendářový token',
            'description' => 'Nemáte vygenerovaný token. Vygenerujte si jej pro přístup k vašim osobním iCalendar kanálům.',
        ],
        'important' => [
            'heading' => 'Důležité informace',
            'purpose' => 'Token slouží pro přístup k vašim osobním iCalendar kanálům',
            'visible' => 'Adresy kanálů jsou vždy viditelné, dokud máte aktivní token',
            'manage' => 'Token můžete kdykoliv přegenerovat nebo zrušit',
            'regenerate' => 'Po přegenerování přestane starý token fungovat',
            'apps' => 'Používejte odkaz na kanál v aplikacích podporujících iCalendar (např. Google Calendar, Apple Calendar, Outlook)',
        ],
    ],

    'actions' => [
        'generate_api_key' => [
            'notification_title' => 'API klíč vygenerován',
            'notification_body'  => 'Nový API klíč byl úspěšně vygenerován. Hash klíče je zobrazen níže a zůstane viditelný i po obnovení stránky.',
        ],
        'regenerate_api_key' => [
            'notification_title' => 'API klíč přegenerován',
            'notification_body'  => 'API klíč byl úspěšně přegenerován. Starý klíč již není platný. Nový hash klíče je zobrazen níže.',
        ],
        'delete_api_key' => [
            'notification_title' => 'API klíč smazán',
            'notification_body'  => 'API klíč byl úspěšně smazán.',
        ],
        'copy_api_key' => [
            'notification_body' => 'API klíč byl zkopírován do schránky.',
        ],
        'generate_calendar_token' => [
            'notification_title' => 'Kalendářový token vygenerován',
            'notification_body'  => 'Nový token byl úspěšně vygenerován.',
        ],
        'regenerate_calendar_token' => [
            'notification_title' => 'Kalendářový token přegenerován',
            'notification_body'  => 'Starý token byl zneplatněn. Nový token byl úspěšně vygenerován.',
        ],
        'revoke_calendar_token' => [
            'notification_title' => 'Kalendářový token zrušen',
            'notification_body'  => 'Token byl úspěšně zrušen.',
        ],
        'copy_calendar_token' => [
            'notification_body' => 'Kalendářový token byl zkopírován do schránky.',
        ],
        'copy_calendar_url' => [
            'notification_body' => 'Adresa kalendářového kanálu byla zkopírována do schránky.',
        ],
        'copy_calendar_url_failed' => [
            'notification_body' => 'Adresu se nepodařilo zkopírovat do schránky.',
        ],
        'enable_all_emails' => [
            'label'              => 'Zapnout všechny e-maily ve všech sekcích',
            'notification_title' => 'Přepínače zapnuty',
            'notification_body'  => 'Aby změna platila, nastavení ještě uložte.',
        ],
        'submit' => [
            'notification_title' => 'Nastavení uloženo',
            'notification_body'  => 'Změny v nastavení byly uloženy.',
        ],
    ],

];
