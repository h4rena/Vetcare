<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AnimalController;
use App\Model\AnimalModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class AnimalControllerTest extends TestCase
{
    public function testIndexRendersOwnersAndManagerActionsForManager(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $request = new Request();
        $request->query['q'] = 'Milo';
        $app->method('request')->willReturn($request);

        $result = [
            'items' => [[
                'id' => 3,
                'nom' => 'Milo',
                'owners' => [['id' => 1, 'nom' => 'Martin', 'prenom' => 'Lea', 'deleted' => false]],
            ]],
            'total' => 1,
            'page' => 1,
            'perPage' => 20,
            'pages' => 1,
            'q' => 'Milo',
            'sort' => 'id',
            'dir' => 'desc',
        ];
        $model = $this->createMock(AnimalModel::class);
        $model->expects($this->once())
            ->method('getAnimals')
            ->with($this->callback(static fn (ListQuery $query): bool => $query->q === 'Milo'))
            ->willReturn($result);

        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('user', ['id' => 4, 'role' => 'gestionnaire']);
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                return $data['items'][0]['owners'][0]['nom'] === 'Martin'
                    && $data['can_manage'] === true
                    && $data['can_delete_permanently'] === false
                    && is_string($data['csrf_token']);
            }));

        (new AnimalController($app, $model, $session))->index();
    }

    public function testSoftDeleteRejectsInvalidCsrfToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'wrong']);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/animaux', 303);

        $model = $this->createMock(AnimalModel::class);
        $model->expects($this->never())->method('softDelete');
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('animal_delete_csrf', 'expected');

        (new AnimalController($app, $model, $session))->softDelete('3');

        self::assertSame('error', $session->get('animal_flash')['type']);
    }
}
