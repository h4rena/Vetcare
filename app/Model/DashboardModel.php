<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use flight\database\SimplePdo;
use PDO;

class DashboardModel
{
    public function __construct(private SimplePdo $db) {}

    /**
     * @return array{
     *     metrics: array{customers: int, animals: int, open_orders: int, month_orders: int},
     *     chart: array<int, array{label: string, count: int, x: int, y: int, height: int, value_y: int}>,
     *     has_orders: bool
     * }
     */
    public function overview(?DateTimeImmutable $now = null): array
    {
        $now = $now ?? new DateTimeImmutable();
        $monthStart = $now->modify('first day of this month')->setTime(0, 0);
        $periodStart = $monthStart->modify('-5 months');
        $periodEnd = $monthStart->modify('+1 month');
        $dateParams = [
            ':start' => $monthStart->format('Y-m-d'),
            ':end' => $periodEnd->format('Y-m-d'),
        ];

        $metrics = [
            'customers' => $this->count('SELECT COUNT(*) FROM customer'),
            'animals' => $this->count('SELECT COUNT(*) FROM animal'),
            'open_orders' => $this->count(
                'SELECT COUNT(*) FROM orders WHERE status = :status',
                [':status' => 'en cours']
            ),
            'month_orders' => $this->count(
                'SELECT COUNT(*) FROM orders WHERE date_commande >= :start AND date_commande < :end',
                $dateParams
            ),
        ];

        $statement = $this->db->prepare(
            'SELECT SUBSTR(date_commande, 1, 7) AS month, COUNT(*) AS order_count'
                . ' FROM orders'
                . ' WHERE date_commande >= :start AND date_commande < :end'
                . ' GROUP BY SUBSTR(date_commande, 1, 7)'
                . ' ORDER BY month ASC'
        );
        $statement->execute([
            ':start' => $periodStart->format('Y-m-d'),
            ':end' => $periodEnd->format('Y-m-d'),
        ]);
        /** @var array<int, array{month: string, order_count: int|string}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['month']] = (int) $row['order_count'];
        }

        $chart = [];
        $maxCount = 1;
        for ($index = 0; $index < 6; $index++) {
            $month = $periodStart->modify('+' . $index . ' months');
            $count = $counts[$month->format('Y-m')] ?? 0;
            $maxCount = max($maxCount, $count);
            $chart[] = [
                'label' => $month->format('m/Y'),
                'count' => $count,
                'x' => 46 + ($index * 96),
                'y' => 178,
                'height' => 0,
                'value_y' => 170,
            ];
        }

        foreach ($chart as $index => $point) {
            $height = $point['count'] === 0 ? 0 : (int) round($point['count'] / $maxCount * 132);
            $chart[$index]['height'] = $height;
            $chart[$index]['y'] = 178 - $height;
            $chart[$index]['value_y'] = max(18, 168 - $height);
        }

        return [
            'metrics' => $metrics,
            'chart' => $chart,
            'has_orders' => array_sum(array_column($chart, 'count')) > 0,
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