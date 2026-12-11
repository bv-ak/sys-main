<?php

namespace App\Providers\Filament;

use App\Filament\Auth\EmailAuthentication; // 再送時に入力欄を空にする版
use App\Filament\Auth\Login;
use App\Notifications\VerifyEmailAuthenticationCode;
use App\Services\SettingService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class) // 認証コード画面に「ログイン画面に戻る」を追加したログイン画面
            ->passwordReset() // ログイン画面に「パスワードをお忘れですか？」（メールで再設定リンクを送信）
            ->profile(isSimple: false) // プロフィール画面（2段階認証の設定・パスワード変更）。管理画面内に表示し、左メニューから戻れるようにする
            ->multiFactorAuthentication(
                [
                    EmailAuthentication::make()
                        ->codeExpiryMinutes(10) // コードの有効期限（標準は4分）
                        ->codeNotification(VerifyEmailAuthenticationCode::class), // キューを使わず即時送信
                ],
                // 全員必須にするか（システム設定「セキュリティ」で切替、初期値OFF）
                isRequired: fn (): bool => (bool) SettingService::get('security.mfa_required', false),
            )
            ->sidebarCollapsibleOnDesktop() // 左メニューを開閉（閉じるとアイコンのみ・マウスでメニュー名表示）
            ->renderHook( // 左メニュー最上部に「MENU ＜」の見出しと開閉ボタン
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): string => view('filament.sidebar-menu-heading')->render(),
            )
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
