<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
use flight\database\SimplePdo;
use PDO;

class ProductModel
{
    /** Nombre de produits affichés par page. */
    public const PER_PAGE = 20;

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
     * Retourne une page de produits.
     *
     * page 1 → OFFSET 0  (produits 1 à 20)
     * page 2 → OFFSET 20 (produits 21 à 40)
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, category: int}
     */
    public function getProduct(ListQuery $query, int $category = 0): array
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

        $result = Paginator::paginate(
            $this->db,
            'SELECT COUNT(*) FROM product p LEFT JOIN category c ON c.id = p.id_category' . $where,
            'SELECT p.id, p.libelle, p.description, p.prix_unitaire, p.image, p.id_category, c.libelle AS categorie'
                . ' FROM product p LEFT JOIN category c ON c.id = p.id_category'
                . $where
                . ' ORDER BY ' . $orderBy . ' ' . $query->sqlDir() . ', p.id DESC',
            $params,
            $query->page,
            $query->perPage
        );

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'category' => $category,
        ];
    }

    /** @return array<string, mixed>|null */
    public function detail(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.id, p.libelle, p.description, p.prix_unitaire, p.image,'
                . ' p.id_category, c.libelle AS categorie'
                . ' FROM product p LEFT JOIN category c ON c.id = p.id_category'
                . ' WHERE p.id = :id'
        );
        $statement->execute([':id' => $id]);
        /** @var array<string, mixed>|false $product */
        $product = $statement->fetch(PDO::FETCH_ASSOC);

        return $product === false ? null : $product;
    }

    /**
     * @param array{libelle: string, description: string, prix_unitaire: float, id_category: int, image: string|null} $values
     */
    public function create(array $values): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO product (libelle, description, prix_unitaire, id_category, image)'
                . ' VALUES (:libelle, :description, :price, :category, :image)'
        );
        $statement->execute([
            ':libelle' => $values['libelle'],
            ':description' => $values['description'],
            ':price' => $values['prix_unitaire'],
            ':category' => $values['id_category'],
            ':image' => $values['image'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<int, int> $quantities Product ID => quantity.
     * @return list<array<string, mixed>>
     */
    public function cartItems(array $quantities): array
    {
        if ($quantities === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach (array_keys($quantities) as $index => $productId) {
            $placeholder = ':product' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $productId;
        }

        $statement = $this->db->prepare(
            'SELECT p.id, p.libelle, p.prix_unitaire, p.image, c.libelle AS categorie'
                . ' FROM product p LEFT JOIN category c ON c.id = p.id_category'
                . ' WHERE p.id IN (' . implode(', ', $placeholders) . ') ORDER BY p.libelle ASC'
        );
        $statement->execute($params);
        /** @var list<array{id: int|string, libelle: string, prix_unitaire: int|float|string, image: string|null, categorie: string|null}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row) use ($quantities): array {
            $id = (int) $row['id'];
            $price = (float) $row['prix_unitaire'];
            $quantity = $quantities[$id];

            return [
                'id' => $id,
                'libelle' => $row['libelle'],
                'prix_unitaire' => $price,
                'image' => $row['image'],
                'categorie' => $row['categorie'],
                'quantity' => $quantity,
                'subtotal' => $price * $quantity,
            ];
        }, $rows);
    }
}
