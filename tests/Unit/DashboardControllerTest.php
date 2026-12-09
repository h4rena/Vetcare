<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Model\DashboardModel;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use PHPUnit\Framework\TestCase;
use DateTimeImmutable;

final class DashboardControllerTest extends TestCase
{
    public function testIndexRendersTheDashboardOverview(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response', 'request'])
            ->getMock();
        $request = new Request();
        $request->query['from'] = '2026-12-01';
        $request->query['to'] = '2026-12-08';
        $app->method('request')->willReturn($request);
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn(['id' => 1, 'role' => 'admin']);
        $overview = [
            'metrics' => [
                'customers' => 4,
                'animals' => 6,
                'open_orders' => 2,
                'today_orders' => 1,
                'period_orders' => 3,
                'revenue' => 125.0,
            ],
            'chart' => [],
            'has_chart_data' => false,
            'chart_grouping' => 'day',
        ];

        $model = $this->createMock(DashboardModel::class);
        $model->expects($this->once())
            ->method('overview')
            ->with(
                $this->callback(static fn (DateTimeImmutable $date): bool => $date->format('Y-m-d') === '2026-12-01'),
                $this->callback(static fn (DateTimeImmutable $date): bool => $date->format('Y-m-d') === '2026-12-08'),
                $this->isInstanceOf(DateTimeImmutable::class)
            )
            ->willReturn($overview);
        $app->expects($this->once())
            ->method('render')
            ->with('dashboard/index', $this->callback(static function (array $data): bool {
                return $data['period_start'] === '2026-12-01'
                    && $data['period_end'] === '2026-12-08'
                    && $data['period_error'] === null;
            }));

        (new DashboardController($app, $model, $session))->index();
    }

    public function testIndexRejectsInvalidPeriodAndFallsBackToCurrentMonth(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response', 'request'])
            ->getMock();
        $request = new Request();
        $request->query['from'] = '2026-02-31';
        $request->query['to'] = '2026-03-01';
        $app->method('request')->willReturn($request);

        $today = new DateTimeImmutable('today');
        $defaultFrom = $today->modify('first day of this month')->setTime(0, 0);
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn(['id' => 1, 'role' => 'admin']);

        $model = $this->createMock(DashboardModel::class);
        $model->expects($this->once())
            ->method('overview')
            ->with(
                $this->callback(static fn (DateTimeImmutable $date): bool => $date == $defaultFrom),
                $this->callback(static fn (DateTimeImmutable $date): bool => $date == $today),
                $this->callback(static fn (DateTimeImmutable $date): bool => $date == $today)
            )
            ->willReturn([
                'metrics' => [],
                'chart' => [],
                'has_chart_data' => false,
                'chart_grouping' => 'day',
            ]);
        $app->expects($this->once())
            ->method('render')
            ->with('dashboard/index', $this->callback(static function (array $data) use ($defaultFrom, $today): bool {
                return $data['period_start'] === $defaultFrom->format('Y-m-d')
                    && $data['period_end'] === $today->format('Y-m-d')
                    && $data['period_error'] === 'La date de début est invalide.';
            }));

        (new DashboardController($app, $model, $session))->index();
    }

    public function testIndexRejectsNonAdminUsers(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
        $response = new Response();
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('render')->with('errors/403');

        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn(['id' => 2, 'role' => 'utilisateur']);

        $model = $this->createMock(DashboardModel::class);
        $model->expects($this->never())->method('overview');

        (new DashboardController($app, $model, $session))->index();

        self::assertSame(403, $response->status());
    }

    public function testIndexRejectsGuests(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
        $response = new Response();
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('render')->with('errors/403');

        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn(null);
        $model = $this->createMock(DashboardModel::class);
        $model->expects($this->never())->method('overview');

        (new DashboardController($app, $model, $session))->index();

        self::assertSame(403, $response->status());
    }
}