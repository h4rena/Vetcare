<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;
use RuntimeException;

final class TrashModel
{
    public function __construct(private SimplePdo $db) {}

    /**
     * @return list<array{type: string, id: int, label: string, deleted_at: string}>
     */
    public function items(string $type): array
    {
        $queries = [
            'clients' => "SELECT 'client' AS type, id, nom AS label, deleted_at"
                . ' FROM customer WHERE deleted_at IS NOT NULL',
            'animaux' => "SELECT 'animal' AS type, id, nom AS label, deleted_at"
                . ' FROM animal WHERE deleted_at IS NOT NULL',
            'commandes' => "SELECT 'commande' AS type, o.id, CAST(o.id AS CHAR) AS label, o.deleted_at"
                . ' FROM orders o WHERE o.deleted_at IS NOT NULL',
        ];
        if ($type !== '' && !isset($queries[$type])) {
            return [];
        }

        $selected = $type === '' ? array_values($queries) : [$queries[$type]];
        $statement = $this->db->query(
            'SELECT type, id, label, deleted_at FROM (' . implode(' UNION ALL ', $selected)
                . ') AS trashed ORDER BY deleted_at DESC, id DESC'
        );
        if ($statement === false) {
            throw new RuntimeException('Unable to query deleted items.');
        }
        /** @var list<array{type: string, id: int|string, label: string, deleted_at: string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'type' => $row['type'],
                'id' => (int) $row['id'],
                'label' => $row['type'] === 'commande' ? 'Commande #' . (int) $row['id'] : $row['label'],
                'deleted_at' => $row['deleted_at'],
            ];
        }, $rows);
    }

    public function restore(string $type, int $id): bool
    {
        $tables = [
            'clients' => 'customer',
            'animaux' => 'animal',
            'commandes' => 'orders',
        ];
        if (!isset($tables[$type]) || $id < 1) {
            return false;
        }

        $statement = $this->db->prepare(
            'UPDATE ' . $tables[$type] . ' SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0;
    }

    /** @return 'deleted'|'not_found'|'has_relations' */
    public function hardDelete(string $type, int $id): string
    {
        $entities = [
            'clients' => [
                'table' => 'customer',
                'relations' => [['animal_customer', 'id_customer'], ['orders', 'id_customer'], ['consultation', 'id_customer']],
            ],
            'animaux' => [
                'table' => 'animal',
                'relations' => [['animal_customer', 'id_animal'], ['consultation', 'id_animal']],
            ],
            'commandes' => [
                'table' => 'orders',
                'relations' => [['order_line', 'id_order']],
            ],
        ];
        if (!isset($entities[$type]) || $id < 1) {
            return 'not_found';
        }

        $entity = $entities[$type];
        $exists = $this->db->prepare(
            'SELECT 1 FROM ' . $entity['table'] . ' WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $exists->execute([':id' => $id]);
        if ($exists->fetchColumn() === false) {
            return 'not_found';
        }

        foreach ($entity['relations'] as [$table, $column]) {
            $relation = $this->db->prepare(
                'SELECT 1 FROM ' . $table . ' WHERE ' . $column . ' = :id LIMIT 1'
            );
            $relation->execute([':id' => $id]);
            if ($relation->fetchColumn() !== false) {
                return 'has_relations';
            }
        }

        $statement = $this->db->prepare(
            'DELETE FROM ' . $entity['table'] . ' WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0 ? 'deleted' : 'not_found';
    }
}
