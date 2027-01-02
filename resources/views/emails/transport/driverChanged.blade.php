@php
    /** @var string $key */
    /** @var string|null $note */
    /** @var list<array{icon: string, label: string, value: string, wide?: bool}> $facts */
@endphp
<x-mail::club.message
    :eyebrow="__($key.'.eyebrow')"
    :title="__($key.'.title')"
    :lead="__($key.'.lead', ['event' => $eventName, 'date' => $eventDate])"
>
<x-mail::club.facts :items="$facts" />

@if (filled($note))
<x-mail::club.note :label="__('transport.note')" quoted>{{ $note }}</x-mail::club.note>

@endif
@if (filled($transportUrl))
<x-mail::club.actions :url="$transportUrl" :label="__($key.'.action')" />

@endif
<x-mail::club.fine>{{ __($key.'.fine') }}</x-mail::club.fine>
</x-mail::club.message>
