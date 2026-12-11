{{--
    左メニュー最上部の見出し「MENU ＜」と開閉ボタン（PC幅のみ）
    AdminPanelProvider の renderHook(SIDEBAR_NAV_START) で差し込む
--}}
<div class="app-sidebar-menu-heading" x-data="{}">
    {{-- 開いているとき：MENU ＜ --}}
    <div x-show="$store.sidebar.isOpen" class="app-sidebar-menu-heading-open">
        <span class="app-sidebar-menu-heading-label">MENU</span>

        <x-filament::icon-button
            color="gray"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronLeft"
            label="メニューを閉じる"
            aria-controls="fi-main-sidebar"
            x-bind:aria-expanded="$store.sidebar.isOpen"
            x-on:click="$store.sidebar.close()"
        />
    </div>

    {{-- 閉じているとき：＞（マウスを乗せると「メニューを開く」） --}}
    <div x-show="! $store.sidebar.isOpen" x-cloak class="app-sidebar-menu-heading-closed">
        <div
            x-data="filamentSidebarTooltip"
            x-tooltip="getTooltip({ content: 'メニューを開く', allowHTML: false })"
        >
            <x-filament::icon-button
                color="gray"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronRight"
                label="メニューを開く"
                aria-controls="fi-main-sidebar"
                x-bind:aria-expanded="$store.sidebar.isOpen"
                x-on:click="$store.sidebar.open()"
            />
        </div>
    </div>
</div>

<style>
    /* 見出しはPC幅（1024px以上）のみ表示。スマホはこれまでどおりハンバーガーメニュー */
    .app-sidebar-menu-heading {
        display: none;
    }

    @media (min-width: 1024px) {
        .app-sidebar-menu-heading {
            display: block;
            margin-bottom: 0.5rem;
        }

        .app-sidebar-menu-heading-open {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 0.25rem 0 0.5rem;
        }

        .app-sidebar-menu-heading-label {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            color: var(--gray-500);
        }

        .app-sidebar-menu-heading-closed {
            display: flex;
            justify-content: center;
        }

        /* 元の開閉ボタン（アプリ名の横）は非表示（ボタンが2つにならないように） */
        .fi-topbar-collapse-sidebar-btn-ctn,
        .fi-topbar-open-collapse-sidebar-btn,
        .fi-topbar-close-collapse-sidebar-btn,
        .fi-sidebar-open-collapse-sidebar-btn,
        .fi-sidebar-close-collapse-sidebar-btn {
            display: none !important;
        }
    }
</style>
