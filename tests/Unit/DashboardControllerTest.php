<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Model\DashboardModel;
use flight\Engine;
use flight\net\Response;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class DashboardControllerTest extends TestCase
{
    public function testIndexRendersTheDashboardOverview(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn(['id' => 1, 'role' => 'admin']);
        $overview = [
            'metrics' => ['customers' => 4, 'animals' => 6, 'open_orders' => 2, 'month_orders' => 3],
            'chart' => [],
            'has_orders' => false,
        ];

        $model = $this->createMock(DashboardModel::class);
        $model->expects($this->once())->method('overview')->willReturn($overview);
        $app->expects($this->once())->method('render')->with('dashboard/index', $overview);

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