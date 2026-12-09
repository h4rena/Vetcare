<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;
use RuntimeException;

class AuthModel
{
    public function __construct(private SimplePdo $db) {}

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT u.*, COALESCE(r.libelle, \'\') AS role'
            . ' FROM user u LEFT JOIN role r ON r.id = u.role_id'
            . ' WHERE u.email = :email';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $userId): ?array
    {
        $sql = 'SELECT u.*, COALESCE(r.libelle, \'\') AS role'
            . ' FROM user u LEFT JOIN role r ON r.id = u.role_id'
            . ' WHERE u.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /**
     * @return list<array{id: int, nom: string, email: string, role: string}>
     */
    public function listUsers(): array
    {
        $statement = $this->db->prepare(
            'SELECT u.id, u.nom, u.email, r.libelle AS role'
                . ' FROM user u INNER JOIN role r ON r.id = u.role_id'
                . ' ORDER BY u.nom ASC, u.id ASC'
        );
        $statement->execute();
        /** @var list<array{id: int|string, nom: string, email: string, role: string}> $users */
        $users = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $user): array {
            return [
                'id' => (int) $user['id'],
                'nom' => $user['nom'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
        }, $users);
    }

    /** @return list<string> */
    public function roles(): array
    {
        $statement = $this->db->prepare('SELECT libelle FROM role ORDER BY id ASC');
        $statement->execute();
        /** @var list<array{libelle: string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_column($rows, 'libelle');
    }

    /**
     * @return 'updated'|'not_found'|'invalid_role'|'last_admin'|'self_demotion'
     */
    public function updateRole(int $userId, string $roleName, int $actorId): string
    {
        $this->db->beginTransaction();

        try {
            $userStatement = $this->db->prepare(
                'SELECT u.id, r.libelle AS role'
                    . ' FROM user u INNER JOIN role r ON r.id = u.role_id'
                    . ' WHERE u.id = :id'
            );
            $userStatement->execute([':id' => $userId]);
            /** @var array{id: int|string, role: string}|false $user */
            $user = $userStatement->fetch(PDO::FETCH_ASSOC);

            if ($user === false) {
                $this->db->commit();
                return 'not_found';
            }

            $roleStatement = $this->db->prepare('SELECT id FROM role WHERE libelle = :role');
            $roleStatement->execute([':role' => $roleName]);
            $roleId = $roleStatement->fetchColumn();
            if ($roleId === false) {
                $this->db->commit();
                return 'invalid_role';
            }

            $currentRole = (string) $user['role'];
            if ($currentRole === 'admin' && $roleName !== 'admin') {
                if ((int) $user['id'] === $actorId) {
                    $this->db->commit();
                    return 'self_demotion';
                }

                $adminCountStatement = $this->db->prepare(
                    "SELECT COUNT(*) FROM user u INNER JOIN role r ON r.id = u.role_id WHERE r.libelle = 'admin'"
                );
                $adminCountStatement->execute();
                $adminCount = (int) $adminCountStatement->fetchColumn();
                if ($adminCount <= 1) {
                    $this->db->commit();
                    return 'last_admin';
                }
            }

            $update = $this->db->prepare('UPDATE user SET role_id = :role_id WHERE id = :id');
            $update->execute([':role_id' => (int) $roleId, ':id' => $userId]);
            $this->db->commit();

            return 'updated';
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /** @return 'updated'|'admin_exists'|'not_found'|'invalid_role' */
    public function bootstrapFirstAdmin(string $email): string
    {
        $this->db->beginTransaction();

        try {
            $adminCount = $this->db->prepare(
                "SELECT COUNT(*) FROM user u INNER JOIN role r ON r.id = u.role_id WHERE r.libelle = 'admin'"
            );
            $adminCount->execute();
            if ((int) $adminCount->fetchColumn() > 0) {
                $this->db->commit();
                return 'admin_exists';
            }

            $role = $this->db->prepare('SELECT id FROM role WHERE libelle = :role');
            $role->execute([':role' => 'admin']);
            $roleId = $role->fetchColumn();
            if ($roleId === false) {
                $this->db->commit();
                return 'invalid_role';
            }

            $user = $this->db->prepare('SELECT id FROM user WHERE email = :email');
            $user->execute([':email' => $email]);
            $userId = $user->fetchColumn();
            if ($userId === false) {
                $this->db->commit();
                return 'not_found';
            }

            $update = $this->db->prepare('UPDATE user SET role_id = :role_id WHERE id = :id');
            $update->execute([':role_id' => (int) $roleId, ':id' => (int) $userId]);
            $this->db->commit();

            return 'updated';
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Indique si l'adresse e-mail est déjà utilisée par un autre compte.
     */
    public function emailExists(string $email, ?int $exceptUserId = null): bool
    {
        if ($exceptUserId === null) {
            $sql = 'SELECT 1 FROM user WHERE email = :email LIMIT 1';
            $params = [':email' => $email];
        } else {
            $sql = 'SELECT 1 FROM user WHERE email = :email AND id <> :id LIMIT 1';
            $params = [':email' => $email, ':id' => $exceptUserId];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    /**
     * Met à jour uniquement le nom et l'e-mail.
     *
     * Le rôle n'est volontairement pas modifiable depuis le profil.
     */
    public function updateProfile(int $userId, string $nom, string $email): bool
    {
        $sql = 'UPDATE user SET nom = :nom, email = :email WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':nom' => $nom,
            ':email' => $email,
            ':id' => $userId,
        ]);
    }

    public function createUser(string $nom, string $email, string $motDePasse): bool
    {
        $sqlRole = "SELECT id FROM role WHERE libelle = :libelle";
        $stmtRole = $this->db->prepare($sqlRole);
        $stmtRole->execute([':libelle' => 'utilisateur']);

        $role = $stmtRole->fetch(PDO::FETCH_ASSOC);

        if ($role === false) {
            throw new RuntimeException("Le rôle utilisateur n'existe pas.");
        }

        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $sql = "INSERT INTO user(role_id, nom, email, mot_de_passe) VALUES (:role_id, :nom, :email, :mot_de_passe)";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':role_id' => $role['id'],
            ':nom' => $nom,
            ':email' => $email,
            ':mot_de_passe' => $hash,
        ]);
    }

    public function updatePassword(int $userId, string $motDePasse): bool
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $sql = "UPDATE user SET mot_de_passe = :mot_de_passe WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':mot_de_passe' => $hash,
            ':id' => $userId,
        ]);
    }

    /**
     * Crée un jeton de réinitialisation et renvoie sa valeur en clair.
     * Seul le hash du jeton est stocké en base.
     */
    public function createPasswordReset(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 3600);

        // Un seul jeton actif à la fois par utilisateur.
        $stmt = $this->db->prepare(
            "UPDATE password_reset SET used_at = :now WHERE user_id = :user_id AND used_at IS NULL"
        );
        $stmt->execute([
            ':now' => $now,
            ':user_id' => $userId,
        ]);

        $stmt = $this->db->prepare(
            "INSERT INTO password_reset (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)"
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
        ]);

        return $token;
    }

    /**
     * Renvoie le jeton valide (non utilisé et non expiré), ou null.
     *
     * @return array<string, mixed>|null
     */
    public function findPasswordReset(string $token): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM password_reset
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > :now"
        );
        $stmt->execute([
            ':token_hash' => hash('sha256', $token),
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);

        $reset = $stmt->fetch(PDO::FETCH_ASSOC);

        return $reset === false ? null : $reset;
    }

    public function consumePasswordReset(int $resetId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE password_reset SET used_at = :now WHERE id = :id"
        );

        return $stmt->execute([
            ':now' => gmdate('Y-m-d H:i:s'),
            ':id' => $resetId,
        ]);
    }
}
