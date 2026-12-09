<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
use flight\database\SimplePdo;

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

    /** @return string[] */
    public static function allowedSorts(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /**
     * Retourne une page de commandes.
     *
     * page 1 → OFFSET 0  (commandes 1 à 20)
     * page 2 → OFFSET 20 (commandes 21 à 40)
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, status: string}
     */
    public function getOrders(ListQuery $query, string $status): array
    {
        $status = in_array($status, self::STATUSES, true) ? $status : '';

        $conditions = ['o.deleted_at IS NULL'];
        $params = [];
        if ($query->q !== '') {
            $conditions[] = '(cu.nom LIKE :q1 OR cu.prenom LIKE :q2 OR CAST(o.id AS TEXT) LIKE :q3)';
            $like = '%' . $query->q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if ($status !== '') {
            $conditions[] = 'o.status = :status';
            $params[':status'] = $status;
        }
        $where = ' WHERE ' . implode(' AND ', $conditions);

        $orderBy = self::SORT_COLUMNS[$query->sort] ?? self::SORT_COLUMNS['id'];
        $countSql = 'SELECT COUNT(*) FROM orders o LEFT JOIN customer cu ON cu.id = o.id_customer' . $where;
        $selectSql = 'SELECT o.id, o.date_commande, o.status, o.id_customer, cu.nom AS client_nom,'
            . ' cu.prenom AS client_prenom, cu.deleted_at AS client_deleted_at'
            . ' FROM orders o LEFT JOIN customer cu ON cu.id = o.id_customer'
            . $where
            . ' ORDER BY ' . $orderBy . ' ' . $query->sqlDir() . ', o.id DESC';

        $result = Paginator::paginate(
            $this->db,
            $countSql,
            $selectSql,
            $params,
            $query->page,
            $query->perPage
        );

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'status' => $status,
        ];
    }

    public function softDelete(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return 'deleted'|'not_found'|'has_relations'
     */
    public function hardDelete(int $id): string
    {
        $relation = $this->db->prepare('SELECT 1 FROM order_line WHERE id_order = :id LIMIT 1');
        $relation->execute([':id' => $id]);
        if ($relation->fetchColumn() !== false) {
            return 'has_relations';
        }

        $statement = $this->db->prepare('DELETE FROM orders WHERE id = :id');
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0 ? 'deleted' : 'not_found';
    }
}
