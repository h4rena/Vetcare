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
        $where = '';
        $params = [];
        if ($query->q !== '') {
            $where = ' WHERE nom LIKE :q1 OR prenom LIKE :q2 OR num LIKE :q3 OR adresse LIKE :q4';
            $like = '%' . $query->q . '%';
            $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
        }

        $orderBy = self::SORT_COLUMNS[$query->sort] ?? self::SORT_COLUMNS['id'];
        $countSql = 'SELECT COUNT(*) FROM customer' . $where;
        $selectSql = 'SELECT id, nom, prenom, num, adresse FROM customer' . $where
            . ' ORDER BY ' . $orderBy . ' ' . $query->sqlDir() . ', id DESC';

        $result = Paginator::paginate($this->db, $countSql, $selectSql, $params, $query);

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
        ];
    }
}
