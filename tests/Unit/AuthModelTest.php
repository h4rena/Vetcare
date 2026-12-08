<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AuthModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class AuthModelTest extends TestCase
{
    public function testFindByEmailReturnsRoleName(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec('CREATE TABLE user (id INTEGER PRIMARY KEY, role_id INTEGER, nom TEXT, email TEXT, mot_de_passe TEXT)');
        $db->exec("INSERT INTO role (id, libelle) VALUES (4, 'admin')");
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES (1, 4, 'Admin', 'admin@example.test', 'hash')");

        $user = (new AuthModel($db))->findByEmail('admin@example.test');

        self::assertNotNull($user);
        self::assertSame('admin', $user['role']);
    }
}