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

    public function createUser(string $nom, string $email, string $motDePasse): int
    {
        $sqlRole = "SELECT id FROM role WHERE libelle = :libelle";
        $stmtRole = $this->db->prepare($sqlRole);
        $stmtRole->execute([':libelle' => 'utilisateur']);

        $role = $stmtRole->fetch(PDO::FETCH_ASSOC);

        if ($role === false) {
            throw new RuntimeException("Le rôle utilisateur n'existe pas.");
        }

        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $sql = "INSERT INTO user(role_id, nom, email, mot_de_passe, email_verified_at) VALUES (:role_id, :nom, :email, :mot_de_passe, :email_verified_at)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':role_id' => $role['id'],
            ':nom' => $nom,
            ':email' => $email,
            ':mot_de_passe' => $hash,
            ':email_verified_at' => null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function markEmailVerified(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE user SET email_verified_at = :verified_at WHERE id = :id AND email_verified_at IS NULL"
        );

        return $stmt->execute([
            ':verified_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $userId,
        ]);
    }

    /** @param array<string, mixed> $user */
    public function isEmailVerified(array $user): bool
    {
        $value = $user['email_verified_at'] ?? null;
        return is_string($value) && trim($value) !== '';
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

    public function createEmailVerification(int $userId, ?string $newEmail = null): string
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 86400);

        $invalidate = $this->db->prepare(
            "UPDATE email_verification SET used_at = :now
             WHERE user_id = :user_id AND used_at IS NULL AND ((new_email IS NULL AND :new_email IS NULL) OR new_email = :new_email2)"
        );
        $invalidate->execute([
            ':now' => $now,
            ':user_id' => $userId,
            ':new_email' => $newEmail,
            ':new_email2' => $newEmail,
        ]);

        $stmt = $this->db->prepare(
            "INSERT INTO email_verification (user_id, new_email, token_hash, expires_at)
             VALUES (:user_id, :new_email, :token_hash, :expires_at)"
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':new_email' => $newEmail,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
        ]);

        return $token;
    }

    /** @return array<string, mixed>|null */
    public function findEmailVerification(string $token): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM email_verification
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > :now"
        );
        $stmt->execute([
            ':token_hash' => hash('sha256', $token),
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /**
     * @return 'verified'|'email_changed'|'not_found'|'email_taken'|'invalid'
     */
    public function consumeEmailVerification(string $token): string
    {
        $this->db->beginTransaction();
        try {
            $verification = $this->findEmailVerification($token);
            if ($verification === null) {
                $this->db->commit();
                return 'not_found';
            }

            $userId = (int) $verification['user_id'];
            $newEmail = $verification['new_email'] ?? null;
            $now = gmdate('Y-m-d H:i:s');

            if (is_string($newEmail) && $newEmail !== '') {
                if ($this->emailExists($newEmail, $userId)) {
                    $this->db->commit();
                    return 'email_taken';
                }
                $update = $this->db->prepare(
                    "UPDATE user SET email = :email, email_verified_at = :verified_at WHERE id = :id"
                );
                $update->execute([':email' => $newEmail, ':verified_at' => $now, ':id' => $userId]);
            } else {
                $update = $this->db->prepare(
                    "UPDATE user SET email_verified_at = :verified_at WHERE id = :id"
                );
                $update->execute([':verified_at' => $now, ':id' => $userId]);
            }

            $consume = $this->db->prepare("UPDATE email_verification SET used_at = :now WHERE id = :id");
            $consume->execute([':now' => $now, ':id' => (int) $verification['id']]);

            // Invalidate other pending tokens for the same user.
            $invalidate = $this->db->prepare(
                "UPDATE email_verification SET used_at = :now WHERE user_id = :user_id AND used_at IS NULL"
            );
            $invalidate->execute([':now' => $now, ':user_id' => $userId]);

            $this->db->commit();
            return is_string($newEmail) && $newEmail !== '' ? 'email_changed' : 'verified';
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<string, mixed>|null */
    public function findPendingEmailChange(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM email_verification
             WHERE user_id = :user_id AND new_email IS NOT NULL AND used_at IS NULL AND expires_at > :now
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([':user_id' => $userId, ':now' => gmdate('Y-m-d H:i:s')]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }
}
