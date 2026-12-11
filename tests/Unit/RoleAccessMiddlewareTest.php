<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminAccessMiddleware;
use App\Middleware\ListAccessMiddleware;
use App\Middleware\ManagerAccessMiddleware;
use App\Model\AuthModel;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;
use Twig\Environment;

final class RoleAccessMiddlewareTest extends TestCase
{
    public function testListsAreRestrictedToUserManagerAndAdmin(): void
    {
        $this->assertAllowed(ListAccessMiddleware::class, 'utilisateur');
        $this->assertAllowed(ListAccessMiddleware::class, 'gestionnaire');
        $this->assertAllowed(ListAccessMiddleware::class, 'admin');
        $this->assertForbidden(ListAccessMiddleware::class, 'visiteur');
        $this->assertForbidden(ListAccessMiddleware::class, null);
    }

    public function testUnverifiedEmailIsRedirectedToProfile(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'halt'])
            ->getMock();
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('user', ['id' => 1, 'role' => 'admin']);
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/profil', 303);
        $app->expects($this->once())->method('halt')->with(303, '');

        $authModel = $this->createMock(AuthModel::class);
        $authModel->expects($this->once())->method('findById')->with(1)->willReturn([
            'id' => 1, 'role' => 'admin', 'email' => 'a@example.test', 'nom' => 'A', 'role_id' => 1, 'email_verified_at' => null,
        ]);
        $authModel->method('isEmailVerified')->willReturn(false);

        $middleware = new AdminAccessMiddleware($app, $session, $twig, $authModel);
        $middleware->before([]);
    }

    public function testCustomerAndOrderAccessIsRestrictedToManagerAndAdmin(): void
    {
        $this->assertForbidden(ManagerAccessMiddleware::class, 'utilisateur');
        $this->assertAllowed(ManagerAccessMiddleware::class, 'gestionnaire');
        $this->assertAllowed(ManagerAccessMiddleware::class, 'admin');
    }

    public function testLogicalDeletionRequiresManagerOrAdmin(): void
    {
        $this->assertForbidden(ManagerAccessMiddleware::class, 'utilisateur');
        $this->assertAllowed(ManagerAccessMiddleware::class, 'gestionnaire');
        $this->assertAllowed(ManagerAccessMiddleware::class, 'admin');
    }

    public function testPermanentDeletionRequiresAdmin(): void
    {
        $this->assertForbidden(AdminAccessMiddleware::class, 'gestionnaire');
        $this->assertAllowed(AdminAccessMiddleware::class, 'admin');
    }

    public function testRoleChangesTakeEffectForAnExistingSession(): void
    {
        $app = $this->app();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->stringContains('Erreur 403'));
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn(['id' => 1, 'role' => 'admin']);
        $authModel = $this->createMock(AuthModel::class);
        $authModel->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn(['id' => 1, 'role' => 'utilisateur', 'email' => 'u@example.test', 'nom' => 'U', 'role_id' => 2, 'email_verified_at' => '2026-12-11 00:00:00']);
        $authModel->method('isEmailVerified')->willReturn(true);
        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../app/views'));

        (new AdminAccessMiddleware($app, $session, $twig, $authModel))->before([]);
    }

    /**
     * @param class-string<ListAccessMiddleware|ManagerAccessMiddleware|AdminAccessMiddleware> $middlewareClass
     */
    private function assertAllowed(string $middlewareClass, string $role): void
    {
        $app = $this->app();
        $app->expects($this->never())->method('halt');

        $this->middleware($middlewareClass, $role, $app)->before([]);
    }

    /**
     * @param class-string<ListAccessMiddleware|ManagerAccessMiddleware|AdminAccessMiddleware> $middlewareClass
     */
    private function assertForbidden(string $middlewareClass, ?string $role): void
    {
        $app = $this->app();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->stringContains('Erreur 403'));

        $this->middleware($middlewareClass, $role, $app)->before([]);
    }

    /**
     * @param class-string<ListAccessMiddleware|ManagerAccessMiddleware|AdminAccessMiddleware> $middlewareClass
     */
    private function middleware(
        string $middlewareClass,
        ?string $role,
        Engine $app
    ): ListAccessMiddleware|ManagerAccessMiddleware|AdminAccessMiddleware
    {
        $session = $this->createMock(Session::class);
        $session->method('get')->with('user')->willReturn(
            $role === null ? null : ['id' => 1, 'role' => $role]
        );
        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../app/views'));

        $authModel = $this->createMock(AuthModel::class);
        if ($role !== null) {
            $authModel->expects($this->once())
                ->method('findById')
                ->with(1)
                ->willReturn(['id' => 1, 'role' => $role, 'email' => 'u@example.test', 'nom' => 'U', 'role_id' => 1, 'email_verified_at' => '2026-12-11 00:00:00']);
            $authModel->method('isEmailVerified')->willReturn(true);
        } else {
            $authModel->expects($this->never())->method('findById');
        }

        return new $middlewareClass($app, $session, $twig, $authModel);
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function app(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
    }
}
