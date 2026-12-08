<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class OrderModel
{
    /** @var array<string, string> */
    private const SORT_COLUMNS = [
        'id' => 'o.id',
        'date_commande' => 'o.date_commande',
        'status' => 'o.status',
        'client' => 'cu.nom',
    ];

    /** @var string[] */
    public const STATUSES = ['en cours', 'expédiée', 'livrée', 'annulée'];

    public function __construct(private SimplePdo $db) {}

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, status: string}
     */
    public function paginate(string $q, string $sort, string $dir, int $page, int $perPage, string $status): array
    {
        $sort = array_key_exists($sort, self::SORT_COLUMNS) ? $sort : 'id';
        $dir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $q = trim($q);
        $status = in_array($status, self::STATUSES, true) ? $status : '';

        $conditions = [];
        $params = [];
        if ($q !== '') {
            $conditions[] = '(cu.nom LIKE :q1 OR cu.prenom LIKE :q2 OR CAST(o.id AS TEXT) LIKE :q3)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if ($status !== '') {
            $conditions[] = 'o.status = :status';
            $params[':status'] = $status;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $countSql = 'SELECT COUNT(*) FROM orders o LEFT JOIN customer cu ON cu.id = o.id_customer' . $where;
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;

        $orderBy = self::SORT_COLUMNS[$sort];
        $sql = 'SELECT o.id, o.date_commande, o.status, o.id_customer, cu.nom AS client_nom, cu.prenom AS client_prenom'
            . ' FROM orders o LEFT JOIN customer cu ON cu.id = o.id_customer'
            . $where
            . ' ORDER BY ' . $orderBy . ' ' . $dir . ', o.id DESC'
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
            'status' => $status,
        ];
    }
}
