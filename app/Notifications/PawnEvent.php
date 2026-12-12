<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class PawnEvent extends Notification
{
    public function __construct(
        public readonly string $eventKey,
        private readonly string $title,
        private readonly string $message,
        private readonly ?string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return [UniqueDatabaseChannel::class];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url];
    }
}
