<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Model\OrderModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class OrderControllerTest extends TestCase
{
    public function testIndexRendersOrderList(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();

        $request = new Request();
        $request->query['q'] = '12';
        $request->query['sort'] = 'date_commande';
        $request->query['dir'] = 'desc';
        $request->query['page'] = '1';
        $request->query['status'] = 'en cours';

        $app->method('request')->willReturn($request);

        $result = [
            'items' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => 20,
            'pages' => 1,
            'q' => '12',
            'sort' => 'date_commande',
            'dir' => 'desc',
            'status' => 'en cours',
        ];

        $model = $this->createMock(OrderModel::class);
        $model->expects($this->once())
            ->method('getOrders')
            ->with(
                $this->callback(static function (ListQuery $query): bool {
                    return $query->q === '12'
                        && $query->sort === 'date_commande'
                        && $query->dir === 'desc'
                        && $query->enum('status', OrderModel::STATUSES) === 'en cours';
                }),
                'en cours'
            )
            ->willReturn($result);

        $app->expects($this->once())
            ->method('render')
            ->with('orders/index', $this->callback(static function (array $data): bool {
                return $data['status'] === 'en cours'
                    && $data['statuses'] === OrderModel::STATUSES
                    && $data['can_manage'] === false
                    && $data['can_delete_permanently'] === false
                    && is_string($data['csrf_token']);
            }));

        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $controller = new OrderController($app, $model, $session);
        $controller->index();
    }
}
