<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorCodeEmail extends Notification
{
    use Queueable;

    public function __construct(private string $code, private int $minutes) {}

    /**
     * الرمز المُرسل (يُستخدم في الاختبارات للتحقق من المسار الكامل).
     */
    public function code(): string
    {
        return $this->code;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('رمز الدخول إلى لوحة رُسوخ')
            ->view('emails.two-factor-code', [
                'name' => $notifiable->name,
                'code' => $this->code,
                'minutes' => $this->minutes,
            ]);
    }
}
