<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminAccessMiddleware;
use App\Middleware\ListAccessMiddleware;
use App\Middleware\ManagerAccessMiddleware;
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

        return new $middlewareClass($app, $session, $twig);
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
