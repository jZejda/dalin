@php
    /** @var \App\Models\TransportRequest $transportRequest */
    /** @var 'approve'|'reject' $decision */
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ config('app.name') }} | {{ __('transport.decision_confirm.page_title') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; margin: 0; padding: 2rem 1rem; }
        .card { max-width: 32rem; margin: 3rem auto; background: #fff; border-radius: 0.75rem; padding: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,.1); text-align: center; }
        h1 { font-size: 1.25rem; margin: 0 0 .5rem; color: #111827; }
        p { color: #4b5563; margin: .25rem 0; }
        .detail { margin: 1.25rem 0; padding: 1rem 0; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; }
        button { font: inherit; font-weight: 600; color: #fff; border: 0; border-radius: .5rem; padding: .75rem 1.5rem; cursor: pointer; }
        .approve { background: #15803d; }
        .reject { background: #b91c1c; }
    </style>
</head>
<body>
<div class="card">
    <h1>{{ __('transport.decision_confirm.'.$decision.'_heading') }}</h1>
    <p>{{ __('transport.decision_confirm.body') }}</p>

    <div class="detail">
        <p>{{ __('transport.decision_confirm.event') }}: <strong>{{ $transportRequest->transportOffer?->sportEvent?->name }}</strong></p>
        <p>{{ __('transport.decision_confirm.requester') }}: <strong>{{ $transportRequest->passengerName() }}</strong></p>
        <p>{{ __('transport.decision_confirm.direction') }}: {{ $transportRequest->direction->label() }} | {{ __('transport.decision_confirm.seats') }}: {{ $transportRequest->seats }}</p>
        @if (filled($transportRequest->note))
            <p>{{ __('transport.note') }}: {{ $transportRequest->note }}</p>
        @endif
    </div>

    {{-- No action: the form posts to the current URL, which carries the signature. --}}
    <form method="post">
        @csrf
        <button type="submit" class="{{ $decision }}">{{ __('transport.'.$decision) }}</button>
    </form>
</div>
</body>
</html>
