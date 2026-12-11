@php
    $copyright = $this->getCopyright();
    $version = $this->getVersion();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div style="font-size: 0.75rem; line-height: 1.6; color: var(--gray-500); text-align: right;">
            @if (filled($copyright))
                <div>&copy; {{ $copyright }}</div>
            @endif

            @if (filled($version))
                <div>Version {{ $version }}</div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
