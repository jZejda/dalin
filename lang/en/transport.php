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

    'page_title' => 'Transport',
    'offers_heading' => 'Transport offers',
    'offer_transport' => 'Offer transport',
    'edit_offer' => 'Edit offer',

    'vehicle' => 'Vehicle',
    'club_vehicle_prefix' => '[Club]',
    'driver' => 'Driver',
    'departure_place' => 'From',
    'direction' => 'Direction',
    'seats_offered' => 'Seats offered',
    'free_seats' => 'Free seats',
    'distance_km' => 'Distance',
    'distance_km_suffix' => 'km',
    'contribution' => 'Contribution',
    'contribution_suffix' => 'CZK',
    'contribution_helper' => 'Leave empty if you do not want a contribution.',
    'without_contribution' => 'No contribution',
    'active' => 'Active',

    'empty_offers' => 'No transport offers yet',
    'empty_offers_description' => 'Be the first to offer a ride to this race.',

    'request_seat' => 'Reserve a seat',
    'seats' => 'Number of seats',
    'user' => 'User',
    'trip_params' => 'Trip details',
    'request_status' => 'Request status',
    'note' => 'Note',
    'note_placeholder' => 'E.g. how much luggage I have, where I can be picked up…',
    'request_sent' => 'Request sent',
    'request_sent_body' => 'The driver received an e-mail and can approve or reject the request.',
    'requests_for_my_offers' => 'Passengers and requests in my offers',
    'my_requests' => 'My carpools',
    'decision_confirm' => [
        'page_title' => 'Transport',
        'approve_heading' => 'Approve the carpool request?',
        'reject_heading' => 'Reject the carpool request?',
        'body' => 'The requester will receive your decision by e-mail.',
        'event' => 'Race',
        'requester' => 'Requester',
        'direction' => 'Direction',
        'seats' => 'Seats',
    ],
    'approve' => 'Approve',
    'reject' => 'Reject',
    'cancel_request' => 'Cancel',
    'request_approved' => 'Request approved, the requester received an e-mail.',
    'decision_link_invalid' => 'This link is no longer valid',
    'decision_link_invalid_body' => 'Another driver may have taken over the car. After signing in you will find the requests under Transport on the race page.',
    'request_rejected_capacity' => 'Not enough free seats — the request was rejected.',
    'request_rejected_done' => 'Request rejected, the requester received an e-mail.',
    'cancel_request_modal_heading' => 'Cancel the carpool?',
    'cancel_request_modal_description' => 'The driver will be informed and the seats will be freed for others.',
    'cancel_request_modal_submit' => 'Yes, cancel',
    'tab_free_seats' => 'Free seats in all active offers',
    'request_cancelled_done' => 'The carpool was cancelled.',

    'delete_offer' => 'Delete offer',
    'offer_note' => 'Note for the passengers',
    'offer_note_placeholder' => 'E.g. when and where we meet, how much room there is for luggage…',
    'driver_racer_manager_helper' => 'The driver receives an e-mail, owns the offer and can manage the passengers. If you pick nobody, the offer stays yours.',
    'crew' => 'Passengers',
    'passenger' => 'Passenger',
    'racers' => 'Racers',
    'racers_helper' => 'Lists racers entered in the race who do not have a seat in any car yet.',
    'racer' => 'Who is going',
    'racer_placeholder' => 'Not specified',
    'racer_helper' => 'For several racers send a request for each of them, so it is clear who has transport arranged.',
    'blocked_seat' => 'Blocked seat',
    'blocked_for' => 'For whom',
    'blocked_for_placeholder' => 'E.g. neighbour Peter, a companion, a large backpack…',
    'blocked_for_helper' => 'All members will see this text among the passengers.',
    'added_by' => 'Added by: :name',
    'crew_changed_meanwhile' => 'The change could not be saved',
    'crew_changed_meanwhile_body' => 'The cars have been changed in the meantime. Check the seats and try again.',
    'driver_racer_manager_edit_helper' => 'The driver receives an e-mail, owns the offer and can manage the passengers. If you remove the driver, the offer becomes yours.',
    'driver_racer' => 'Who is driving',
    'driver_racer_placeholder' => 'Nobody from the entered racers',
    'driver_racer_helper' => 'The overview will show that they have transport arranged.',

    'overview' => [
        'heading' => 'Who has transport',
        'racer' => 'Racer',
        'there' => 'There',
        'back' => 'Back',
        'only_missing' => 'Only those still without transport',
        'total' => 'Entered',
        'seated' => 'With transport',
        'own' => 'Own transport',
        'of_that_pending' => 'of that waiting for the driver: :count',
        'missing' => 'Without transport',
        'without_entry_heading' => 'They have a seat in a car but are no longer entered in the race',
        'without_entry_seat' => ':name – driven by :driver',
    ],

    'coverage_enum' => [
        'driver' => 'Driving',
        'seat' => 'Has a seat',
        'own' => 'Own transport',
        'pending' => 'Waiting for the driver',
        'missing' => 'Without transport',
    ],

    'actions' => [
        'assign_to_car' => [
            'label' => 'Add to a car',
            'modal_heading' => ':name – add to a car',
            'car' => 'Car',
            'car_helper' => 'Only cars with a free seat for the chosen direction.',
        ],

        'mark_own' => [
            'label' => 'Own transport',
            'modal_heading' => 'Travelling on their own?',
            'modal_description' => 'The overview will show that no seat in a car is needed.',
            'modal_submit' => 'Save',
            'notification_title' => 'Own transport saved',
        ],

        'unmark_own' => [
            'label' => 'Cancel own transport',
            'notification_title' => 'Own transport cancelled',
        ],

        'add_passengers' => [
            'label' => 'Add passengers',
            'modal_heading' => 'Add passengers to the car',
            'modal_description' => 'The seat is valid right away, no approval needed. The driver and the passengers receive an e-mail.',
            'modal_submit' => 'Add to the car',
            'note_placeholder' => 'E.g. where and when you will meet…',
            'notification_title' => 'Passengers added',
        ],

        'block_seats' => [
            'label' => 'Block a seat',
            'modal_heading' => 'Block a seat in the car',
            'modal_description' => 'For somebody who is not entered in the race.',
            'modal_submit' => 'Block',
            'notification_title' => 'The seat is blocked',
        ],

        'remove_passenger' => [
            'label' => 'Remove from the car',
            'modal_heading' => 'Remove from the car?',
            'modal_description' => 'The seat will be freed. The driver and the passenger receive an e-mail.',
            'modal_submit' => 'Remove',
            'reason' => 'Reason',
            'reason_placeholder' => 'E.g. going with somebody else…',
            'notification_title' => 'The seat is free again',
        ],
    ],

    'mail' => [
        'request_created_subject' => 'New carpool request',
        'request_approved_subject' => 'Carpool request approved',
        'request_rejected_subject' => 'Carpool request rejected',
        'request_cancelled_subject' => 'Passenger cancelled the reservation',
        'offer_cancelled_subject' => 'Transport offer was cancelled',

        'request_created_approve_button' => 'Approve request',
        'request_created_reject_button' => 'Reject request',

        'club' => [
            'seats_value' => '{1} :count seat|[2,*] :count seats',
            'driver_label' => 'Driver',
            'passenger_label' => 'Passenger',
            'direction_label' => 'Direction',
            'seats_label' => 'Number of seats',
            'reserved_seats_label' => 'Reserved seats',
            'cancelled_seats_label' => 'Cancelled seats',
            'departure_label' => 'Departure point',
            'departure_from_label' => 'Departing from',
            'vehicle_label' => 'Your car',
            'added_by_label' => 'Added by',
            'removed_by_label' => 'Removed by',
            'driver_contact_label' => 'Driver e-mail',
            'passenger_contact_label' => 'Passenger e-mail',
        ],

        'request_created_club' => [
            'eyebrow' => 'Carpool · new request',
            'title' => ':passenger wants to ride with you.',
            'lead' => '{1} Asking for :count seat to :event, :date.|[2,*] Asking for :count seats to :event, :date.',
            'note_label' => 'Note with the request',
            'fine' => 'You can handle the request until the race day. You will also find it in DaLin under Transport.',
        ],

        'request_approved_club' => [
            'eyebrow' => 'Carpool · request approved',
            'title' => 'Your seat in the car is confirmed.',
            'lead' => 'Your carpool request to :event, :date, has been approved.',
            'status' => '{1} Approved · :count seat|[2,*] Approved · :count seats',
            'action' => 'Open transport for the race',
            'fine' => 'Arrange the departure details with the driver. You will find the booking in DaLin under Transport.',
        ],

        'request_rejected_club' => [
            'eyebrow' => 'Carpool · request rejected',
            'title' => 'This carpool did not work out.',
            'lead' => 'Your carpool request to :event, :date, has been rejected.',
            'status' => 'Request rejected',
            'action' => 'Browse other transport offers',
            'fine' => 'Look at other transport options for the race or arrange another way to get there.',
        ],

        'request_cancelled_club' => [
            'eyebrow' => 'Carpool · for the driver',
            'title' => ':passenger cancels the booking.',
            'lead' => '{1} :count reserved seat in your car to :event, :date, is free again.|[2,*] :count reserved seats in your car to :event, :date, are free again.',
            'action' => 'Open your transport offer',
            'fine' => 'You will find the current occupancy of your car on the race\'s Transport page.',
        ],

        'offer_cancelled_club' => [
            'eyebrow' => 'Carpool · offer cancelled',
            'title' => 'The driver cancelled the transport offer.',
            'lead' => 'The carpool to :event, :date, is cancelled.',
            'note_label' => 'Plan other transport',
            'note' => 'Your seat request in this offer no longer applies. Have a look at other ways to get there.',
            'action' => 'Browse transport for the race',
            'fine' => 'You will find the current offers in DaLin under Transport.',
        ],

        'driver_assigned' => [
            'subject' => 'You are driving to the race',
            'eyebrow' => 'Carpool · for the driver',
            'title' => 'You are driving to the race.',
            'lead' => 'A manager put you down as the driver to :event, :date.',
            'action' => 'Open transport for the race',
            'fine' => 'You can manage the passengers under Transport on the race page. If you cannot drive, contact the manager.',
        ],

        'driver_replaced' => [
            'subject' => 'You are no longer driving to the race',
            'eyebrow' => 'Carpool · change of driver',
            'title' => 'Another driver took over the car.',
            'lead' => 'You are no longer listed as a driver to :event, :date.',
            'action' => 'Open transport for the race',
            'fine' => 'If you are going to the race, check under Transport that you have a seat.',
        ],

        'driver_changed' => [
            'subject' => 'Change of driver',
            'eyebrow' => 'Carpool · change of driver',
            'title' => 'Somebody else is driving you.',
            'lead' => 'Another driver took over the car to :event, :date. Your seat is still valid.',
            'action' => 'Open transport for the race',
            'fine' => 'Arrange the place and time of departure with the new driver.',
        ],

        'driver_offer_cancelled' => [
            'subject' => 'Your transport offer was cancelled',
            'eyebrow' => 'Carpool · cancelled offer',
            'title' => 'A manager cancelled your offer.',
            'lead' => 'Your transport offer to :event, :date, is no longer valid. The passengers have been informed.',
            'action' => 'Open transport for the race',
            'fine' => 'If you are still driving to the race, contact the manager or create the offer again.',
        ],

        'passengers_added' => [
            'subject' => 'Your carpool is arranged',
            'eyebrow' => 'Carpool · seat in a car',
            'title' => 'Your carpool is arranged.',
            'lead' => 'A seat in a car to :event, :date, is reserved for you.',
            'action' => 'Open transport for the race',
            'fine' => 'Agree on the departure details with the driver. If you do not want the seat, cancel it in DaLin under Transport on the race page.',
        ],

        'passengers_added_driver' => [
            'subject' => 'New passengers in your car',
            'eyebrow' => 'Carpool · for the driver',
            'title' => 'Your car has new passengers.',
            'lead' => 'A seat in your car to :event, :date, has been taken.',
            'action' => 'Open your transport offer',
            'fine' => 'Agree on the departure details together. If it does not suit you, you can remove the passenger under Transport on the race page.',
        ],

        'passenger_removed' => [
            'subject' => 'Your seat in the car was cancelled',
            'eyebrow' => 'Carpool · seat cancelled',
            'title' => 'Your seat in the car is no longer valid.',
            'lead' => 'The carpool booking to :event, :date, was cancelled.',
            'action' => 'Browse other transport offers',
            'fine' => 'Look at other transport options for the race or arrange another way to get there.',
        ],

        'passenger_removed_driver' => [
            'subject' => 'A free seat in your car',
            'eyebrow' => 'Carpool · for the driver',
            'title' => 'A seat in your car is free again.',
            'lead' => 'A booking in your car to :event, :date, was cancelled.',
            'action' => 'Open your transport offer',
            'fine' => 'You will find the current occupancy of your car on the race\'s Transport page.',
        ],
    ],

    'direction_enum' => [
        'there' => 'There only',
        'back' => 'Return only',
        'both' => 'Round trip',
    ],

    'request_status_enum' => [
        'pending' => 'Pending approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ],
];
