<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;
use RuntimeException;

final class StockModel
{
    public function __construct(private SimplePdo $db) {}

    /**
     * @return list<array{id: int, libelle: string, stock_quantity: int, low_stock_threshold: int}>
     */
    public function products(bool $lowOnly): array
    {
        $where = $lowOnly ? ' WHERE stock_quantity < low_stock_threshold' : '';
        $statement = $this->db->query(
            'SELECT id, libelle, stock_quantity, low_stock_threshold FROM product'
                . $where . ' ORDER BY libelle ASC, id ASC'
        );
        if ($statement === false) {
            throw new RuntimeException('Unable to query product stock.');
        }
        /** @var list<array{id: int|string, libelle: string, stock_quantity: int|string, low_stock_threshold: int|string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'libelle' => $row['libelle'],
                'stock_quantity' => (int) $row['stock_quantity'],
                'low_stock_threshold' => (int) $row['low_stock_threshold'],
            ];
        }, $rows);
    }

    public function update(int $productId, int $quantity, int $threshold): bool
    {
        if ($productId < 1 || $quantity < 0 || $quantity > 1000000 || $threshold < 0 || $threshold > 1000000) {
            return false;
        }

        $statement = $this->db->prepare(
            'UPDATE product SET stock_quantity = :quantity, low_stock_threshold = :threshold WHERE id = :id'
        );
        $statement->execute([
            ':id' => $productId,
            ':quantity' => $quantity,
            ':threshold' => $threshold,
        ]);

        if ($statement->rowCount() > 0) {
            return true;
        }

        $exists = $this->db->prepare('SELECT 1 FROM product WHERE id = :id');
        $exists->execute([':id' => $productId]);

        return $exists->fetchColumn() !== false;
    }
}
