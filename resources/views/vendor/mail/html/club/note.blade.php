@props([
    'label',
    'quoted' => false,
])
@php
// Quoted text comes from users (the slot is already HTML-escaped). A blank line would end the HTML block
// and the rest would be parsed as Markdown, so line breaks must not reach the parser.
$quotedText = preg_replace('/[ \t]*\R[ \t]*/u', '<br>', mb_scrub(trim((string) $slot)));
@endphp
<table class="club-note club-soft" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<p class="club-note-label">{{ $label }}</p>
<p>@if ($quoted){{ __('mail/common.club_layout.quote_open') }}{!! $quotedText !!}{{ __('mail/common.club_layout.quote_close') }}@else{{ $slot }}@endif</p>
</td>
</tr>
</table>
