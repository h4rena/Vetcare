<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\TrashModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class TrashModelTest extends TestCase
{
    public function testTrashRestoresOnlySelectedRecordAndProtectsRelatedData(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY, nom TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, deleted_at TEXT)');
        $db->exec('CREATE TABLE animal_customer (id_customer INTEGER, id_animal INTEGER)');
        $db->exec('CREATE TABLE consultation (id_customer INTEGER, id_animal INTEGER)');
        $db->exec('CREATE TABLE order_line (id_order INTEGER)');
        $db->exec("INSERT INTO customer VALUES (1, 'Martin', '2026-12-01')");
        $db->exec("INSERT INTO animal VALUES (2, 'Milo', '2026-12-01'), (3, 'Nala', '2026-12-01')");
        $db->exec("INSERT INTO orders VALUES (4, '2026-12-01')");
        $db->exec('INSERT INTO animal_customer VALUES (1, 2)');
        $db->exec('INSERT INTO order_line VALUES (4)');
        $model = new TrashModel($db);

        self::assertCount(4, $model->items(''));
        self::assertTrue($model->restore('clients', 1));
        $animalDeletedAt = $db->query('SELECT deleted_at FROM animal WHERE id = 2');
        self::assertNotFalse($animalDeletedAt);
        self::assertSame('2026-12-01', $animalDeletedAt->fetchColumn());
        self::assertSame('has_relations', $model->hardDelete('commandes', 4));
        self::assertSame('deleted', $model->hardDelete('animaux', 3));
        self::assertFalse($model->restore('unknown', 9));
    }
}
