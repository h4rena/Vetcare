<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CustomerController;
use App\Model\CustomerModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\net\Response;
use flight\net\Request;
use PHPUnit\Framework\TestCase;

final class CustomerControllerTest extends TestCase
{
    public function testIndexRendersCustomerList(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();

        $request = new Request();
        $request->query['q'] = 'dup';
        $request->query['sort'] = 'nom';
        $request->query['dir'] = 'asc';
        $request->query['page'] = '2';

        $app->method('request')->willReturn($request);

        $result = [
            'items' => [['id' => 1, 'nom' => 'Dupont', 'prenom' => 'Jean', 'num' => '1', 'adresse' => 'Rue A']],
            'total' => 1,
            'page' => 2,
            'perPage' => 10,
            'pages' => 1,
            'q' => 'dup',
            'sort' => 'nom',
            'dir' => 'asc',
        ];

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())
            ->method('paginate')
            ->with($this->callback(static function (ListQuery $query): bool {
                return $query->q === 'dup'
                    && $query->sort === 'nom'
                    && $query->dir === 'asc'
                    && $query->page === 2
                    && $query->perPage === 10;
            }))
            ->willReturn($result);

        $app->expects($this->once())
            ->method('render')
            ->with('customers/index', $result);

        $controller = new CustomerController($app, $model);
        $controller->index();
    }

    public function testShowRendersCustomerDetail(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
        $detail = [
            'customer' => ['id' => 3, 'nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A'],
            'animals' => [],
            'orders' => [],
        ];

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())
            ->method('detail')
            ->with(3)
            ->willReturn($detail);
        $app->expects($this->once())
            ->method('render')
            ->with('customers/show', $detail);

        (new CustomerController($app, $model))->show('3');
    }

    public function testShowReturnsNotFoundWhenCustomerDoesNotExist(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
        $response = new Response();

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())
            ->method('detail')
            ->with(999)
            ->willReturn(null);
        $app->method('response')->willReturn($response);
        $app->expects($this->once())
            ->method('render')
            ->with('errors/404');

        (new CustomerController($app, $model))->show('999');

        self::assertSame(404, $response->status());
    }
}
