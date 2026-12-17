<?php
namespace App\Model;

use Flight;
use flight\database\SimplePdo;
use PDO;
use RuntimeException;

class CommandeModel
{
    /** @return SimplePdo */
    private static function db(): SimplePdo
    {
        $db = Flight::app()->__call('db', []);

        if (!$db instanceof SimplePdo) {
            throw new RuntimeException('Database connection not available.');
        }

        return $db;
    }

    /** @return list<array<string, mixed>> */
    public static function lister(): array
    {
        $stmt = self::db()->query('SELECT * FROM commandes ORDER BY id');
        if ($stmt === false) {
            return [];
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($rows) ? array_values($rows) : [];
    }

    /** @return array<string, mixed>|null */
    public static function trouver(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM commandes WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /** @param array<string, mixed> $data */
    public static function creer(array $data): int
    {
        $pdo = self::db();

        $stmt = $pdo->prepare(
            'INSERT INTO commandes (client, montant, statut, date_cmd)
            VALUES (:client, :montant, :statut, :date_cmd)'
        );

        $stmt->execute([
            ':client'   => $data['client'] ?? '',
            ':montant'  => $data['montant'] ?? 0,
            ':statut'   => $data['statut'] ?? 'en_attente',
            ':date_cmd' => $data['date_cmd'] ?? date('Y-m-d'),
        ]);

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function modifier(int $id, array $data): bool
    {
        $pdo = self::db();

        $stmt = $pdo->prepare(
            'UPDATE commandes
            SET client = :client, montant = :montant, statut = :statut, date_cmd = :date_cmd
            WHERE id = :id'
        );

        $stmt->execute([
            ':id'       => $id,
            ':client'   => $data['client'] ?? '',
            ':montant'  => $data['montant'] ?? 0,
            ':statut'   => $data['statut'] ?? 'en_attente',
            ':date_cmd' => $data['date_cmd'] ?? date('Y-m-d'),
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        $pdo = self::db();

        $stmt = $pdo->prepare('DELETE FROM commandes WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function valider(array $data): array
    {
        $erreurs = [];
        if (empty($data['client'])) {
            $erreurs['client'] = 'obligatoire';
        }
        if (!isset($data['montant']) || (int) $data['montant'] < 0) {
            $erreurs['montant'] = 'entier positif attendu';
        }
        // TODO : statut parmi une liste autorisée, date au format AAAA-MM-JJ
        return $erreurs;
    }
}
