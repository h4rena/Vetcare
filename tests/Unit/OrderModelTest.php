<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\OrderModel;
use App\Utils\ListQuery;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class OrderModelTest extends TestCase
{
    public function testPaginateCombinesSearchStatusAndPagination(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, id_customer INTEGER, date_commande TEXT, status TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE order_line (id INTEGER PRIMARY KEY, id_order INTEGER)');
        $db->exec("INSERT INTO customer (id, nom, prenom) VALUES (1, 'Martin', 'Lea')");
        $db->exec(
            "INSERT INTO orders (id, id_customer, date_commande, status) VALUES"
            . " (1, 1, '2026-12-01', 'en cours'), (2, 1, '2026-12-02', 'livrée'), (3, 1, '2026-12-03', 'en cours')"
        );

        $query = new ListQuery(
            ['q' => 'lea', 'sort' => 'id', 'dir' => 'asc', 'status' => 'en cours'],
            OrderModel::allowedSorts(),
            'id',
            'asc',
            20
        );
        $status = $query->enum('status', OrderModel::STATUSES, '');

        $result = (new OrderModel($db))->getOrders($query, $status);

        self::assertSame(2, $result['total']);
        self::assertSame([1, 3], array_column($result['items'], 'id'));
        self::assertSame('en cours', $result['status']);
    }

    public function testSoftDeleteRemovesOrderFromList(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, id_customer INTEGER, date_commande TEXT, status TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE order_line (id INTEGER PRIMARY KEY, id_order INTEGER)');
        $db->exec("INSERT INTO customer (id, nom, prenom) VALUES (1, 'Martin', 'Lea')");
        $db->exec("INSERT INTO orders (id, id_customer, date_commande, status) VALUES (1, 1, '2026-12-01', 'en cours')");
        $model = new OrderModel($db);
        $query = new ListQuery([], OrderModel::allowedSorts());

        self::assertTrue($model->softDelete(1));
        self::assertSame(0, $model->getOrders($query, '')['total']);
    }

    public function testPermanentDeleteIsBlockedWhenOrderHasLines(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, deleted_at TEXT)');
        $db->exec('CREATE TABLE order_line (id INTEGER PRIMARY KEY, id_order INTEGER)');
        $db->exec('INSERT INTO orders (id) VALUES (1)');
        $db->exec('INSERT INTO order_line (id_order) VALUES (1)');

        self::assertSame('has_relations', (new OrderModel($db))->hardDelete(1));
        $statement = $db->prepare('SELECT COUNT(*) FROM orders');
        $statement->execute();
        self::assertSame(1, (int) $statement->fetchColumn());
    }

    public function testCreateOrderStoresCurrentProductPriceAndCalculatedSubtotal(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, deleted_at TEXT)');
        $db->exec('CREATE TABLE product (id INTEGER PRIMARY KEY, prix_unitaire DECIMAL(10, 2))');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, id_customer INTEGER, date_commande TEXT, status TEXT)');
        $db->exec(
            'CREATE TABLE order_line (id INTEGER PRIMARY KEY AUTOINCREMENT, id_order INTEGER, id_product INTEGER,'
                . ' quantite INTEGER, prix_unitaire DECIMAL(10, 2), sous_total DECIMAL(10, 2))'
        );
        $db->exec('CREATE TABLE order_status_history (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, old_status TEXT, new_status TEXT, changed_by_user_id INTEGER, changed_by_email TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
        $db->exec("INSERT INTO customer (id) VALUES (10)");
        $db->exec("INSERT INTO product (id, prix_unitaire) VALUES (5, 12000)");

        $orderId = (new OrderModel($db))->createOrder(10, '2026-12-09', 5, 3);

        self::assertSame(1, $orderId);
        $statement = $db->prepare('SELECT status, id_customer FROM orders WHERE id = 1');
        $statement->execute();
        self::assertSame(['en cours', 10], array_values($statement->fetch(\PDO::FETCH_ASSOC)));
        $statement = $db->prepare('SELECT quantite, prix_unitaire, sous_total FROM order_line WHERE id_order = 1');
        $statement->execute();
        self::assertSame([3, 12000, 36000], array_values($statement->fetch(\PDO::FETCH_ASSOC)));
    }

    public function testCreateOrderRejectsDeletedCustomerWithoutCreatingRows(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, deleted_at TEXT)');
        $db->exec('CREATE TABLE product (id INTEGER PRIMARY KEY, prix_unitaire DECIMAL(10, 2))');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, id_customer INTEGER, date_commande TEXT, status TEXT)');
        $db->exec('CREATE TABLE order_line (id INTEGER PRIMARY KEY AUTOINCREMENT, id_order INTEGER, id_product INTEGER, quantite INTEGER, prix_unitaire DECIMAL(10, 2), sous_total DECIMAL(10, 2))');
        $db->exec("INSERT INTO customer (id, deleted_at) VALUES (10, '2026-12-09')");
        $db->exec("INSERT INTO product (id, prix_unitaire) VALUES (5, 12000)");

        self::assertNull((new OrderModel($db))->createOrder(10, '2026-12-09', 5, 1));
        $statement = $db->prepare('SELECT COUNT(*) FROM orders');
        $statement->execute();
        self::assertSame(0, (int) $statement->fetchColumn());
    }

    public function testCheckoutCreatesCustomerAndOneOrderLinePerCartProduct(): void
    {
        $db = $this->checkoutDatabase();
        $db->exec("INSERT INTO product (id, prix_unitaire) VALUES (5, 12000), (6, 2500)");

        $orderId = (new OrderModel($db))->createCheckoutOrder(null, [
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '0123456789',
            'adresse' => 'Rue des Fleurs',
            'email' => 'lea@example.com',
        ], [5 => 2, 6 => 3]);

        self::assertSame(1, $orderId);
        $statement = $db->prepare('SELECT nom, prenom, num, adresse, email, user_id FROM customer');
        $statement->execute();
        self::assertSame(
            ['Martin', 'Lea', '0123456789', 'Rue des Fleurs', 'lea@example.com', null],
            array_values($statement->fetch(\PDO::FETCH_ASSOC))
        );
        $statement = $db->prepare(
            'SELECT id_product, quantite, prix_unitaire, sous_total FROM order_line ORDER BY id_product'
        );
        $statement->execute();
        self::assertSame(
            [[5, 2, 12000, 24000], [6, 3, 2500, 7500]],
            array_map('array_values', $statement->fetchAll(\PDO::FETCH_ASSOC))
        );
    }

    public function testCheckoutRollsBackCustomerWhenAnyCartProductIsMissing(): void
    {
        $db = $this->checkoutDatabase();
        $db->exec("INSERT INTO product (id, prix_unitaire) VALUES (5, 12000)");

        self::assertNull((new OrderModel($db))->createCheckoutOrder(null, [
            'nom' => 'Martin',
            'prenom' => '',
            'num' => '0123456789',
            'adresse' => 'Rue des Fleurs',
            'email' => 'lea@example.com',
        ], [5 => 1, 999 => 1]));

        foreach (['customer', 'orders', 'order_line'] as $table) {
            $statement = $db->prepare('SELECT COUNT(*) FROM ' . $table);
            $statement->execute();
            self::assertSame(0, (int) $statement->fetchColumn());
        }
    }

    public function testCheckoutReusesTheCustomerLinkedToTheSignedInUser(): void
    {
        $db = $this->checkoutDatabase();
        $db->exec('INSERT INTO customer (id, nom, prenom, num, adresse, email, user_id) VALUES'
            . " (10, 'Martin', 'Lea', '0100', 'Ancienne adresse', 'old@example.com', 7)");
        $db->exec('INSERT INTO product (id, prix_unitaire) VALUES (5, 12000)');

        $orderId = (new OrderModel($db))->createCheckoutOrder(7, [
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '0199',
            'adresse' => 'Nouvelle adresse',
            'email' => 'lea@example.com',
        ], [5 => 1]);

        self::assertSame(1, $orderId);
        $statement = $db->prepare('SELECT COUNT(*) FROM customer');
        $statement->execute();
        self::assertSame(1, (int) $statement->fetchColumn());
        $statement = $db->prepare('SELECT num, adresse, email FROM customer WHERE id = 10');
        $statement->execute();
        self::assertSame(
            ['0199', 'Nouvelle adresse', 'lea@example.com'],
            array_values($statement->fetch(\PDO::FETCH_ASSOC))
        );
    }

    public function testCheckoutIdempotencyKeyReturnsTheOriginalOrderOnRetry(): void
    {
        $db = $this->checkoutDatabase();
        $db->exec("INSERT INTO product (id, prix_unitaire) VALUES (5, 12000)");
        $model = new OrderModel($db);
        $key = str_repeat('b', 64);
        $customer = [
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '0123456789',
            'adresse' => 'Rue des Fleurs',
            'email' => 'lea@example.com',
        ];

        $firstOrderId = $model->createCheckoutOrder(null, $customer, [5 => 1], $key);
        $retriedOrderId = $model->createCheckoutOrder(null, $customer, [5 => 1], $key);

        self::assertSame($firstOrderId, $retriedOrderId);
        $orderCount = $db->query('SELECT COUNT(*) FROM orders');
        self::assertNotFalse($orderCount);
        self::assertSame(1, (int) $orderCount->fetchColumn());
        $lineCount = $db->query('SELECT COUNT(*) FROM order_line');
        self::assertNotFalse($lineCount);
        self::assertSame(1, (int) $lineCount->fetchColumn());
    }

    private function checkoutDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, prenom TEXT,'
            . ' num TEXT, adresse TEXT, email TEXT, user_id INTEGER, deleted_at TEXT)');
        $db->exec('CREATE TABLE product (id INTEGER PRIMARY KEY, prix_unitaire DECIMAL(10, 2))');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, id_customer INTEGER,'
            . ' date_commande TEXT, status TEXT)');
        $db->exec('CREATE TABLE order_line (id INTEGER PRIMARY KEY AUTOINCREMENT, id_order INTEGER,'
            . ' id_product INTEGER, quantite INTEGER, prix_unitaire DECIMAL(10, 2), sous_total DECIMAL(10, 2))');
        $db->exec('CREATE TABLE checkout_request (idempotency_key TEXT PRIMARY KEY, order_id INTEGER)');

        return $db;
    }
}
