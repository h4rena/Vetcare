<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Model\OrderModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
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
                    && $data['can_delete'] === false
                    && is_string($data['csrf_token']);
            }));

        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $controller = new OrderController($app, $model, $session);
        $controller->index();
    }

    public function testStoreCreatesOrderWithValidCsrfAndRedirects(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'customer_id' => '4',
            'product_id' => '8',
            'quantity' => '2',
            'date_commande' => '2026-12-09',
        ]);
        $app->method('request')->willReturn($request);

        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('order_form_csrf', 'valid-token');
        $model = $this->createMock(OrderModel::class);
        $model->expects($this->once())->method('availableCustomers')->willReturn([
            ['id' => 4, 'nom' => 'Martin', 'prenom' => 'Lea'],
        ]);
        $model->expects($this->once())->method('availableProducts')->willReturn([
            ['id' => 8, 'libelle' => 'Croquettes', 'prix_unitaire' => 12000.0],
        ]);
        $model->expects($this->once())
            ->method('createOrder')
            ->with(4, '2026-12-09', 8, 2, null, null)
            ->willReturn(15);
        $app->expects($this->once())->method('redirect')->with('/commandes/15', 303);

        (new OrderController($app, $model, $session))->store();
    }

    public function testCreateRendersOptionsAndFormToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $model = $this->createMock(OrderModel::class);
        $model->method('availableCustomers')->willReturn([
            ['id' => 4, 'nom' => 'Martin', 'prenom' => 'Lea'],
        ]);
        $model->method('availableProducts')->willReturn([
            ['id' => 8, 'libelle' => 'Croquettes', 'prix_unitaire' => 12000.0],
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('orders/form', $this->callback(static function (array $data): bool {
                return count($data['customers']) === 1
                    && count($data['products']) === 1
                    && is_string($data['csrf_token'])
                    && $data['values']['quantity'] === '1';
            }));

        (new OrderController(
            $app,
            $model,
            new Session(['test_mode' => true, 'auto_commit' => false])
        ))->create();
    }

    public function testAdminSeesOrderDeletionControls(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn(new Request());
        $model = $this->createMock(OrderModel::class);
        $model->method('getOrders')->willReturn([
            'items' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => 20,
            'pages' => 1,
            'q' => '',
            'sort' => 'id',
            'dir' => 'desc',
            'status' => '',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('orders/index', $this->callback(static function (array $data): bool {
                return $data['can_delete'] === true;
            }));
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('user', ['id' => 1, 'role' => 'admin']);

        (new OrderController($app, $model, $session))->index();
    }
}
