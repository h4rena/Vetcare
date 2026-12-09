<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CustomerController;
use App\Model\CustomerModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\net\Response;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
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
            'perPage' => 20,
            'pages' => 1,
            'q' => 'dup',
            'sort' => 'nom',
            'dir' => 'asc',
        ];

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())
            ->method('getCustomers')
            ->with($this->callback(static function (ListQuery $query): bool {
                return $query->q === 'dup'
                    && $query->sort === 'nom'
                    && $query->dir === 'asc'
                    && $query->page === 2
                    && $query->perPage === 20;
            }))
            ->willReturn($result);

        $app->expects($this->once())
            ->method('render')
            ->with('customers/index', $this->callback(static function (array $data) use ($result): bool {
                return $data['items'] === $result['items']
                    && $data['q'] === $result['q']
                    && $data['sort'] === $result['sort']
                    && $data['dir'] === $result['dir']
                    && $data['page'] === $result['page']
                    && $data['can_manage'] === false
                    && $data['can_delete_permanently'] === false
                    && is_string($data['csrf_token']);
            }));

        $controller = new CustomerController($app, $model, $this->createSession());
        $controller->index();
    }

    public function testManagerCanManageCustomersButCannotDelete(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn(new Request());
        $model = $this->createMock(CustomerModel::class);
        $model->method('getCustomers')->willReturn([
            'items' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => 20,
            'pages' => 1,
            'q' => '',
            'sort' => 'id',
            'dir' => 'desc',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('customers/index', $this->callback(static function (array $data): bool {
                return $data['can_manage'] === true
                    && $data['can_delete'] === false
                    && $data['can_delete_permanently'] === false;
            }));

        (new CustomerController($app, $model, $this->createSession('gestionnaire')))->index();
    }

    public function testShowRendersCustomerDetail(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response', 'request'])
            ->getMock();

        $request = new Request();
        $request->query['q'] = 'mart';
        $request->query['sort'] = 'nom';
        $request->query['dir'] = 'asc';
        $request->query['page'] = '2';
        $app->method('request')->willReturn($request);

        $detail = [
            'customer' => ['id' => 3, 'nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A'],
            'animals' => [],
            'orders' => [],
            'flash' => null,
            'context' => [
                'q' => 'mart',
                'sort' => 'nom',
                'dir' => 'asc',
                'page' => 2,
            ],
            'list_url' => '/clients?q=mart&sort=nom&dir=asc&page=2',
        ];

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())
            ->method('detail')
            ->with(3)
            ->willReturn($detail);
        $app->expects($this->once())
            ->method('render')
            ->with('customers/show', $this->callback(static function (array $data) use ($detail): bool {
                return $data['customer'] === $detail['customer']
                    && $data['animals'] === $detail['animals']
                    && $data['orders'] === $detail['orders']
                    && $data['can_manage'] === false;
            }));

        (new CustomerController($app, $model, $this->createSession()))->show('3');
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

        (new CustomerController($app, $model, $this->createSession()))->show('999');

        self::assertSame(404, $response->status());
    }

    public function testStoreRendersValidationErrorsWithoutCreatingCustomer(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'response'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'nom' => '',
        ]);
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn(new Response());

        $session = $this->createSession();
        $session->set('customer_form_csrf', 'valid-token');
        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->never())->method('create');
        $app->expects($this->once())
            ->method('render')
            ->with('customers/form', $this->callback(static function (array $data): bool {
                return isset($data['errors']['nom'])
                    && $data['customer']['nom'] === ''
                    && $data['action'] === '/clients';
            }));

        (new CustomerController($app, $model, $session))->store();
    }

    public function testStoreCreatesCustomerThenRedirectsWithSeeOther(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '0123',
            'adresse' => 'Rue A',
        ]);
        $app->method('request')->willReturn($request);

        $session = $this->createSession();
        $session->set('customer_form_csrf', 'valid-token');
        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())
            ->method('create')
            ->with(['nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A'])
            ->willReturn(8);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/clients/8', 303);

        (new CustomerController($app, $model, $session))->store();
    }

    public function testStoreKeepsTheListContextAfterCreation(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '0123',
            'adresse' => 'Rue A',
            'q' => 'mart',
            'sort' => 'nom',
            'dir' => 'asc',
            'page' => '2',
        ]);
        $app->method('request')->willReturn($request);

        $session = $this->createSession();
        $session->set('customer_form_csrf', 'valid-token');
        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())->method('create')->willReturn(8);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/clients/8?q=mart&sort=nom&dir=asc&page=2', 303);

        (new CustomerController($app, $model, $session))->store();
    }

    private function createSession(?string $role = null): Session
    {
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        if ($role !== null) {
            $session->set('user', ['id' => 1, 'role' => $role]);
        }

        return $session;
    }
}
