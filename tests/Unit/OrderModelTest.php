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
}
