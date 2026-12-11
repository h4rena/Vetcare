<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\StockModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class StockModelTest extends TestCase
{
    public function testListsLowStockAndUpdatesQuantityAndThreshold(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE product (id INTEGER PRIMARY KEY, libelle TEXT, stock_quantity INTEGER, low_stock_threshold INTEGER)');
        $db->exec("INSERT INTO product VALUES (1, 'Croquettes', 2, 5), (2, 'Jouet', 8, 5)");
        $model = new StockModel($db);

        self::assertSame([1], array_column($model->products(true), 'id'));
        self::assertTrue($model->update(1, 12, 6));
        self::assertSame([], $model->products(true));
        self::assertFalse($model->update(99, 12, 6));
        self::assertFalse($model->update(1, -1, 6));
    }
}
