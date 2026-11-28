<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeEmail extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('أهلاً بك في رُسوخ 🌱 رحلتك تبدأ الآن')
            ->view('emails.welcome', [
                'name' => $notifiable->name,
                'dashboardUrl' => $notifiable->getDashboardRoute(),
                'planUrl' => $notifiable->isChild()
                    ? route('child.tree.index')
                    : route('adult.plan.index'),
                'isChild' => $notifiable->isChild(),
            ]);
    }
}
