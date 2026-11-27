<?php

declare(strict_types=1);

namespace App\Support;

use PDO;

final class Notifications
{
    public static function create(
        PDO $db,
        int $userId,
        string $title,
        string $message
    ): void {
        $statement = $db->prepare(
            'INSERT INTO notifications (user_id, title, message)
             VALUES (:user_id, :title, :message)'
        );
        $statement->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
        ]);
    }
}
