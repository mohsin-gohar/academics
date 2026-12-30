<?php

namespace App\Services;

use App\Models\Notification;

final class InAppNotifier
{
    public static function send(
        int $schoolId,
        int|array $userIds,
        string $title,
        string $message,
        ?string $link = null,
        string $icon = 'fa-bell',
        string $color = 'primary'
    ): int {
        $ids = array_values(array_unique(array_filter(array_map('intval', is_array($userIds) ? $userIds : [$userIds]))));
        if ($schoolId <= 0 || empty($ids)) {
            return 0;
        }

        $now = now();
        $rows = array_map(fn (int $uid) => [
            'school_id' => $schoolId,
            'user_id' => $uid,
            'title' => mb_substr($title, 0, 200),
            'message' => mb_substr($message, 0, 1000),
            'icon' => mb_substr($icon, 0, 50),
            'color' => mb_substr($color, 0, 30),
            'link' => $link ? mb_substr($link, 0, 255) : null,
            'is_read' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ], $ids);

        Notification::insert($rows);

        return count($rows);
    }
}
