{{--
    Filament標準のユーザーカード（filament-panels::widgets.account-widget）を元に、
    「前回のログイン」の行を追加したもの
--}}
@php
    use Filament\Support\Icons\Heroicon;
    use Filament\View\PanelsIconAlias;

    $user = filament()->auth()->user();
    $previous = $this->getPreviousLogin();
@endphp

<x-filament-widgets::widget class="fi-account-widget">
    <x-filament::section>
        <x-filament-panels::avatar.user
            size="lg"
            :user="$user"
            loading="lazy"
        />

        <div class="fi-account-widget-main">
            <h2 class="fi-account-widget-heading">
                {{ __('filament-panels::widgets/account-widget.welcome', ['app' => config('app.name')]) }}
            </h2>

            <p class="fi-account-widget-user-name">
                {{ filament()->getUserName($user) }} さん
                <span style="font-size: 0.875rem; font-weight: normal; color: var(--gray-500);">（権限：{{ $user->role?->getLabel() ?? '未設定' }}）</span>
            </p>

            <p style="margin-top: 0.25rem; font-size: 0.75rem; color: var(--gray-500);">
                前回のログイン（パスワード入力）：
                @if ($previous)
                    {{ \Illuminate\Support\Carbon::parse($previous['datetime'])->format('Y/m/d H:i') }}
                    （IP {{ $previous['ip'] }}　/
                    <span title="{{ $previous['user_agent'] }}" style="cursor: help;">{{ \App\Filament\Widgets\AccountWidget::describeUserAgent($previous['user_agent']) }}</span>）
                @else
                    記録なし
                @endif
            </p>
        </div>

        <form
            action="{{ filament()->getLogoutUrl() }}"
            method="post"
            class="fi-account-widget-logout-form"
        >
            @csrf

            <x-filament::button
                color="gray"
                :icon="Heroicon::ArrowLeftEndOnRectangle"
                :icon-alias="PanelsIconAlias::WIDGETS_ACCOUNT_LOGOUT_BUTTON"
                labeled-from="sm"
                tag="button"
                type="submit"
            >
                {{ __('filament-panels::widgets/account-widget.actions.logout.label') }}
            </x-filament::button>
        </form>
    </x-filament::section>
</x-filament-widgets::widget>
