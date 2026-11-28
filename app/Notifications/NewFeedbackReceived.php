<?php

namespace App\Notifications;

use App\Models\Feedback;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * يصل إلى بريد صاحب الموقع عند إرسال أي ملاحظة من زر «رأيك يهمنا».
 */
class NewFeedbackReceived extends Notification
{
    use Queueable;

    public function __construct(public Feedback $feedback) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ملاحظة جديدة في رُسوخ — '.$this->feedback->type_label)
            ->view('emails.new-feedback', [
                'feedback' => $this->feedback,
            ]);
    }
}
