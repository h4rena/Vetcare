<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use flight\database\SimplePdo;
use PDO;
use RuntimeException;

class DashboardModel
{
    public function __construct(private SimplePdo $db) {}

    /**
     * @return list<array{id: int, libelle: string, stock_quantity: int, low_stock_threshold: int}>
     */
    public function lowStockProducts(): array
    {
        $statement = $this->db->query(
            'SELECT id, libelle, stock_quantity, low_stock_threshold FROM product'
                . ' WHERE stock_quantity < low_stock_threshold ORDER BY stock_quantity ASC, libelle ASC'
        );
        if ($statement === false) {
            throw new RuntimeException('Unable to query low-stock products.');
        }
        /** @var list<array{id: int|string, libelle: string, stock_quantity: int|string, low_stock_threshold: int|string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'libelle' => $row['libelle'],
                'stock_quantity' => (int) $row['stock_quantity'],
                'low_stock_threshold' => (int) $row['low_stock_threshold'],
            ];
        }, $rows);
    }

    /**
     * @return list<array{id: int, date_commande: string, status: string}>
     */
    public function lateOrders(DateTimeImmutable $today): array
    {
        $cutoff = $today->setTime(0, 0)->modify('-7 days')->format('Y-m-d');
        $statement = $this->db->prepare(
            "SELECT o.id, o.date_commande, o.status FROM orders o"
                . " WHERE o.status = 'en cours' AND COALESCE("
                . " (SELECT MAX(h.created_at) FROM order_status_history h"
                . " WHERE h.order_id = o.id AND h.new_status = 'en cours'), o.date_commande) < :cutoff"
                . ' AND o.deleted_at IS NULL ORDER BY o.date_commande ASC, o.id ASC'
        );
        $statement->execute([':cutoff' => $cutoff]);
        /** @var list<array{id: int|string, date_commande: string, status: string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'date_commande' => $row['date_commande'],
                'status' => $row['status'],
            ];
        }, $rows);
    }

    /**
     * @return array{
     *     metrics: array{customers: int, animals: int, open_orders: int, today_orders: int, period_orders: int, pending_consultations: int, revenue: float},
     *     chart: list<array{label: string, axis_label: string, orders: int, revenue: float, x: float, width: float, y: int, height: int}>,
     *     has_chart_data: bool,
     *     chart_grouping: 'day'|'month'
     * }
     */
    public function overview(
        DateTimeImmutable $from,
        DateTimeImmutable $to,
        DateTimeImmutable $today
    ): array {
        $from = $from->setTime(0, 0);
        $to = $to->setTime(0, 0);
        $today = $today->setTime(0, 0);
        $periodEnd = $to->modify('+1 day');
        $todayEnd = $today->modify('+1 day');

        $metrics = [
            'customers' => $this->count('SELECT COUNT(*) FROM customer WHERE deleted_at IS NULL'),
            'animals' => $this->count('SELECT COUNT(*) FROM animal WHERE deleted_at IS NULL'),
            'open_orders' => $this->count(
                'SELECT COUNT(*) FROM orders WHERE status = :status AND deleted_at IS NULL',
                [':status' => 'en cours']
            ),
            'today_orders' => $this->count(
                'SELECT COUNT(*) FROM orders'
                    . ' WHERE date_commande >= :start AND date_commande < :end'
                    . ' AND deleted_at IS NULL',
                [
                    ':start' => $today->format('Y-m-d'),
                    ':end' => $todayEnd->format('Y-m-d'),
                ]
            ),
            'period_orders' => $this->count(
                'SELECT COUNT(*) FROM orders'
                    . ' WHERE date_commande >= :start AND date_commande < :end'
                    . ' AND deleted_at IS NULL',
                [
                    ':start' => $from->format('Y-m-d'),
                    ':end' => $periodEnd->format('Y-m-d'),
                ]
            ),
            'pending_consultations' => $this->count(
                "SELECT COUNT(*) FROM consultation WHERE status = :status",
                [':status' => 'demandée']
            ),
        ];

        $days = (int) $from->diff($to)->format('%a') + 1;
        $grouping = $days <= 31 ? 'day' : 'month';
        $periodExpression = $grouping === 'day'
            ? 'SUBSTR(o.date_commande, 1, 10)'
            : 'SUBSTR(o.date_commande, 1, 7)';

        $statement = $this->db->prepare(
            'SELECT ' . $periodExpression . ' AS period,'
                . ' COUNT(DISTINCT o.id) AS delivered_orders,'
                . ' COALESCE(SUM(ol.sous_total), 0) AS revenue'
                . ' FROM orders o'
                . ' LEFT JOIN order_line ol ON ol.id_order = o.id'
                . ' WHERE o.date_commande >= :start AND o.date_commande < :end'
                . ' AND o.status = :status AND o.deleted_at IS NULL'
                . ' GROUP BY ' . $periodExpression
                . ' ORDER BY period ASC'
        );
        $statement->execute([
            ':start' => $from->format('Y-m-d'),
            ':end' => $periodEnd->format('Y-m-d'),
            ':status' => 'livrée',
        ]);
        /** @var array<int, array{period: string, delivered_orders: int|string, revenue: int|float|string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $periodValues = [];
        foreach ($rows as $row) {
            $periodValues[$row['period']] = [
                'orders' => (int) $row['delivered_orders'],
                'revenue' => (float) $row['revenue'],
            ];
        }

        $firstBucket = $grouping === 'day'
            ? $from
            : $from->modify('first day of this month');
        $lastBucket = $grouping === 'day'
            ? $to
            : $to->modify('first day of this month');
        $increment = $grouping === 'day' ? '+1 day' : '+1 month';

        $buckets = [];
        for ($date = $firstBucket; $date <= $lastBucket; $date = $date->modify($increment)) {
            $key = $grouping === 'day' ? $date->format('Y-m-d') : $date->format('Y-m');
            $buckets[] = [
                'key' => $key,
                'label' => $grouping === 'day' ? $date->format('d/m/Y') : $date->format('m/Y'),
                'orders' => $periodValues[$key]['orders'] ?? 0,
                'revenue' => $periodValues[$key]['revenue'] ?? 0.0,
            ];
        }

        $maxRevenue = 0.0;
        foreach ($buckets as $bucket) {
            $maxRevenue = max($maxRevenue, $bucket['revenue']);
        }
        $maxRevenue = max(1.0, $maxRevenue);
        $slotWidth = 570 / count($buckets);
        $barWidth = min(48.0, $slotWidth * 0.66);
        $labelStep = max(1, (int) ceil(count($buckets) / 14));

        $chart = [];
        foreach ($buckets as $index => $bucket) {
            $height = $bucket['revenue'] > 0
                ? max(3, (int) round($bucket['revenue'] / $maxRevenue * 132))
                : 0;
            $chart[] = [
                'label' => $bucket['label'],
                'axis_label' => $index % $labelStep === 0 || $index === count($buckets) - 1
                    ? $grouping === 'day'
                        ? substr($bucket['label'], 0, 5)
                        : $bucket['label']
                    : '',
                'orders' => $bucket['orders'],
                'revenue' => $bucket['revenue'],
                'x' => 30 + ($index * $slotWidth) + (($slotWidth - $barWidth) / 2),
                'width' => $barWidth,
                'y' => 178 - $height,
                'height' => $height,
            ];
        }

        $metrics['revenue'] = array_sum(array_column($chart, 'revenue'));

        return [
            'metrics' => $metrics,
            'chart' => $chart,
            'has_chart_data' => array_sum(array_column($chart, 'orders')) > 0,
            'chart_grouping' => $grouping,
        ];
    }

    /** @param array<string, string> $params */
    private function count(string $sql, array $params = []): int
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }
}
