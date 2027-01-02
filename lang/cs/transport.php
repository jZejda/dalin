<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Transport Module
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default strings for transport
    | offers and requests (spolujízda na závody).
    |
    */

    'page_title' => 'Doprava',
    'offers_heading' => 'Nabídky dopravy',
    'offer_transport' => 'Nabídnout dopravu',
    'edit_offer' => 'Upravit nabídku',

    'vehicle' => 'Vozidlo',
    'club_vehicle_prefix' => '[Klub]',
    'driver' => 'Řidič',
    'departure_place' => 'Odkud',
    'direction' => 'Směr',
    'seats_offered' => 'Nabízených míst',
    'free_seats' => 'Volných míst',
    'distance_km' => 'Vzdálenost',
    'distance_km_suffix' => 'km',
    'contribution' => 'Příspěvek',
    'contribution_suffix' => 'Kč',
    'contribution_helper' => 'Nech prázdné, pokud příspěvek nechceš.',
    'without_contribution' => 'Bez příspěvku',
    'active' => 'Aktivní',

    'empty_offers' => 'Zatím žádné nabídky dopravy',
    'empty_offers_description' => 'Buď první, kdo nabídne spolujízdu na tento závod.',

    'request_seat' => 'Obsadit místo',
    'seats' => 'Počet míst',
    'user' => 'Uživatel',
    'trip_params' => 'Parametry cesty',
    'request_status' => 'Stav žádosti',
    'note' => 'Poznámka',
    'note_placeholder' => 'Např. kolik mám zavazadel, kde mě může vyzvednout…',
    'request_sent' => 'Žádost odeslána',
    'request_sent_body' => 'Řidič dostal e-mail a žádost může schválit nebo zamítnout.',
    'requests_for_my_offers' => 'Osádka a žádosti v mých nabídkách',
    'my_requests' => 'Moje spolujízdy',
    'decision_confirm' => [
        'page_title' => 'Doprava',
        'approve_heading' => 'Schválit žádost o spolujízdu?',
        'reject_heading' => 'Zamítnout žádost o spolujízdu?',
        'body' => 'Žadatel dostane tvoje rozhodnutí e-mailem.',
        'event' => 'Závod',
        'requester' => 'Žadatel',
        'direction' => 'Směr',
        'seats' => 'Míst',
    ],
    'approve' => 'Schválit',
    'reject' => 'Zamítnout',
    'cancel_request' => 'Zrušit',
    'request_approved' => 'Žádost schválena, žadatel dostal e-mail.',
    'decision_link_invalid' => 'Odkaz už neplatí',
    'decision_link_invalid_body' => 'Auto mohl mezitím převzít jiný řidič. Žádosti najdeš po přihlášení u závodu v sekci Doprava.',
    'request_rejected_capacity' => 'Nedostatek volných míst — žádost byla zamítnuta.',
    'request_rejected_done' => 'Žádost zamítnuta, žadatel dostal e-mail.',
    'cancel_request_modal_heading' => 'Zrušit spolujízdu?',
    'cancel_request_modal_description' => 'Řidič bude informován, místo se uvolní pro ostatní.',
    'cancel_request_modal_submit' => 'Ano, zrušit',
    'tab_free_seats' => 'Volná místa ve všech aktivních nabídkách',
    'request_cancelled_done' => 'Spolujízda byla zrušena.',

    'delete_offer' => 'Smazat nabídku',
    'offer_note' => 'Poznámka pro spolujezdce',
    'offer_note_placeholder' => 'Např. v kolik a kde se sejdeme, kolik místa je na zavazadla…',
    'driver_racer_manager_helper' => 'Řidič dostane e-mail, bude mu patřit nabídka a může spravovat osádku. Když nikoho nevybereš, nabídka zůstane u tebe.',
    'crew' => 'Osádka',
    'passenger' => 'Spolujezdec',
    'racers' => 'Závodníci',
    'racers_helper' => 'Nabízí přihlášené na závod, kteří ještě nemají místo v žádném autě.',
    'racer' => 'Kdo pojede',
    'racer_placeholder' => 'Neuvedeno',
    'racer_helper' => 'Pro víc závodníků pošli žádost za každého zvlášť, ať je vidět, kdo má dopravu zajištěnou.',
    'blocked_seat' => 'Blokované místo',
    'blocked_for' => 'Pro koho',
    'blocked_for_placeholder' => 'Např. soused Petr, doprovod, velký batoh…',
    'blocked_for_helper' => 'Text uvidí všichni členové v osádce auta.',
    'added_by' => 'Zapsal(a): :name',
    'crew_changed_meanwhile' => 'Změnu se nepodařilo uložit',
    'crew_changed_meanwhile_body' => 'Obsazení aut se mezitím změnilo. Zkontroluj ho a zkus to znovu.',
    'driver_racer_manager_edit_helper' => 'Řidič dostane e-mail, bude mu patřit nabídka a může spravovat osádku. Když řidiče odebereš, nabídka přejde na tebe.',
    'driver_racer' => 'Kdo řídí',
    'driver_racer_placeholder' => 'Nikdo z přihlášených',
    'driver_racer_helper' => 'V přehledu bude vidět, že má dopravu zajištěnou.',

    'overview' => [
        'heading' => 'Kdo má dopravu',
        'racer' => 'Závodník',
        'there' => 'Tam',
        'back' => 'Zpět',
        'only_missing' => 'Jen ti, kdo ještě nemají dopravu',
        'total' => 'Přihlášeno',
        'seated' => 'S dopravou',
        'own' => 'Vlastní doprava',
        'of_that_pending' => 'z toho čeká na řidiče: :count',
        'missing' => 'Bez dopravy',
        'without_entry_heading' => 'Mají místo v autě, ale na závod už přihlášení nejsou',
        'without_entry_seat' => ':name – veze :driver',
    ],

    'coverage_enum' => [
        'driver' => 'Řídí',
        'seat' => 'Má místo',
        'own' => 'Vlastní doprava',
        'pending' => 'Čeká na řidiče',
        'missing' => 'Bez dopravy',
    ],

    'actions' => [
        'assign_to_car' => [
            'label' => 'Přidat do auta',
            'modal_heading' => ':name – přidat do auta',
            'car' => 'Auto',
            'car_helper' => 'Jen auta s volným místem pro zvolený směr.',
        ],

        'mark_own' => [
            'label' => 'Vlastní doprava',
            'modal_heading' => 'Jede po vlastní ose?',
            'modal_description' => 'V přehledu bude vidět, že místo v autě nepotřebuje.',
            'modal_submit' => 'Uložit',
            'notification_title' => 'Vlastní doprava uložena',
        ],

        'unmark_own' => [
            'label' => 'Zrušit vlastní dopravu',
            'notification_title' => 'Vlastní doprava zrušena',
        ],

        'add_passengers' => [
            'label' => 'Přidat spolujezdce',
            'modal_heading' => 'Přidat spolujezdce do auta',
            'modal_description' => 'Místo platí hned, bez schvalování. Řidič i spolujezdci dostanou e-mail.',
            'modal_submit' => 'Přidat do auta',
            'note_placeholder' => 'Např. kde a v kolik se sejdete…',
            'notification_title' => 'Osádka doplněna',
        ],

        'block_seats' => [
            'label' => 'Zablokovat místo',
            'modal_heading' => 'Zablokovat místo v autě',
            'modal_description' => 'Pro někoho, kdo není přihlášený na závod.',
            'modal_submit' => 'Zablokovat',
            'notification_title' => 'Místo je zablokované',
        ],

        'remove_passenger' => [
            'label' => 'Vyřadit z auta',
            'modal_heading' => 'Vyřadit z auta?',
            'modal_description' => 'Místo se uvolní. Řidič i spolujezdec dostanou e-mail.',
            'modal_submit' => 'Vyřadit',
            'reason' => 'Důvod',
            'reason_placeholder' => 'Např. pojede s někým jiným…',
            'notification_title' => 'Místo je zase volné',
        ],
    ],

    'mail' => [
        'request_created_subject' => 'Nová žádost o spolujízdu',
        'request_approved_subject' => 'Žádost o spolujízdu schválena',
        'request_rejected_subject' => 'Žádost o spolujízdu zamítnuta',
        'request_cancelled_subject' => 'Spolujezdec zrušil rezervaci',
        'offer_cancelled_subject' => 'Nabídka dopravy byla zrušena',

        'request_created_approve_button' => 'Schválit žádost',
        'request_created_reject_button' => 'Zamítnout žádost',

        'club' => [
            'seats_value' => '{1} :count místo|[2,4] :count místa|[5,*] :count míst',
            'driver_label' => 'Řidič',
            'passenger_label' => 'Spolujezdec',
            'direction_label' => 'Směr',
            'seats_label' => 'Počet míst',
            'reserved_seats_label' => 'Rezervovaná místa',
            'cancelled_seats_label' => 'Zrušená místa',
            'departure_label' => 'Místo odjezdu',
            'departure_from_label' => 'Odjezd z',
            'vehicle_label' => 'Tvoje auto',
            'added_by_label' => 'Zapsal(a)',
            'removed_by_label' => 'Vyřadil(a)',
            'driver_contact_label' => 'E-mail na řidiče',
            'passenger_contact_label' => 'E-mail na spolujezdce',
        ],

        'request_created_club' => [
            'eyebrow' => 'Spolujízda · nová žádost',
            'title' => ':passenger chce jet s tebou.',
            'lead' => '{1} Žádá o :count místo na :event, :date.|[2,4] Žádá o :count místa na :event, :date.|[5,*] Žádá o :count míst na :event, :date.',
            'note_label' => 'Poznámka k žádosti',
            'fine' => 'Žádost můžeš vyřídit do dne závodu. Najdeš ji také v DaLinu v sekci Doprava.',
        ],

        'request_approved_club' => [
            'eyebrow' => 'Spolujízda · žádost schválena',
            'title' => 'Máš potvrzené místo v autě.',
            'lead' => 'Tvoje žádost o spolujízdu na :event, :date, byla schválena.',
            'status' => '{1} Schváleno · :count místo|[2,4] Schváleno · :count místa|[5,*] Schváleno · :count míst',
            'action' => 'Otevřít dopravu k závodu',
            'fine' => 'Domluv si s řidičem podrobnosti odjezdu. Rezervaci najdeš v DaLinu v sekci Doprava.',
        ],

        'request_rejected_club' => [
            'eyebrow' => 'Spolujízda · žádost zamítnuta',
            'title' => 'Tentokrát spolujízda nevyšla.',
            'lead' => 'Tvoje žádost o spolujízdu na :event, :date, byla zamítnuta.',
            'status' => 'Žádost zamítnuta',
            'action' => 'Prohlédnout další nabídky dopravy',
            'fine' => 'Podívej se na další možnosti dopravy k závodu nebo si zajisti jiný způsob cesty.',
        ],

        'request_cancelled_club' => [
            'eyebrow' => 'Spolujízda · pro řidiče',
            'title' => ':passenger ruší rezervaci.',
            'lead' => '{1} Na :event, :date, se ve tvém autě uvolnilo :count rezervované místo.|[2,4] Na :event, :date, se ve tvém autě uvolnila :count rezervovaná místa.|[5,*] Na :event, :date, se ve tvém autě uvolnilo :count rezervovaných míst.',
            'action' => 'Otevřít svoji nabídku dopravy',
            'fine' => 'Aktuální obsazení auta najdeš v sekci Doprava u závodu.',
        ],

        'offer_cancelled_club' => [
            'eyebrow' => 'Spolujízda · nabídka zrušena',
            'title' => 'Řidič zrušil nabídku dopravy.',
            'lead' => 'Spolujízda na :event, :date, se ruší.',
            'note_label' => 'Počítej s jinou dopravou',
            'note' => 'Tvoje žádost o místo v této nabídce už neplatí. Podívej se na další možnosti cesty.',
            'action' => 'Prohlédnout dopravu k závodu',
            'fine' => 'Aktuální nabídky najdeš v DaLinu v sekci Doprava.',
        ],

        'driver_assigned' => [
            'subject' => 'Řídíš na závod',
            'eyebrow' => 'Spolujízda · pro řidiče',
            'title' => 'Na závod řídíš ty.',
            'lead' => 'Správce tě zapsal jako řidiče na :event, :date.',
            'action' => 'Otevřít dopravu k závodu',
            'fine' => 'Osádku můžeš spravovat v sekci Doprava u závodu. Pokud řídit nemůžeš, domluv se se správcem.',
        ],

        'driver_replaced' => [
            'subject' => 'Na závod už neřídíš',
            'eyebrow' => 'Spolujízda · změna řidiče',
            'title' => 'Auto převzal jiný řidič.',
            'lead' => 'Na :event, :date, už tě jako řidiče neevidujeme.',
            'action' => 'Otevřít dopravu k závodu',
            'fine' => 'Pokud na závod jedeš, zkontroluj si v sekci Doprava, že máš zajištěné místo.',
        ],

        'driver_changed' => [
            'subject' => 'Změna řidiče',
            'eyebrow' => 'Spolujízda · změna řidiče',
            'title' => 'Veze tě jiný řidič.',
            'lead' => 'Na :event, :date, auto převzal jiný řidič. Tvoje místo platí dál.',
            'action' => 'Otevřít dopravu k závodu',
            'fine' => 'Místo a čas odjezdu si domluv s novým řidičem.',
        ],

        'driver_offer_cancelled' => [
            'subject' => 'Tvoje nabídka dopravy byla zrušena',
            'eyebrow' => 'Spolujízda · zrušená nabídka',
            'title' => 'Správce zrušil tvoji nabídku.',
            'lead' => 'Tvoje nabídka dopravy na :event, :date, už neplatí. Spolujezdci dostali zprávu.',
            'action' => 'Otevřít dopravu k závodu',
            'fine' => 'Pokud na závod přesto jedeš autem, domluv se se správcem nebo nabídku vytvoř znovu.',
        ],

        'passengers_added' => [
            'subject' => 'Máš zajištěnou spolujízdu',
            'eyebrow' => 'Spolujízda · místo v autě',
            'title' => 'Spolujízda je zajištěná.',
            'lead' => 'Na :event, :date, je pro tebe rezervované místo v autě.',
            'action' => 'Otevřít dopravu k závodu',
            'fine' => 'Podrobnosti odjezdu si domluv s řidičem. Pokud místo nechceš, zruš ho v DaLinu v sekci Doprava u závodu.',
        ],

        'passengers_added_driver' => [
            'subject' => 'Nová osádka v tvém autě',
            'eyebrow' => 'Spolujízda · pro řidiče',
            'title' => 'V tvém autě přibyla osádka.',
            'lead' => 'Na :event, :date, máš v autě nově obsazené místo.',
            'action' => 'Otevřít svoji nabídku dopravy',
            'fine' => 'Podrobnosti odjezdu si domluvte spolu. Pokud to nevyhovuje, můžeš spolujezdce vyřadit v sekci Doprava u závodu.',
        ],

        'passenger_removed' => [
            'subject' => 'Tvoje místo v autě bylo zrušeno',
            'eyebrow' => 'Spolujízda · místo zrušeno',
            'title' => 'Tvoje místo v autě už neplatí.',
            'lead' => 'Rezervace spolujízdy na :event, :date, byla zrušena.',
            'action' => 'Prohlédnout další nabídky dopravy',
            'fine' => 'Podívej se na další možnosti dopravy k závodu nebo si zajisti jiný způsob cesty.',
        ],

        'passenger_removed_driver' => [
            'subject' => 'Uvolněné místo v tvém autě',
            'eyebrow' => 'Spolujízda · pro řidiče',
            'title' => 'V tvém autě se uvolnilo místo.',
            'lead' => 'Na :event, :date, byla zrušena rezervace v tvém autě.',
            'action' => 'Otevřít svoji nabídku dopravy',
            'fine' => 'Aktuální obsazení auta najdeš v sekci Doprava u závodu.',
        ],
    ],

    'direction_enum' => [
        'there' => 'Jen tam',
        'back' => 'Jen zpět',
        'both' => 'Tam i zpět',
    ],

    'request_status_enum' => [
        'pending' => 'Čeká na schválení',
        'approved' => 'Schváleno',
        'rejected' => 'Zamítnuto',
        'cancelled' => 'Zrušeno',
    ],
];
