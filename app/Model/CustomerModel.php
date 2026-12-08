<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class CustomerModel
{
    /** @var array<string, string> */
    private const SORT_COLUMNS = [
        'id' => 'id',
        'nom' => 'nom',
        'prenom' => 'prenom',
        'num' => 'num',
        'adresse' => 'adresse',
    ];

    public function __construct(private SimplePdo $db) {}

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string}
     */
    public function paginate(string $q, string $sort, string $dir, int $page, int $perPage): array
    {
        $sort = array_key_exists($sort, self::SORT_COLUMNS) ? $sort : 'id';
        $dir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $q = trim($q);

        $where = '';
        $params = [];
        if ($q !== '') {
            $where = ' WHERE nom LIKE :q1 OR prenom LIKE :q2 OR num LIKE :q3 OR adresse LIKE :q4';
            $like = '%' . $q . '%';
            $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
        }

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM customer' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;

        $orderBy = self::SORT_COLUMNS[$sort];
        $sql = 'SELECT id, nom, prenom, num, adresse FROM customer' . $where
            . ' ORDER BY ' . $orderBy . ' ' . $dir
            . ' LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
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
        ];
    }
}
