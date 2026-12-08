<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\ListQuery;
use App\Utils\Paginator;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class PaginatorTest extends TestCase
{
    public function testPaginateListAppliesSearchFilterSortAndPagination(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT, active INTEGER)');
        $db->exec("INSERT INTO customer (nom, active) VALUES ('Zoe', 1), ('Alice', 1), ('Aline', 0)");

        $query = new ListQuery(
            ['q' => 'ali', 'sort' => 'nom', 'dir' => 'asc', 'page' => 1],
            ['nom'],
            'nom',
            'asc',
            1
        );

        $result = Paginator::paginateList(
            $db,
            $query,
            'SELECT COUNT(*) FROM customer',
            'SELECT id, nom FROM customer',
            ['nom'],
            ['nom' => 'nom'],
            'nom',
            'id DESC',
            [':active' => ['condition' => 'active = :active', 'value' => 1]]
        );

        self::assertSame(1, $result['total']);
        self::assertSame(1, $result['page']);
        self::assertSame(1, $result['perPage']);
        self::assertSame(1, $result['pages']);
        self::assertSame([['id' => 2, 'nom' => 'Alice']], $result['items']);
    }
}