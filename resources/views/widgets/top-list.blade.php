<x-filament-widgets::widget>
    <x-filament::section :heading="$heading" :description="$description">
        @if ($failed)
            <p style="font-size: .875rem; opacity: .7;">Even niet beschikbaar, probeer het over een paar minuten opnieuw.</p>
        @elseif (count($rows) === 0)
            <p style="font-size: .875rem; opacity: .7;">{{ $empty }}</p>
        @else
            <div style="display: flex; justify-content: space-between; font-size: .75rem; opacity: .6; margin-bottom: .5rem;">
                <span></span><span>{{ $column }}</span>
            </div>
            <ul style="display: grid; gap: .375rem; margin: 0; padding: 0; list-style: none;">
                @foreach ($rows as $row)
                    <li style="position: relative; display: flex; justify-content: space-between; gap: 1rem; padding: .375rem .5rem; font-size: .875rem; border-radius: .375rem; overflow: hidden;">
                        <span aria-hidden="true" style="position: absolute; inset: 0 auto 0 0; width: {{ $row['share'] }}%; background: currentColor; opacity: .07;"></span>
                        <span style="position: relative; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                        <span style="position: relative; font-variant-numeric: tabular-nums; font-weight: 600;">{{ $row['formatted'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
