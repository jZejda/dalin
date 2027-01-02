@php
    /** @var \App\Models\TransportOffer|\App\Models\TransportRequest $record */
    $record = $getRecord();
    $offer = $record instanceof \App\Models\TransportRequest ? $record->transportOffer : $record;
@endphp
@if ($offer?->user)
    <div>
        <x-user-identity :user="$offer->user" :name="$offer->driverName()" size="sm" />
    </div>
@endif
