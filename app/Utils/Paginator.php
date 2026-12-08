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
     * @param string[] $searchColumns SQL expressions searched with LIKE.
     * @param array<string, string> $sortColumns Whitelisted sortable SQL expressions.
     * @param array<string, array{condition: string, value: mixed}> $filters Optional bound conditions.
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int}
     */
    public static function paginateList(
        SimplePdo $db,
        ListQuery $query,
        string $countSql,
        string $selectSql,
        array $searchColumns,
        array $sortColumns,
        string $defaultSort,
        string $tieBreakerSql,
        array $filters = []
    ): array {
        $conditions = [];
        $params = [];

        if ($query->q !== '' && $searchColumns !== []) {
            $searchConditions = [];
            $like = '%' . $query->q . '%';
            foreach ($searchColumns as $index => $column) {
                $placeholder = ':q' . $index;
                $searchConditions[] = $column . ' LIKE ' . $placeholder;
                $params[$placeholder] = $like;
            }
            $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
        }

        foreach ($filters as $placeholder => $filter) {
            $conditions[] = $filter['condition'];
            $params[$placeholder] = $filter['value'];
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $orderBy = $sortColumns[$query->sort] ?? $sortColumns[$defaultSort];

        return self::paginate(
            $db,
            $countSql . $where,
            $selectSql . $where . ' ORDER BY ' . $orderBy . ' ' . $query->sqlDir() . ', ' . $tieBreakerSql,
            $params,
            $query
        );
    }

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
