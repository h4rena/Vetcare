<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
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

    /** @return string[] */
    public static function allowedSorts(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(): array
    {
        $stmt = $this->db->prepare('SELECT id, libelle FROM category ORDER BY libelle DESC');
        $stmt->execute();
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, category: int}
     */
    public function paginate(ListQuery $query, int $category): array
    {
        $category = max(0, $category);

        $conditions = [];
        $params = [];
        if ($query->q !== '') {
            $conditions[] = '(p.libelle LIKE :q1 OR p.description LIKE :q2)';
            $like = '%' . $query->q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        if ($category > 0) {
            $conditions[] = 'p.id_category = :category';
            $params[':category'] = $category;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $orderBy = self::SORT_COLUMNS[$query->sort] ?? self::SORT_COLUMNS['id'];
        $countSql = 'SELECT COUNT(*) FROM product p LEFT JOIN category c ON c.id = p.id_category' . $where;
        $selectSql = 'SELECT p.id, p.libelle, p.description, p.prix_unitaire, p.id_category, c.libelle AS categorie'
            . ' FROM product p LEFT JOIN category c ON c.id = p.id_category'
            . $where
            . ' ORDER BY ' . $orderBy . ' ' . $query->sqlDir() . ', p.id DESC';

        $result = Paginator::paginate($this->db, $countSql, $selectSql, $params, $query);

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'category' => $category,
        ];
    }
}
