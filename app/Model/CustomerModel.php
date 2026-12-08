<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
use flight\database\SimplePdo;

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

    /** @return string[] */
    public static function allowedSorts(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string}
     */
    public function paginate(ListQuery $query): array
    {
        $result = Paginator::paginateList(
            $this->db,
            $query,
            'SELECT COUNT(*) FROM customer',
            'SELECT id, nom, prenom, num, adresse FROM customer',
            ['nom', 'prenom', 'num', 'adresse'],
            self::SORT_COLUMNS,
            'id',
            'id DESC'
        );

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
        ];
    }
}
