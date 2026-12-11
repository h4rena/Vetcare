<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CartController;
use App\Model\OrderModel;
use App\Model\ProductModel;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class CartControllerTest extends TestCase
{
    public function testAddRequiresCsrfAndStoresTheRequestedQuantity(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'valid-token', 'quantity' => '2']);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/panier', 303);

        $products = $this->createMock(ProductModel::class);
        $products->expects($this->once())->method('detail')->with(5)->willReturn(['id' => 5]);
        $session = $this->createSession();
        $session->set(CartController::CSRF_SESSION_KEY, 'valid-token');

        (new CartController($app, $products, $this->createMock(OrderModel::class), $session))->add('5');

        self::assertSame([5 => 2], $session->get('cart_items'));
    }

    public function testAddRejectsInvalidCsrfWithoutLookingUpTheProduct(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'wrong-token', 'quantity' => '1']);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/panier', 303);

        $products = $this->createMock(ProductModel::class);
        $products->expects($this->never())->method('detail');
        $session = $this->createSession();
        $session->set(CartController::CSRF_SESSION_KEY, 'expected-token');

        (new CartController($app, $products, $this->createMock(OrderModel::class), $session))->add('5');

        self::assertNull($session->get('cart_items'));
    }

    public function testCheckoutUsesSavedCustomerDetailsForSignedInUser(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $products = $this->createMock(ProductModel::class);
        $products->expects($this->once())->method('cartItems')->with([4 => 2])->willReturn([
            ['id' => 4, 'quantity' => 2, 'subtotal' => 24000.0],
        ]);
        $orders = $this->createMock(OrderModel::class);
        $orders->expects($this->once())->method('customerForUser')->with(9)->willReturn([
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '0123456789',
            'adresse' => 'Rue des Fleurs',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('cart/checkout', $this->callback(static function (array $data): bool {
                return $data['is_authenticated'] === true
                    && $data['values'] === [
                        'nom' => 'Lea Martin',
                        'prenom' => 'Lea',
                        'num' => '0123456789',
                        'adresse' => 'Rue des Fleurs',
                        'email' => 'lea@example.com',
                    ]
                    && $data['total'] === 24000.0
                    && is_string($data['csrf_token']);
            }));

        $session = $this->createSession();
        $session->set('cart_items', [4 => 2]);
        $session->set('user', ['id' => 9, 'nom' => 'Lea Martin', 'email' => 'lea@example.com']);

        (new CartController($app, $products, $orders, $session))->checkout();
    }

    public function testCheckoutCreatesGuestOrderAndClearsCart(): void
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
            'num' => '0123456789',
            'adresse' => 'Rue des Fleurs',
            'email' => 'lea@example.com',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/panier/confirmation', 303);

        $products = $this->createMock(ProductModel::class);
        $products->expects($this->never())->method('cartItems');
        $orders = $this->createMock(OrderModel::class);
        $orders->expects($this->once())
            ->method('createCheckoutOrder')
            ->with(null, [
                'nom' => 'Martin',
                'prenom' => 'Lea',
                'num' => '0123456789',
                'adresse' => 'Rue des Fleurs',
                'email' => 'lea@example.com',
            ], [4 => 2])
            ->willReturn(27);

        $session = $this->createSession();
        $session->set(CartController::CSRF_SESSION_KEY, 'valid-token');
        $session->set('cart_items', [4 => 2]);
        (new CartController($app, $products, $orders, $session))->submitCheckout();

        self::assertNull($session->get('cart_items'));
        self::assertSame(['order_id' => 27, 'nom' => 'Martin'], $session->get('cart_flash'));
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'auto_commit' => false]);
    }
}
