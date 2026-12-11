<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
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

    /** @return string[] */
    public static function allowedSorts(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /** @return list<array{id: int, nom: string, prenom: string}> */
    public function availableCustomers(): array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, prenom FROM customer'
                . ' WHERE deleted_at IS NULL ORDER BY nom ASC, prenom ASC'
        );
        $statement->execute();
        /** @var list<array{id: int|string, nom: string, prenom: string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'nom' => $row['nom'],
                'prenom' => $row['prenom'],
            ];
        }, $rows);
    }

    /** @return list<array{id: int, libelle: string, prix_unitaire: float}> */
    public function availableProducts(): array
    {
        $statement = $this->db->prepare(
            'SELECT id, libelle, prix_unitaire FROM product ORDER BY libelle ASC'
        );
        $statement->execute();
        /** @var list<array{id: int|string, libelle: string, prix_unitaire: int|float|string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'libelle' => $row['libelle'],
                'prix_unitaire' => (float) $row['prix_unitaire'],
            ];
        }, $rows);
    }

    public function createOrder(int $customerId, string $date, int $productId, int $quantity): ?int
    {
        $this->db->beginTransaction();

        try {
            $customer = $this->db->prepare(
                'SELECT 1 FROM customer WHERE id = :id AND deleted_at IS NULL'
            );
            $customer->execute([':id' => $customerId]);
            if ($customer->fetchColumn() === false) {
                $this->db->rollBack();
                return null;
            }

            $product = $this->db->prepare('SELECT prix_unitaire FROM product WHERE id = :id');
            $product->execute([':id' => $productId]);
            $price = $product->fetchColumn();
            if ($price === false) {
                $this->db->rollBack();
                return null;
            }

            $order = $this->db->prepare(
                'INSERT INTO orders (id_customer, date_commande, status)'
                    . ' VALUES (:customer, :date, :status)'
            );
            $order->execute([
                ':customer' => $customerId,
                ':date' => $date,
                ':status' => 'en cours',
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $line = $this->db->prepare(
                'INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)'
                    . ' VALUES (:order, :product, :quantity, :price, :subtotal)'
            );
            $line->execute([
                ':order' => $orderId,
                ':product' => $productId,
                ':quantity' => $quantity,
                ':price' => (float) $price,
                ':subtotal' => (float) $price * $quantity,
            ]);
            $this->db->commit();

            return $orderId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string, email: string} $customer
     * @param array<int, int> $items Product ID => quantity.
     */
    public function createCheckoutOrder(?int $userId, array $customer, array $items): ?int
    {
        if ($items === []) {
            return null;
        }

        foreach ($items as $productId => $quantity) {
            if ($productId < 1 || $quantity < 1 || $quantity > 999) {
                return null;
            }
        }

        $this->db->beginTransaction();

        try {
            $customerId = null;
            if ($userId !== null) {
                $existingCustomer = $this->db->prepare(
                    'SELECT id FROM customer WHERE user_id = :user_id AND deleted_at IS NULL'
                );
                $existingCustomer->execute([':user_id' => $userId]);
                $existingId = $existingCustomer->fetchColumn();
                if ($existingId !== false) {
                    $customerId = (int) $existingId;
                    $updateCustomer = $this->db->prepare(
                        'UPDATE customer SET nom = :nom, prenom = :prenom, num = :num, adresse = :adresse,'
                            . ' email = :email WHERE id = :id'
                    );
                    $updateCustomer->execute([
                        ':id' => $customerId,
                        ':nom' => $customer['nom'],
                        ':prenom' => $customer['prenom'],
                        ':num' => $customer['num'],
                        ':adresse' => $customer['adresse'],
                        ':email' => $customer['email'],
                    ]);
                }
            }

            if ($customerId === null) {
                $insertCustomer = $this->db->prepare(
                    'INSERT INTO customer (nom, prenom, num, adresse, email, user_id)'
                        . ' VALUES (:nom, :prenom, :num, :adresse, :email, :user_id)'
                );
                $insertCustomer->execute([
                    ':nom' => $customer['nom'],
                    ':prenom' => $customer['prenom'],
                    ':num' => $customer['num'],
                    ':adresse' => $customer['adresse'],
                    ':email' => $customer['email'],
                    ':user_id' => $userId,
                ]);
                $customerId = (int) $this->db->lastInsertId();
            }

            $prices = [];
            $product = $this->db->prepare('SELECT prix_unitaire FROM product WHERE id = :id');
            foreach ($items as $productId => $quantity) {
                $product->execute([':id' => $productId]);
                $price = $product->fetchColumn();
                if ($price === false) {
                    $this->db->rollBack();
                    return null;
                }
                $prices[$productId] = (float) $price;
            }

            $order = $this->db->prepare(
                'INSERT INTO orders (id_customer, date_commande, status)'
                    . ' VALUES (:customer, :date, :status)'
            );
            $order->execute([
                ':customer' => $customerId,
                ':date' => date('Y-m-d'),
                ':status' => 'en cours',
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $line = $this->db->prepare(
                'INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)'
                    . ' VALUES (:order, :product, :quantity, :price, :subtotal)'
            );
            foreach ($items as $productId => $quantity) {
                $price = $prices[$productId];
                $line->execute([
                    ':order' => $orderId,
                    ':product' => $productId,
                    ':quantity' => $quantity,
                    ':price' => $price,
                    ':subtotal' => $price * $quantity,
                ]);
            }

            $this->db->commit();

            return $orderId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array{nom: string, prenom: string, num: string, adresse: string}|null */
    public function customerForUser(int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT nom, prenom, num, adresse FROM customer'
                . ' WHERE user_id = :user_id AND deleted_at IS NULL'
        );
        $statement->execute([':user_id' => $userId]);
        /** @var array{nom: string, prenom: string, num: string, adresse: string}|false $customer */
        $customer = $statement->fetch(PDO::FETCH_ASSOC);

        return $customer === false ? null : $customer;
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
