<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\DashboardModel;
use DateTimeImmutable;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class DashboardModelTest extends TestCase
{
    public function testOverviewReturnsClinicMetricsAndSixMonthOrderChart(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, date_commande TEXT)');
        $db->exec("INSERT INTO customer (id) VALUES (1), (2)");
        $db->exec("INSERT INTO animal (id) VALUES (1), (2), (3)");
        $db->exec("INSERT INTO orders (id, status, date_commande) VALUES (1, 'en cours', '2026-12-02'), (2, 'livrée', '2026-11-15'), (3, 'annulée', '2026-05-01')");

        $overview = (new DashboardModel($db))->overview(new DateTimeImmutable('2026-12-08'));

        self::assertSame([
            'customers' => 2,
            'animals' => 3,
            'open_orders' => 1,
            'month_orders' => 1,
        ], $overview['metrics']);
        self::assertCount(6, $overview['chart']);
        self::assertSame('07/2026', $overview['chart'][0]['label']);
        self::assertSame(0, $overview['chart'][0]['count']);
        self::assertSame(1, $overview['chart'][4]['count']);
        self::assertSame(1, $overview['chart'][5]['count']);
        self::assertTrue($overview['has_orders']);
    }

    public function testOverviewSupportsAnEmptyChart(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, date_commande TEXT)');

        $overview = (new DashboardModel($db))->overview(new DateTimeImmutable('2026-12-08'));

        self::assertFalse($overview['has_orders']);
        self::assertSame(0, $overview['metrics']['month_orders']);
        self::assertCount(6, $overview['chart']);
    }
}