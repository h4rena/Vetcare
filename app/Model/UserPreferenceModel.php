<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

final class UserPreferenceModel
{
    public const LOCALES = ['fr', 'mg'];

    public function __construct(private SimplePdo $db) {}

    /** @return array{locale: string, notifications_enabled: bool} */
    public function find(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT locale, notifications_enabled FROM user_preference WHERE user_id = :user_id'
        );
        $statement->execute([':user_id' => $userId]);
        /** @var array{locale: string, notifications_enabled: int|string}|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return ['locale' => 'fr', 'notifications_enabled' => true];
        }

        return [
            'locale' => in_array($row['locale'], self::LOCALES, true) ? $row['locale'] : 'fr',
            'notifications_enabled' => (bool) $row['notifications_enabled'],
        ];
    }

    public function save(int $userId, string $locale, bool $notificationsEnabled): bool
    {
        if ($userId < 1 || !in_array($locale, self::LOCALES, true)) {
            return false;
        }

        $statement = $this->db->prepare(
            'REPLACE INTO user_preference (user_id, locale, notifications_enabled)'
                . ' VALUES (:user_id, :locale, :enabled)'
        );
        $statement->execute([
            ':user_id' => $userId,
            ':locale' => $locale,
            ':enabled' => $notificationsEnabled ? 1 : 0,
        ]);

        return true;
    }
}
