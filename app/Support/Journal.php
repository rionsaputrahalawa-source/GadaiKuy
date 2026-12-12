<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Notifications\PawnEvent;

final class Journal
{
    public static function notice(int $userId, string $eventKey, string $title, string $message, ?string $url = null): void
    {
        User::findOrFail($userId)->notify(new PawnEvent($eventKey, $title, $message, $url));
    }

    public static function audit(?int $userId, string $action, string $entity, ?int $id, array $details = []): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entity,
            'entity_id' => $id,
            'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
