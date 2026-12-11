<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\UserController;
use App\Model\AuthModel;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class UserControllerTest extends TestCase
{
    public function testRoleChangeRequiresCsrfToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['role' => 'gestionnaire']);
        $app->method('request')->willReturn($request);

        $model = $this->createMock(AuthModel::class);
        $model->expects($this->never())->method('updateRole');
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('user', ['id' => 1, 'role' => 'admin']);
        $app->expects($this->once())->method('redirect')->with('/utilisateurs', 303);

        (new UserController($app, $model, $session))->updateRole('2');
        self::assertSame('Le formulaire a expiré. Aucun rôle n’a été modifié.', $session->get('user_role_flash')['message']);
    }

    public function testRoleChangePassesAllowedRoleAndActorToModel(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'role' => 'gestionnaire',
        ]);
        $app->method('request')->willReturn($request);

        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('user', ['id' => 1, 'role' => 'admin']);
        $session->set('user_role_csrf', 'valid-token');
        $model = $this->createMock(AuthModel::class);
        $model->expects($this->once())->method('roles')->willReturn(['utilisateur', 'gestionnaire', 'admin']);
        $model->expects($this->once())
            ->method('updateRole')
            ->with(2, 'gestionnaire', 1)
            ->willReturn('updated');
        $app->expects($this->once())->method('redirect')->with('/utilisateurs', 303);

        (new UserController($app, $model, $session))->updateRole('2');
        self::assertSame('Le rôle du compte a été modifié.', $session->get('user_role_flash')['message']);
    }
}
