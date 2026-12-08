<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use PDO;

/**
 * Reusable pagination helper for SQL lists.
 * Caller is responsible for safe SQL (whitelisted identifiers, bound values).
 */
final class Paginator
{
    /**
     * @param array<string, mixed> $params Bound params for WHERE clause (no limit/offset).
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int}
     */
    public static function paginate(
        SimplePdo $db,
        string $countSql,
        string $selectSql,
        array $params,
        ListQuery $query
    ): array {
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $query->perPage));
        $page = min($query->page, $pages);
        $offset = ($page - 1) * $query->perPage;

        $stmt = $db->prepare($selectSql . ' LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $query->perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        /** @var array<int, array<string, mixed>> $items */
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $query->perPage,
            'pages' => $pages,
        ];
    }
}
