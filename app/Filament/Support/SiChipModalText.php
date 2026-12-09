<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Contracts\View\View;

/**
 * Modal body for the SI chip sync dialogs: every chip on its own bullet instead of one run-on sentence.
 */
final class SiChipModalText
{
    /**
     * @param  list<array{label: string, chips: list<string>, overwritten?: bool}>  $sections  a heading followed by a bullet list;
     *                                                                                         overwritten chips are highlighted as a warning
     */
    public static function make(array $sections, ?string $intro = null, ?string $note = null): View
    {
        return view('filament.si-chips.modal-text', [
            'sections' => $sections,
            'intro' => $intro,
            'note' => $note,
        ]);
    }
}
