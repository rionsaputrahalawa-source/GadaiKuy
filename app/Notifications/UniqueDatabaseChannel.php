<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class UniqueDatabaseChannel
{
    public function send(User $notifiable, PawnEvent $notification): DatabaseNotification
    {
        // The unique index also handles two scheduler processes racing to deliver the same event.
        return $notifiable->notifications()->firstOrCreate(
            ['event_key' => hash('sha256', $notifiable->getKey().'|'.$notification->eventKey)],
            [
                'id' => $notification->id,
                'type' => PawnEvent::class,
                'data' => $notification->toDatabase($notifiable),
                'read_at' => null,
            ],
        );
    }
}
