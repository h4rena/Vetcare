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

    public function testUserListDoesNotExposePasswordHashes(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (4, 'admin')");
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES (1, 4, 'Admin', 'admin@example.test', 'secret-hash')");

        $users = (new AuthModel($db))->listUsers();

        self::assertSame([['id' => 1, 'nom' => 'Admin', 'email' => 'admin@example.test', 'role' => 'admin']], $users);
        self::assertArrayNotHasKey('mot_de_passe', $users[0]);
    }

    public function testRoleUpdatePreventsSelfDemotionAndRemovalOfLastAdmin(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur'), (4, 'admin')");
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES (1, 4, 'Admin', 'admin@example.test', 'hash')");
        $model = new AuthModel($db);

        self::assertSame('self_demotion', $model->updateRole(1, 'utilisateur', 1));
        self::assertSame('last_admin', $model->updateRole(1, 'utilisateur', 2));
        self::assertSame(4, (int) $this->fetchUser($db)['role_id']);
    }

    public function testRoleUpdateCanChangeAnotherUserAndCanDemoteOneOfMultipleAdmins(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur'), (3, 'gestionnaire'), (4, 'admin')");
        $db->exec(
            "INSERT INTO user (id, role_id, nom, email, mot_de_passe) VALUES"
                . " (1, 4, 'Admin', 'admin@example.test', 'hash'),"
                . " (2, 2, 'User', 'user@example.test', 'hash'),"
                . " (3, 4, 'Second admin', 'second@example.test', 'hash')"
        );
        $model = new AuthModel($db);

        self::assertSame('updated', $model->updateRole(2, 'gestionnaire', 1));
        self::assertSame('updated', $model->updateRole(3, 'utilisateur', 1));

        $statement = $db->prepare('SELECT role_id FROM user WHERE id = 2');
        $statement->execute();
        self::assertSame(3, (int) $statement->fetchColumn());
        $statement = $db->prepare('SELECT role_id FROM user WHERE id = 3');
        $statement->execute();
        self::assertSame(2, (int) $statement->fetchColumn());
    }

    public function testFirstAdminBootstrapPromotesAnExistingAccountOnce(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur'), (4, 'admin')");
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe, email_verified_at) VALUES (1, 2, 'Lea', 'lea@example.test', 'hash', NULL)");
        $model = new AuthModel($db);

        self::assertSame('updated', $model->bootstrapFirstAdmin('lea@example.test'));
        self::assertSame('admin_exists', $model->bootstrapFirstAdmin('lea@example.test'));
        $user = $model->findById(1);
        self::assertNotNull($user);
        self::assertSame('admin', $user['role']);
    }

    public function testEmailVerificationTokenCanBeConsumedOnce(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur')");
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe, email_verified_at) VALUES (1, 2, 'Lea', 'lea@example.test', 'hash', NULL)");
        $model = new AuthModel($db);

        $token = $model->createEmailVerification(1);
        self::assertSame('verified', $model->consumeEmailVerification($token));
        self::assertSame('not_found', $model->consumeEmailVerification($token));

        $user = $model->findById(1);
        self::assertNotNull($user);
        self::assertNotEmpty($user['email_verified_at']);
    }

    public function testPendingEmailChangeKeepsOldEmailUntilConfirmed(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur')");
        $db->exec("INSERT INTO user (id, role_id, nom, email, mot_de_passe, email_verified_at) VALUES (1, 2, 'Lea', 'old@example.test', 'hash', '2026-12-11 00:00:00')");
        $model = new AuthModel($db);

        $token = $model->createEmailVerification(1, 'new@example.test');
        $before = $model->findById(1);
        self::assertNotNull($before);
        self::assertSame('old@example.test', $before['email']);

        self::assertSame('email_changed', $model->consumeEmailVerification($token));
        $after = $model->findById(1);
        self::assertNotNull($after);
        self::assertSame('new@example.test', $after['email']);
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
                mot_de_passe TEXT,
                email_verified_at TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE email_verification (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                new_email TEXT,
                token_hash TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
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
