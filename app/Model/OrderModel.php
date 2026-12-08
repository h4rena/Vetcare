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
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, status: string}
     */
    public function paginate(ListQuery $query, string $status): array
    {
        $status = in_array($status, self::STATUSES, true) ? $status : '';

        $filters = $status === '' ? [] : [
            ':status' => ['condition' => 'o.status = :status', 'value' => $status],
        ];
        $result = Paginator::paginateList(
            $this->db,
            $query,
            'SELECT COUNT(*) FROM orders o LEFT JOIN customer cu ON cu.id = o.id_customer',
            'SELECT o.id, o.date_commande, o.status, o.id_customer, cu.nom AS client_nom, cu.prenom AS client_prenom'
                . ' FROM orders o LEFT JOIN customer cu ON cu.id = o.id_customer',
            ['cu.nom', 'cu.prenom', 'CAST(o.id AS TEXT)'],
            self::SORT_COLUMNS,
            'id',
            'o.id DESC',
            $filters
        );

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'status' => $status,
        ];
    }
}
