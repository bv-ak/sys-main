<?php

namespace App\Listeners;

use App\Services\LoginLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ログイン成功・失敗・ログアウトを LoginLogger に記録する
 * （app/Listeners は自動で読み込まれるため登録不要）
 */
class LogAuthentication
{
    public function handleLogin(Login $event): void
    {
        // 「ログイン状態を保持」のCookieによる自動ログインかどうか
        $viaRemember = Auth::guard($event->guard)->viaRemember();

        LoginLogger::log(
            $viaRemember ? 'remember_login' : 'login',
            $event->user->getAuthIdentifier(),
            $event->user->name ?? null,
            $event->user->email ?? null,
        );

        // 最終ログイン日時（ユーザーの更新日時 updated_at は変えない）
        DB::table('users')
            ->where('id', $event->user->getAuthIdentifier())
            ->update(['last_login_at' => now()]);

        // 今回のログイン時刻（ダッシュボードの「前回のログイン」で今回分を除くため）
        session()->put('login_logged_at', now()->format('Y-m-d H:i:s'));
    }

    public function handleFailed(Failed $event): void
    {
        // 存在しないメールアドレスの場合 user は null（パスワードは記録しない）
        LoginLogger::log(
            'failed',
            $event->user?->getAuthIdentifier(),
            $event->user->name ?? null,
            $event->credentials['email'] ?? null,
        );
    }

    public function handleLogout(Logout $event): void
    {
        LoginLogger::log(
            'logout',
            $event->user?->getAuthIdentifier(),
            $event->user->name ?? null,
            $event->user->email ?? null,
        );
    }
}
