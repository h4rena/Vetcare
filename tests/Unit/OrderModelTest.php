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
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, id_customer INTEGER, date_commande TEXT, status TEXT)');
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
}
