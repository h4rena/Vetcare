<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use PDO;

/**
 * Pagination SQL simple et explicite.
 *
 * Règle unique :
 *   page 1 → OFFSET 0   → lignes 1 à 20
 *   page 2 → OFFSET 20  → lignes 21 à 40
 *   page 3 → OFFSET 40  → lignes 41 à 60
 *
 * Le code SQL (COUNT + SELECT + WHERE + ORDER BY) est construit par le modèle.
 * Ici on ne fait que calculer la page et appliquer LIMIT/OFFSET.
 */
final class Paginator
{
    /**
     * @param array<string, mixed> $params Paramètres liés du WHERE (sans limit/offset).
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int}
     */
    public static function paginate(
        SimplePdo $db,
        string $countSql,
        string $selectSql,
        array $params,
        int $page,
        int $perPage
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));

        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        // page 1 → 0, page 2 → 20, page 3 → 40, etc.
        $offset = ($page - 1) * $perPage;

        $stmt = $db->prepare($selectSql . ' LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        /** @var array<int, array<string, mixed>> $items */
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'pages' => $pages,
        ];
    }
}
