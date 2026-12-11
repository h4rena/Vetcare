<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UserPreferenceModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class UserPreferenceModelTest extends TestCase
{
    public function testPreferencesArePersistedForTheUser(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE user (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE user_preference (user_id INTEGER PRIMARY KEY, locale TEXT NOT NULL DEFAULT "fr",'
            . ' notifications_enabled INTEGER NOT NULL DEFAULT 1, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)');
        $db->exec('INSERT INTO user (id) VALUES (9)');
        $model = new UserPreferenceModel($db);

        self::assertSame(['locale' => 'fr', 'notifications_enabled' => true], $model->find(9));
        self::assertTrue($model->save(9, 'mg', false));
        self::assertSame(['locale' => 'mg', 'notifications_enabled' => false], $model->find(9));
        self::assertFalse($model->save(9, 'en', true));
    }
}
