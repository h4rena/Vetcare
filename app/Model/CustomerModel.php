<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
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

    /**
     * @return array{customer: array<string, mixed>, animals: array<int, array<string, mixed>>, orders: array<int, array<string, mixed>>}|null
     */
    public function detail(int $id): ?array
    {
        $customer = $this->findById($id);
        if ($customer === null) {
            return null;
        }

        $animalsStatement = $this->db->prepare(
            'SELECT a.id, a.nom, a.date_naissance, a.poids, a.sexe, t.libelle AS type_animal, r.libelle AS race'
                . ' FROM animal_customer ac'
                . ' INNER JOIN animal a ON a.id = ac.id_animal'
                . ' INNER JOIN type_animal t ON t.id = a.id_type_animal'
                . ' INNER JOIN race r ON r.id = t.id_race'
                . ' WHERE ac.id_customer = :id'
                . ' ORDER BY a.nom ASC, a.id ASC'
        );
        $animalsStatement->execute([':id' => $id]);
        /** @var array<int, array<string, mixed>> $animals */
        $animals = $animalsStatement->fetchAll(PDO::FETCH_ASSOC);

        $ordersStatement = $this->db->prepare(
            'SELECT id, date_commande, status FROM orders'
                . ' WHERE id_customer = :id'
                . ' ORDER BY date_commande DESC, id DESC'
        );
        $ordersStatement->execute([':id' => $id]);
        /** @var array<int, array<string, mixed>> $orders */
        $orders = $ordersStatement->fetchAll(PDO::FETCH_ASSOC);

        return [
            'customer' => $customer,
            'animals' => $animals,
            'orders' => $orders,
        ];
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, prenom, num, adresse FROM customer WHERE id = :id'
        );
        $statement->execute([':id' => $id]);
        /** @var array<string, mixed>|false $customer */
        $customer = $statement->fetch(PDO::FETCH_ASSOC);

        return $customer === false ? null : $customer;
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string} $values
     */
    public function create(array $values): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO customer (nom, prenom, num, adresse)'
                . ' VALUES (:nom, :prenom, :num, :adresse)'
        );
        $statement->execute([
            ':nom' => $values['nom'],
            ':prenom' => $values['prenom'],
            ':num' => $values['num'],
            ':adresse' => $values['adresse'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string} $values
     */
    public function update(int $id, array $values): void
    {
        $statement = $this->db->prepare(
            'UPDATE customer SET nom = :nom, prenom = :prenom, num = :num, adresse = :adresse WHERE id = :id'
        );
        $statement->execute([
            ':id' => $id,
            ':nom' => $values['nom'],
            ':prenom' => $values['prenom'],
            ':num' => $values['num'],
            ':adresse' => $values['adresse'],
        ]);
    }

    public function deleteIfUnlinked(int $id): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM customer'
                . ' WHERE id = :id'
                . ' AND NOT EXISTS (SELECT 1 FROM animal_customer WHERE id_customer = customer.id)'
                . ' AND NOT EXISTS (SELECT 1 FROM orders WHERE id_customer = customer.id)'
        );
        $statement->execute([':id' => $id]);

        return $statement->rowCount() === 1;
    }
}
