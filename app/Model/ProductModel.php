<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class ProductModel
{
    /** @var array<string, string> */
    private const SORT_COLUMNS = [
        'id' => 'p.id',
        'libelle' => 'p.libelle',
        'categorie' => 'c.libelle',
        'prix_unitaire' => 'p.prix_unitaire',
    ];

    public function __construct(private SimplePdo $db) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(): array
    {
        $stmt = $this->db->prepare('SELECT id, libelle FROM category ORDER BY libelle ASC');
        $stmt->execute();
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, category: int}
     */
    public function paginate(string $q, string $sort, string $dir, int $page, int $perPage, int $category): array
    {
        $sort = array_key_exists($sort, self::SORT_COLUMNS) ? $sort : 'id';
        $dir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $q = trim($q);
        $category = max(0, $category);

        $conditions = [];
        $params = [];
        if ($q !== '') {
            $conditions[] = '(p.libelle LIKE :q1 OR p.description LIKE :q2)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        if ($category > 0) {
            $conditions[] = 'p.id_category = :category';
            $params[':category'] = $category;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $countSql = 'SELECT COUNT(*) FROM product p LEFT JOIN category c ON c.id = p.id_category' . $where;
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;

        $orderBy = self::SORT_COLUMNS[$sort];
        $sql = 'SELECT p.id, p.libelle, p.description, p.prix_unitaire, p.id_category, c.libelle AS categorie'
            . ' FROM product p LEFT JOIN category c ON c.id = p.id_category'
            . $where
            . ' ORDER BY ' . $orderBy . ' ' . $dir . ', p.id DESC'
            . ' LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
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
            'q' => $q,
            'sort' => $sort,
            'dir' => strtolower($dir),
            'category' => $category,
        ];
    }
}
