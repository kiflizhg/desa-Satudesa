<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class StatusUpdated extends Notification
{
    public function __construct(public string $message, public string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{message: string, url: string} */
    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
