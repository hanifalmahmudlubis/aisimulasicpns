<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Pemberitahuan dalam aplikasi. */
class Notice extends Notification
{
    public function __construct(private string $title, private string $body, private ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
