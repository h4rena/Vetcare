<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProductController;
use App\Model\ProductModel;
use App\Utils\ListQuery;
use App\Utils\ProductImageUploader;
use flight\Engine;
use flight\net\Response;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class ProductControllerTest extends TestCase
{
    public function testIndexRendersProductList(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();

        $request = new Request();
        $request->query['q'] = 'cro';
        $request->query['sort'] = 'libelle';
        $request->query['dir'] = 'asc';
        $request->query['page'] = '1';
        $request->query['category'] = '3';

        $app->method('request')->willReturn($request);

        $result = [
            'items' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => 20,
            'pages' => 1,
            'q' => 'cro',
            'sort' => 'libelle',
            'dir' => 'asc',
            'category' => 3,
        ];
        $categories = [['id' => 3, 'libelle' => 'Aliment']];

        $model = $this->createMock(ProductModel::class);
        $model->expects($this->once())
            ->method('getProduct')
            ->with(
                $this->callback(static function (ListQuery $query): bool {
                    return $query->q === 'cro'
                        && $query->sort === 'libelle'
                        && $query->dir === 'asc'
                        && $query->page === 1
                        && $query->int('category') === 3;
                }),
                3
            )
            ->willReturn($result);
        $model->expects($this->once())
            ->method('categories')
            ->willReturn($categories);

        $app->expects($this->once())
            ->method('render')
            ->with('products/index', $this->callback(static function (array $data) use ($categories): bool {
                return $data['q'] === 'cro'
                    && $data['category'] === 3
                    && $data['categories'] === $categories;
            }));

        $controller = new ProductController($app, $model, $this->createSession(), new ProductImageUploader());
        $controller->index();
    }

    public function testShowRendersProductDetails(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $product = ['id' => 4, 'libelle' => 'Croquettes', 'categorie' => 'Aliment'];

        $model = $this->createMock(ProductModel::class);
        $model->expects($this->once())->method('detail')->with(4)->willReturn($product);
        $app->expects($this->once())
            ->method('render')
            ->with('products/show', $this->callback(static function (array $data) use ($product): bool {
                return $data['product'] === $product && is_string($data['csrf_token']);
            }));

        (new ProductController($app, $model, $this->createSession(), new ProductImageUploader()))->show('4');
    }

    public function testShowRendersNotFoundPageWhenProductDoesNotExist(): void
    {
        $response = $this->createMock(Response::class);
        $response->expects($this->once())->method('status')->with(404);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('render')->with('errors/404');

        $model = $this->createMock(ProductModel::class);
        $model->expects($this->once())->method('detail')->with(404)->willReturn(null);

        (new ProductController($app, $model, $this->createSession(), new ProductImageUploader()))->show('404');
    }

    public function testStoreCreatesProductWithoutAnImage(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new \flight\util\Collection([
            'csrf_token' => 'valid-token',
            'libelle' => 'Gamelle',
            'description' => 'Gamelle inox',
            'prix_unitaire' => '12000',
            'id_category' => '2',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/produits/6', 303);

        $model = $this->createMock(ProductModel::class);
        $model->expects($this->once())->method('categories')->willReturn([
            ['id' => 2, 'libelle' => 'Accessoires'],
        ]);
        $model->expects($this->once())->method('create')->with([
            'libelle' => 'Gamelle',
            'description' => 'Gamelle inox',
            'prix_unitaire' => 12000.0,
            'id_category' => 2,
            'image' => null,
        ])->willReturn(6);

        $session = $this->createSession();
        $session->set('product_create_csrf', 'valid-token');
        (new ProductController($app, $model, $session, new ProductImageUploader()))->store();
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'auto_commit' => false]);
    }
}
