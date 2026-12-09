<div class="space-y-3 text-start text-sm">
    @if ($intro !== null)
        <p>{{ $intro }}</p>
    @endif

    @foreach ($sections as $section)
        {{-- Nothing to lose when there are no chips, so no warning either. --}}
        @if (($section['overwritten'] ?? false) && $section['chips'] !== [])
            <x-filament::callout
                color="warning"
                :icon="\CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon::TriangleAlert"
                :heading="$section['label']"
            >
                <x-slot name="footer">
                    <ul class="list-disc ps-5">
                        @foreach ($section['chips'] as $chip)
                            <li>{{ $chip }}</li>
                        @endforeach
                    </ul>
                </x-slot>
            </x-filament::callout>
        @else
            <div>
                <p class="font-semibold">{{ $section['label'] }}</p>
                <ul class="mt-1 list-disc ps-5">
                    @forelse ($section['chips'] as $chip)
                        <li>{{ $chip }}</li>
                    @empty
                        <li>—</li>
                    @endforelse
                </ul>
            </div>
        @endif
    @endforeach

    @if ($note !== null)
        <p>{{ $note }}</p>
    @endif
</div>
