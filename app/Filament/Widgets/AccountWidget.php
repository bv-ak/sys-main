<?php

namespace App\Filament\Widgets;

use App\Services\LoginLogger;
use Filament\Widgets\AccountWidget as BaseAccountWidget;

/**
 * ダッシュボードのユーザーカード（Filament標準を横幅いっぱいにし、前回のログインを表示）
 */
class AccountWidget extends BaseAccountWidget
{
    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.account-widget';

    /**
     * 前回のログイン（パスワード入力によるもの・自動ログインは除く）
     * 今回のログイン時刻（セッションに保存）より前の、最新のパスワードログイン
     *
     * @return array<string, string>|null
     */
    public function getPreviousLogin(): ?array
    {
        $userId = auth()->id();

        if ($userId === null) {
            return null;
        }

        $before = session('login_logged_at') ?? now()->format('Y-m-d H:i:s');

        return LoginLogger::recentLogins((int) $userId, 1, types: ['login'], before: $before)[0] ?? null;
    }

    /**
     * ユーザーエージェントを短く表示（例：Chrome / Windows）
     */
    public static function describeUserAgent(?string $ua): string
    {
        if (blank($ua)) {
            return '不明';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'その他のブラウザ',
        };

        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'その他のOS',
        };

        return "{$browser} / {$os}";
    }
}
