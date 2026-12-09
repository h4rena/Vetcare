<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
use flight\database\SimplePdo;
use PDO;

class AnimalModel
{
    /** @var array<string, string> */
    private const SORT_COLUMNS = [
        'id' => 'a.id',
        'nom' => 'a.nom',
        'type' => 't.libelle',
        'race' => 'r.libelle',
        'date_naissance' => 'a.date_naissance',
    ];

    public function __construct(private SimplePdo $db) {}

    /** @return list<string> */
    public static function allowedSorts(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string}
     */
    public function getAnimals(ListQuery $query): array
    {
        $conditions = ['a.deleted_at IS NULL'];
        $params = [];
        if ($query->q !== '') {
            $conditions[] = '(a.nom LIKE :q1 OR t.libelle LIKE :q2 OR r.libelle LIKE :q3'
                . ' OR EXISTS (SELECT 1 FROM animal_customer ac'
                . ' INNER JOIN customer c ON c.id = ac.id_customer'
                . ' WHERE ac.id_animal = a.id AND (c.nom LIKE :q4 OR c.prenom LIKE :q5)))';
            $like = '%' . $query->q . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
                ':q5' => $like,
            ];
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);
        $orderBy = self::SORT_COLUMNS[$query->sort] ?? self::SORT_COLUMNS['id'];
        $result = Paginator::paginate(
            $this->db,
            'SELECT COUNT(*) FROM animal a'
                . ' INNER JOIN type_animal t ON t.id = a.id_type_animal'
                . ' INNER JOIN race r ON r.id = t.id_race'
                . $where,
            'SELECT a.id, a.nom, a.date_naissance, a.poids, a.sexe,'
                . ' t.libelle AS type_animal, r.libelle AS race'
                . ' FROM animal a'
                . ' INNER JOIN type_animal t ON t.id = a.id_type_animal'
                . ' INNER JOIN race r ON r.id = t.id_race'
                . $where
                . ' ORDER BY ' . $orderBy . ' ' . $query->sqlDir() . ', a.id DESC',
            $params,
            $query->page,
            $query->perPage
        );

        $items = $result['items'];
        if ($items !== []) {
            $items = $this->attachOwners($items);
        }

        return array_merge($result, [
            'items' => $items,
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
        ]);
    }

    public function softDelete(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE animal SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return 'deleted'|'not_found'|'has_relations'
     */
    public function hardDelete(int $id): string
    {
        if ($this->hasRelation('animal_customer', 'id_animal', $id)
            || $this->hasRelation('consultation', 'id_animal', $id)
        ) {
            return 'has_relations';
        }

        $statement = $this->db->prepare('DELETE FROM animal WHERE id = :id');
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0 ? 'deleted' : 'not_found';
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function attachOwners(array $items): array
    {
        $animalIds = array_map(static fn (array $item): int => (int) $item['id'], $items);
        $placeholders = [];
        $params = [];
        foreach ($animalIds as $index => $id) {
            $placeholder = ':animal' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $id;
        }

        $statement = $this->db->prepare(
            'SELECT DISTINCT ac.id_animal, c.id, c.nom, c.prenom, c.deleted_at'
                . ' FROM animal_customer ac'
                . ' INNER JOIN customer c ON c.id = ac.id_customer'
                . ' WHERE ac.id_animal IN (' . implode(', ', $placeholders) . ')'
                . ' ORDER BY c.nom ASC, c.prenom ASC, c.id ASC'
        );
        $statement->execute($params);
        /** @var array<int, array<string, mixed>> $ownerRows */
        $ownerRows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $ownersByAnimal = [];
        foreach ($ownerRows as $owner) {
            $animalId = (int) $owner['id_animal'];
            $ownersByAnimal[$animalId][] = [
                'id' => (int) $owner['id'],
                'nom' => (string) $owner['nom'],
                'prenom' => (string) $owner['prenom'],
                'deleted' => $owner['deleted_at'] !== null,
            ];
        }

        foreach ($items as &$item) {
            $item['owners'] = $ownersByAnimal[(int) $item['id']] ?? [];
        }
        unset($item);

        return $items;
    }

    private function hasRelation(string $table, string $column, int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM ' . $table . ' WHERE ' . $column . ' = :id LIMIT 1'
        );
        $statement->execute([':id' => $id]);

        return $statement->fetchColumn() !== false;
    }
}
