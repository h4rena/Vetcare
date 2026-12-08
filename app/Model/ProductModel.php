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

        $filters = $category > 0 ? [
            ':category' => ['condition' => 'p.id_category = :category', 'value' => $category],
        ] : [];
        $result = Paginator::paginateList(
            $this->db,
            $query,
            'SELECT COUNT(*) FROM product p LEFT JOIN category c ON c.id = p.id_category',
            'SELECT p.id, p.libelle, p.description, p.prix_unitaire, p.id_category, c.libelle AS categorie'
                . ' FROM product p LEFT JOIN category c ON c.id = p.id_category',
            ['p.libelle', 'p.description'],
            self::SORT_COLUMNS,
            'id',
            'p.id DESC',
            $filters
        );

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'category' => $category,
        ];
    }
}
