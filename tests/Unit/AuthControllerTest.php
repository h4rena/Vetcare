<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\AuthModel;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class AuthControllerTest extends TestCase
{
    public function testConnexionRendersTwigWithFlashAndDeconnecteFlag(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();

        $request = new Request();
        $request->query['deconnecte'] = '1';

        $app->expects($this->once())
            ->method('request')
            ->willReturn($request);

        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/connexion',
                $this->callback(static function (array $data): bool {
                    return isset($data['flash'], $data['deconnecte'])
                        && $data['flash']['type'] === 'success'
                        && $data['flash']['message'] === 'ok'
                        && $data['deconnecte'] === true;
                })
            );

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('get')->with('flash')->willReturn([
            'type' => 'success',
            'message' => 'ok',
        ]);
        $session->expects($this->once())->method('delete')->with('flash');

        $model = $this->createMock(AuthModel::class);

        $controller = new AuthController($app, $model, $session);
        $controller->connexion();
    }

    public function testReinitialiserRedirectsWhenTokenIsInvalid(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/mot-de-passe-oublie');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())
            ->method('set')
            ->with('flash', $this->callback(static function (array $flash): bool {
                return $flash['type'] === 'error'
                    && str_contains($flash['message'], 'invalide');
            }));

        $model = $this->createMock(AuthModel::class);
        $model->expects($this->once())
            ->method('findPasswordReset')
            ->with('bad-token')
            ->willReturn(null);

        $controller = new AuthController($app, $model, $session);
        $controller->reinitialiser('bad-token');
    }
}
