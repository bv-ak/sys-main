<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Email\EmailAuthentication as BaseEmailAuthentication;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * メールコードによる2段階認証
 * Filament標準を元に、「コードを再送」したときに入力欄を空にする
 * （6桁入力で自動送信されるため、前のコードが残っていると1文字打ち替えるたびに
 * 　誤ったコードで認証が走り、試行回数の上限に達してしまうため）
 */
class EmailAuthentication extends BaseEmailAuthentication
{
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        $components = parent::getChallengeFormComponents($user);

        // 1つ目がコード入力欄（標準の「再送」を、入力欄を空にする版に差し替え）
        $components[0]->belowContent(
            Action::make('resend')
                ->label(__('filament-panels::auth/multi-factor/email/provider.login_form.code.actions.resend.label'))
                ->link()
                ->action(function (Set $set) use ($user): void {
                    if (! $this->sendCode($user)) {
                        Notification::make()
                            ->title(__('filament-panels::auth/multi-factor/email/provider.login_form.code.actions.resend.notifications.throttled.title'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $set('code', null); // 前のコードを消す

                    Notification::make()
                        ->title(__('filament-panels::auth/multi-factor/email/provider.login_form.code.actions.resend.notifications.resent.title'))
                        ->success()
                        ->send();
                }),
        );

        return $components;
    }
}
