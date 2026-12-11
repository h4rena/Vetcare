<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\DashboardModel;
use DateTimeImmutable;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class DashboardModelTest extends TestCase
{
    public function testOverviewUsesActiveRowsAndCalculatesDeliveredRevenueForDailyPeriod(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO customer (id, deleted_at) VALUES (1, NULL), (2, NULL), (3, '2026-12-01')");
        $db->exec("INSERT INTO animal (id, deleted_at) VALUES (1, NULL), (2, '2026-12-01')");
        $db->exec(
            "INSERT INTO orders (id, status, date_commande, deleted_at) VALUES"
            . " (1, 'en cours', '2026-12-08', NULL),"
            . " (2, 'livrée', '2026-12-05', NULL),"
            . " (3, 'annulée', '2026-12-06', NULL),"
            . " (4, 'livrée', '2026-11-15', NULL),"
            . " (5, 'livrée', '2026-12-04', '2026-12-09'),"
            . " (6, 'en cours', '2026-12-04', NULL),"
            . " (7, 'livrée', '2026-12-04', NULL)"
        );
        $db->exec(
            'INSERT INTO order_line (id, id_order, sous_total) VALUES'
            . ' (1, 2, 120), (2, 2, 25), (3, 3, 999),'
            . ' (4, 4, 300), (5, 5, 9999), (6, 7, 80)'
        );
        $db->exec(
            "INSERT INTO consultation (id, status) VALUES"
            . " (1, 'demandée'), (2, 'demandée'), (3, 'confirmée')"
        );

        $overview = (new DashboardModel($db))->overview(
            new DateTimeImmutable('2026-12-01'),
            new DateTimeImmutable('2026-12-08'),
            new DateTimeImmutable('2026-12-08')
        );

        self::assertSame([
            'customers' => 2,
            'animals' => 1,
            'open_orders' => 2,
            'today_orders' => 1,
            'period_orders' => 5,
            'pending_consultations' => 2,
            'revenue' => 225.0,
        ], $overview['metrics']);
        self::assertSame('day', $overview['chart_grouping']);
        self::assertCount(8, $overview['chart']);
        self::assertSame('01/12/2026', $overview['chart'][0]['label']);
        self::assertSame(80.0, $overview['chart'][3]['revenue']);
        self::assertSame(145.0, $overview['chart'][4]['revenue']);
        self::assertSame(225.0, array_sum(array_column($overview['chart'], 'revenue')));
        self::assertTrue($overview['has_chart_data']);
    }

    public function testOverviewGroupsLongerPeriodsByMonthAndFillsEmptyMonths(): void
    {
        $db = $this->createDatabase();
        $db->exec(
            "INSERT INTO orders (id, status, date_commande, deleted_at) VALUES"
            . " (1, 'livrée', '2026-07-08', NULL),"
            . " (2, 'livrée', '2026-12-05', NULL)"
        );
        $db->exec('INSERT INTO order_line (id, id_order, sous_total) VALUES (1, 1, 100), (2, 2, 250)');

        $overview = (new DashboardModel($db))->overview(
            new DateTimeImmutable('2026-07-01'),
            new DateTimeImmutable('2026-12-31'),
            new DateTimeImmutable('2026-12-09')
        );

        self::assertSame('month', $overview['chart_grouping']);
        self::assertCount(6, $overview['chart']);
        self::assertSame('07/2026', $overview['chart'][0]['label']);
        self::assertSame(100.0, $overview['chart'][0]['revenue']);
        self::assertSame(0.0, $overview['chart'][1]['revenue']);
        self::assertSame(250.0, $overview['chart'][5]['revenue']);
        self::assertSame(350.0, $overview['metrics']['revenue']);
    }

    public function testOverviewSupportsAnEmptyChart(): void
    {
        $db = $this->createDatabase();

        $overview = (new DashboardModel($db))->overview(
            new DateTimeImmutable('2026-12-01'),
            new DateTimeImmutable('2026-12-08'),
            new DateTimeImmutable('2026-12-08')
        );

        self::assertFalse($overview['has_chart_data']);
        self::assertSame(0.0, $overview['metrics']['revenue']);
        self::assertSame(0, $overview['metrics']['today_orders']);
        self::assertCount(8, $overview['chart']);
    }

    public function testAlertsDetectLowStockAndOrdersOlderThanSevenDays(): void
    {
        $db = $this->createDatabase();
        $db->exec('CREATE TABLE product (id INTEGER PRIMARY KEY, libelle TEXT, stock_quantity INTEGER, low_stock_threshold INTEGER)');
        $db->exec('CREATE TABLE order_status_history (order_id INTEGER, new_status TEXT, created_at TEXT)');
        $db->exec("INSERT INTO product VALUES (1, 'Croquettes', 4, 5), (2, 'Jouet', 5, 5)");
        $db->exec(
            'INSERT INTO orders (id, status, date_commande, deleted_at) VALUES'
                . " (1, 'en cours', '2026-12-01', NULL),"
                . " (2, 'en cours', '2026-12-02', NULL),"
                . " (3, 'livrée', '2026-12-01', NULL),"
                . " (4, 'en cours', '2026-12-01', '2026-12-08')"
        );
        $db->exec(
            "INSERT INTO order_status_history (order_id, new_status, created_at) VALUES"
                . " (1, 'en cours', '2026-12-01'),"
                . " (2, 'en cours', '2026-12-05')"
        );
        $model = new DashboardModel($db);

        self::assertSame([1], array_column($model->lowStockProducts(), 'id'));
        self::assertSame([1], array_column($model->lateOrders(new DateTimeImmutable('2026-12-09')), 'id'));
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, deleted_at TEXT NULL)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY, deleted_at TEXT NULL)');
        $db->exec(
            'CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, date_commande TEXT, deleted_at TEXT NULL)'
        );
        $db->exec(
            'CREATE TABLE order_line (id INTEGER PRIMARY KEY, id_order INTEGER, sous_total NUMERIC)'
        );
        $db->exec('CREATE TABLE consultation (id INTEGER PRIMARY KEY, status TEXT)');

        return $db;
    }
}