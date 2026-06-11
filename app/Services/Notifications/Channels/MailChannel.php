<?php

namespace App\Services\Notifications\Channels;

use App\Models\User;
use App\Mail\GenericNotificationMail;
use App\Services\ContactSettingService;
use Illuminate\Support\Facades\Mail;

class MailChannel implements NotificationChannelInterface
{
    public function send(User $user, string $contenu, array $options = []): void
    {
        if (!$user->email) return;

        $mail = new GenericNotificationMail(
            $contenu,
            $options['sujet'] ?? 'Notification Patrimoine'
        );

        Mail::to($user->email)->send($mail);
    }
}
