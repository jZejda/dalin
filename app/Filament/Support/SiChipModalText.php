<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/**
 * Modal body for the SI chip sync dialogs: every chip on its own bullet instead of one run-on sentence.
 * Inline styles on purpose - the markup lives in PHP, not in a Blade view the Tailwind build scans.
 */
final class SiChipModalText
{
    /**
     * @param  list<array{label: string, chips: list<string>}>  $sections  a heading followed by a bullet list
     */
    public static function make(array $sections, ?string $intro = null, ?string $note = null): HtmlString
    {
        $html = '<div style="text-align: start;">';

        if ($intro !== null) {
            $html .= '<p>'.e($intro).'</p>';
        }

        foreach ($sections as $section) {
            $items = $section['chips'] === [] ? ['—'] : $section['chips'];

            $html .= '<p style="margin-top: 0.75rem; font-weight: 600;">'.e($section['label']).'</p>';
            $html .= '<ul style="margin-top: 0.25rem; padding-inline-start: 1.25rem; list-style: disc;">';

            foreach ($items as $item) {
                $html .= '<li>'.e($item).'</li>';
            }

            $html .= '</ul>';
        }

        if ($note !== null) {
            $html .= '<p style="margin-top: 1rem;">'.e($note).'</p>';
        }

        return new HtmlString($html.'</div>');
    }
}
