<x-filament-widgets::widget>
    {{-- カードを縦に並べる（カード同士の間隔はダッシュボードのカード間と同じ程度） --}}
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        @foreach ($this->getCards() as $card)
            <x-filament::section :heading="$card['title']">
                {{-- 画像（ある場合のみ）：タイトルの下・本文の上に、横幅に合わせて表示 --}}
                @if ($card['image'])
                    <img
                        src="{{ $card['image'] }}"
                        alt="{{ $card['title'] }}"
                        loading="lazy"
                        style="display: block; max-width: 100%; height: auto; margin-bottom: 1rem; border-radius: 0.5rem;"
                    >
                @endif

                {{-- 改行・空白をそのまま表示（pre-wrap）。div の開始・終了タグと本文の間に改行を入れないこと --}}
                <div style="white-space: pre-wrap; overflow-wrap: anywhere; font-size: 0.875rem; line-height: 1.7;">{!! $card['html'] !!}</div>

                <p style="margin-top: 0.75rem; text-align: right; font-size: 0.75rem; color: var(--gray-500);">
                    {{ $card['updated'] }}
                </p>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-widgets::widget>
