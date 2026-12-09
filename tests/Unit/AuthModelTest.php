<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AuthModel;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AuthModelTest extends TestCase
{
    public function testFindByEmailReturnsRoleName(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (4, 'admin')");
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES (1, 4, 'Admin', 'admin@example.test', 'hash')");

        $user = (new AuthModel($db))->findByEmail('admin@example.test');

        self::assertNotNull($user);
        self::assertSame('admin', $user['role']);
    }

    public function testFindByIdReturnsUser(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES (7, 2, 'Lea', 'lea@example.test', 'hash')");

        $user = (new AuthModel($db))->findById(7);

        self::assertNotNull($user);
        self::assertSame('Lea', $user['nom']);
        self::assertSame('lea@example.test', $user['email']);
    }

    public function testUpdateProfileChangesNameAndEmailButNeverRole(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES (1, 2, 'Ancien', 'ancien@example.test', 'hash')");
        $model = new AuthModel($db);

        self::assertTrue($model->updateProfile(1, 'Nouveau nom', 'nouveau@example.test'));

        $row = $this->fetchUser($db);
        self::assertSame('Nouveau nom', $row['nom']);
        self::assertSame('nouveau@example.test', $row['email']);
        // Le rôle reste inchangé : updateProfile ne l'accepte pas.
        self::assertSame(2, (int) $row['role_id']);
    }

    public function testEmailExistsCanIgnoreCurrentUser(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES (1, 2, 'Lea', 'lea@example.test', 'hash')");
        $model = new AuthModel($db);

        self::assertTrue($model->emailExists('lea@example.test'));
        self::assertFalse($model->emailExists('lea@example.test', 1));
        self::assertFalse($model->emailExists('autre@example.test', 1));
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec(
            'CREATE TABLE user (
                id INTEGER PRIMARY KEY,
                role_id INTEGER,
                nom TEXT,
                email TEXT,
                mot_de_passe TEXT
            )'
        );

        return $db;
    }

    /** @return array<string, mixed> */
    private function fetchUser(SimplePdo $db): array
    {
        $stmt = $db->query('SELECT nom, email, role_id FROM user WHERE id = 1');
        if ($stmt === false) {
            throw new RuntimeException('Requête utilisateur impossible.');
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw new RuntimeException('Utilisateur introuvable.');
        }

        return $row;
    }
}
