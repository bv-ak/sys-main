<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * 2段階認証コードのメール通知
 * Filament標準（VerifyEmailAuthentication）はキュー送信のため、
 * キューワーカー無しでも届くよう即時送信版を用意（文面は独自（日本語）：resources/views/mail/verify-email-authentication-code.blade.php）
 */
class VerifyEmailAuthenticationCode extends Notification
{
    public function __construct(
        #[SensitiveParameter]
        public string $code,
        public int $codeExpiryMinutes,
    ) {}

    /**
     * @return array<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('認証コードのお知らせ')
            ->markdown('mail.verify-email-authentication-code', [
                'code' => $this->code,
                'minutes' => $this->codeExpiryMinutes,
            ]);
    }
}
