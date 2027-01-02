@props([
    'name',
    'detail' => null,
    'extra' => null,
    'lines' => [],
    'amount' => null,
])
@php
$brand = \App\Services\Mail\MailBranding::fromSettings();
// A line break typed by a user would let the rest of the text be parsed as Markdown
$oneLine = static fn (?string $text): string => (string) preg_replace('/\s*\R\s*/u', ' ', mb_scrub((string) $text));
@endphp
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="club-person">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td valign="top">
<p class="club-person-name">{{ $oneLine($name) }}@if (filled($detail)) &middot; {{ $oneLine($detail) }}@endif @if (filled($extra))<span class="club-person-extra">&nbsp; {{ $extra }}</span>@endif</p>
@foreach ($lines as $line)
<p class="club-meta">@if (filled($line['icon'] ?? null))<img class="club-icon" src="{{ $brand->iconUrl($line['icon']) }}" width="16" height="16" alt="">@endif{{ $oneLine($line['text']) }}</p>
@endforeach
</td>
@if (filled($amount))
<td class="club-person-amount" align="right" valign="top">{{ $amount }}</td>
@endif
</tr>
</table>
</td>
</tr>
</table>
