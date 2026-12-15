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

    /** @var array<string, list<string>> */
    public const STATUS_TRANSITIONS = [
        'en cours' => ['expédiée', 'annulée'],
        'expédiée' => ['livrée', 'annulée'],
        'livrée' => [],
        'annulée' => [],
    ];

    public function __construct(private SimplePdo $db) {}

    /** @return string[] */
    public static function allowedSorts(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.id, o.date_commande, o.status, o.id_customer, cu.nom AS client_nom, cu.prenom AS client_prenom,
                    COALESCE(SUM(ol.sous_total), 0) AS total
             FROM orders o
             LEFT JOIN customer cu ON cu.id = o.id_customer
             LEFT JOIN order_line ol ON ol.id_order = o.id
             WHERE o.id = :id AND o.deleted_at IS NULL
             GROUP BY o.id, o.date_commande, o.status, o.id_customer, cu.nom, cu.prenom'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function linesForOrder(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ol.id, ol.quantite, ol.prix_unitaire, ol.sous_total, p.libelle AS product_libelle
             FROM order_line ol
             LEFT JOIN product p ON p.id = ol.id_product
             WHERE ol.id_order = :id
             ORDER BY ol.id ASC'
        );
        $stmt->execute([':id' => $orderId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /** @return list<array<string, mixed>> */
    public function statusHistory(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT old_status, new_status, changed_by_email, created_at
             FROM order_status_history
             WHERE order_id = :id
             ORDER BY created_at ASC, id ASC'
        );
        $stmt->execute([':id' => $orderId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /**
     * @return 'updated'|'not_found'|'invalid_status'|'same_status'|'invalid_transition'
     */
    public function changeStatus(int $orderId, string $newStatus, ?int $actorUserId, ?string $actorEmail): string
    {
        if (!in_array($newStatus, self::STATUSES, true)) {
            return 'invalid_status';
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT status FROM orders WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute([':id' => $orderId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                $this->db->rollBack();
                return 'not_found';
            }

            $oldStatus = (string) ($row['status'] ?? '');
            if ($oldStatus === $newStatus) {
                $this->db->rollBack();
                return 'same_status';
            }

            $allowed = self::STATUS_TRANSITIONS[$oldStatus] ?? [];
            if (!in_array($newStatus, $allowed, true)) {
                $this->db->rollBack();
                return 'invalid_transition';
            }

            $update = $this->db->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $update->execute([':status' => $newStatus, ':id' => $orderId]);

            $history = $this->db->prepare(
                'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_user_id, changed_by_email)
                 VALUES (:order_id, :old_status, :new_status, :user_id, :email)'
            );
            $history->execute([
                ':order_id' => $orderId,
                ':old_status' => $oldStatus,
                ':new_status' => $newStatus,
                ':user_id' => $actorUserId,
                ':email' => $actorEmail,
            ]);

            $this->db->commit();
            return 'updated';
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function recordStatusHistory(int $orderId, ?string $oldStatus, string $newStatus, ?int $actorUserId, ?string $actorEmail): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_user_id, changed_by_email)
             VALUES (:order_id, :old_status, :new_status, :user_id, :email)'
        );
        $stmt->execute([
            ':order_id' => $orderId,
            ':old_status' => $oldStatus,
            ':new_status' => $newStatus,
            ':user_id' => $actorUserId,
            ':email' => $actorEmail,
        ]);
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

    public function createOrder(int $customerId, string $date, int $productId, int $quantity, ?int $actorUserId = null, ?string $actorEmail = null): ?int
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

            $history = $this->db->prepare(
                'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_user_id, changed_by_email)'
                    . ' VALUES (:order_id, :old_status, :new_status, :user_id, :email)'
            );
            $history->execute([
                ':order_id' => $orderId,
                ':old_status' => null,
                ':new_status' => 'en cours',
                ':user_id' => $actorUserId,
                ':email' => $actorEmail,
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
    public function createCheckoutOrder(
        ?int $userId,
        array $customer,
        array $items,
        string $idempotencyKey = ''
    ): ?int
    {
        if ($items === []) {
            return null;
        }

        if ($idempotencyKey !== '' && !preg_match('/^[a-f0-9]{64}$/', $idempotencyKey)) {
            return null;
        }

        foreach ($items as $productId => $quantity) {
            if ($productId < 1 || $quantity < 1 || $quantity > 999) {
                return null;
            }
        }

        $this->db->beginTransaction();

        try {
            if ($idempotencyKey !== '') {
                $existingRequest = $this->db->prepare(
                    'SELECT order_id FROM checkout_request WHERE idempotency_key = :key'
                );
                $existingRequest->execute([':key' => $idempotencyKey]);
                $existingOrderId = $existingRequest->fetchColumn();
                if ($existingOrderId !== false) {
                    $this->db->rollBack();
                    return (int) $existingOrderId;
                }
            }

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

            if ($idempotencyKey !== '') {
                $request = $this->db->prepare(
                    'INSERT INTO checkout_request (idempotency_key, order_id) VALUES (:key, :order_id)'
                );
                $request->execute([':key' => $idempotencyKey, ':order_id' => $orderId]);
            }

            $this->db->commit();

            return $orderId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($idempotencyKey !== '') {
                $existingRequest = $this->db->prepare(
                    'SELECT order_id FROM checkout_request WHERE idempotency_key = :key'
                );
                $existingRequest->execute([':key' => $idempotencyKey]);
                $existingOrderId = $existingRequest->fetchColumn();
                if ($existingOrderId !== false) {
                    return (int) $existingOrderId;
                }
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
    public function getOrders(ListQuery $query, string $status, bool $lateOnly = false): array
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
        if ($lateOnly) {
            $conditions[] = "o.status = 'en cours'";
            $conditions[] = 'COALESCE('
                . " (SELECT MAX(h.created_at) FROM order_status_history h"
                . " WHERE h.order_id = o.id AND h.new_status = 'en cours'), o.date_commande) < :late_before";
            $params[':late_before'] = (new \DateTimeImmutable('today'))->modify('-7 days')->format('Y-m-d');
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
            'late' => $lateOnly,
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

    public static function lister(): array
    {
        $pdo = self::$db->prepare('SELECT * FROM orders ORDER BY id');
        $pdo->execute();
        $result = $pdo->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }


}
