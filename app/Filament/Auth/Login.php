<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;

/**
 * ログイン画面
 * Filament標準を元に、認証コード入力画面へ「ログイン画面に戻る」を追加
 * （メールを受信できない場合などに、やり直せるようにするため）
 * ※ app/Filament/Pages に置くと管理画面のページとして自動登録されるため、ここに置く
 */
class Login extends BaseLogin
{
    protected function getMultiFactorChallengeFormActions(): array
    {
        return [
            ...parent::getMultiFactorChallengeFormActions(),
            Action::make('backToLogin')
                ->label('ログイン画面に戻る')
                ->color('gray')
                ->link()
                ->action(function () {
                    // 認証コード待ちの状態を破棄して、最初のログイン画面へ
                    $this->userUndertakingMultiFactorAuthentication = null;

                    return redirect(Filament::getLoginUrl());
                }),
        ];
    }
}
