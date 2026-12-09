<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Paginator;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class PaginatorTest extends TestCase
{
    public function testPaginateReturnsTheNextSliceForEachPage(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec("INSERT INTO customer (nom) VALUES ('A'), ('B'), ('C'), ('D'), ('E')");

        $countSql = 'SELECT COUNT(*) FROM customer';
        $selectSql = 'SELECT id, nom FROM customer ORDER BY id ASC';

        // page 1 → OFFSET 0 → lignes 1-2
        $page1 = Paginator::paginate($db, $countSql, $selectSql, [], 1, 2);
        // page 2 → OFFSET 2 → lignes 3-4
        $page2 = Paginator::paginate($db, $countSql, $selectSql, [], 2, 2);

        self::assertSame(5, $page1['total']);
        self::assertSame(3, $page1['pages']);
        self::assertSame(1, $page1['page']);
        self::assertSame([1, 2], array_column($page1['items'], 'id'));
        self::assertSame([3, 4], array_column($page2['items'], 'id'));
    }

    public function testPaginateClampsPageToTheLastPage(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec("INSERT INTO customer (nom) VALUES ('A'), ('B'), ('C'), ('D'), ('E')");

        $last = Paginator::paginate(
            $db,
            'SELECT COUNT(*) FROM customer',
            'SELECT id, nom FROM customer ORDER BY id ASC',
            [],
            99,
            2
        );

        self::assertSame(3, $last['page']);
        self::assertSame([5], array_column($last['items'], 'id'));
    }
}
