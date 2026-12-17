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
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $sql = 'SELECT * FROM commandes';
        if ($statut !== null) {
            $sql .= ' WHERE statut = :statut';
        }
        $sql .= ' ORDER BY id';

        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $stmt = self::db()->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('Unable to prepare commande list query.');
        }

        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        }
        $stmt->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    public static function compter(?string $statut = null): int
    {
        $sql = 'SELECT COUNT(*) FROM commandes';
        if ($statut !== null) {
            $sql .= ' WHERE statut = :statut';
        }

        $stmt = self::db()->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('Unable to prepare commande count query.');
        }

        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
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
     * Valide les données d'une commande.
     *
     * Règle centralisée : utilisée par l'API (POST/PUT) et par le formulaire web.
     *
     * @param array<string, mixed> $data
     * @return array<string, string> clé = champ, valeur = message d'erreur
     */
    public static function valider(array $data): array
    {
        $erreurs = [];

        // Client : obligatoire (on refuse aussi une chaîne vide ou uniquement des espaces)
        $client = trim((string) ($data['client'] ?? ''));
        if ($client === '') {
            $erreurs['client'] = 'obligatoire';
        }

        // Montant : entier positif attendu (0 accepté, négatif/refusé/texte refusé)
        $montant = $data['montant'] ?? null;
        if (
            $montant === null
            || $montant === ''
            || filter_var($montant, FILTER_VALIDATE_INT) === false
            || (int) $montant < 0
        ) {
            $erreurs['montant'] = 'entier positif attendu';
        }

        // Statut : doit appartenir à la liste autorisée
        $statutsAutorises = ['en_attente', 'payee', 'annulee'];
        $statut = (string) ($data['statut'] ?? '');
        if (!in_array($statut, $statutsAutorises, true)) {
            $erreurs['statut'] = 'statut non autorisé';
        }

        // Date : format AAAA-MM-JJ et date calendaire réelle
        $dateCmd = (string) ($data['date_cmd'] ?? '');
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $dateCmd);
        $erreursDate = \DateTimeImmutable::getLastErrors();
        $dateValide = $date !== false
            && $date->format('Y-m-d') === $dateCmd
            && ($erreursDate === false || ($erreursDate['warning_count'] === 0 && $erreursDate['error_count'] === 0));
        if (!$dateValide) {
            $erreurs['date_cmd'] = 'format AAAA-MM-JJ attendu';
        }

        return $erreurs;
    }
}
