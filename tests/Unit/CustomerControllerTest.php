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
            'perPage' => 10,
            'pages' => 1,
            'q' => 'dup',
            'sort' => 'nom',
            'dir' => 'asc',
            'flash' => null,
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

        $controller = new CustomerController($app, $model, $this->createSession());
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
            'flash' => null,
        ];

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())
            ->method('detail')
            ->with(3)
            ->willReturn($detail);
        $app->expects($this->once())
            ->method('render')
            ->with('customers/show', $detail);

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

    public function testConfirmDeleteRendersConfirmationWithCsrfToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $customer = ['id' => 3, 'nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A'];
        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())->method('findById')->with(3)->willReturn($customer);
        $app->expects($this->once())
            ->method('render')
            ->with('customers/delete', $this->callback(static function (array $data) use ($customer): bool {
                return $data['customer'] === $customer && $data['csrf_token'] !== '';
            }));

        (new CustomerController($app, $model, $this->createSession()))->confirmDelete('3');
    }

    public function testDeletePreservesLinkedCustomerAndRedirectsBack(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'valid-token']);
        $app->method('request')->willReturn($request);
        $session = $this->createSession();
        $session->set('customer_form_csrf', 'valid-token');

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())->method('findById')->with(3)->willReturn(['id' => 3]);
        $model->expects($this->once())->method('deleteIfUnlinked')->with(3)->willReturn(false);
        $app->expects($this->once())->method('redirect')->with('/clients/3', 303);

        (new CustomerController($app, $model, $session))->delete('3');
    }

    public function testDeleteRejectsRequestWithoutValidCsrfToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn(new Request());

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())->method('findById')->with(3)->willReturn(['id' => 3]);
        $model->expects($this->never())->method('deleteIfUnlinked');
        $app->expects($this->once())->method('redirect')->with('/clients/3', 303);

        (new CustomerController($app, $model, $this->createSession()))->delete('3');
    }

    public function testDeleteRedirectsToListAfterDeletingUnlinkedCustomer(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'valid-token']);
        $app->method('request')->willReturn($request);
        $session = $this->createSession();
        $session->set('customer_form_csrf', 'valid-token');

        $model = $this->createMock(CustomerModel::class);
        $model->expects($this->once())->method('findById')->with(3)->willReturn(['id' => 3]);
        $model->expects($this->once())->method('deleteIfUnlinked')->with(3)->willReturn(true);
        $app->expects($this->once())->method('redirect')->with('/clients', 303);

        (new CustomerController($app, $model, $session))->delete('3');
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'auto_commit' => false]);
    }
}
