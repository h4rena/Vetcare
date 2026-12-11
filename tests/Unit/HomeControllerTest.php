<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HomeController;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersWelcomeViaEngine(): void
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('index', ['flash' => null]);

        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $controller = new HomeController($app, $session);
        $controller->index();
    }

    public function testIndexRedirectsAnAdminToTheDashboard(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'render'])
            ->getMock();

        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('user', ['id' => 1, 'role' => 'admin']);

        $app->expects($this->once())->method('redirect')->with('/dashboard');
        $app->expects($this->never())->method('render');

        (new HomeController($app, $session))->index();
    }

    public function testIndexPassesAndConsumesFlashMessage(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('flash', ['type' => 'success', 'message' => 'Connexion réussie.']);

        $app->expects($this->once())
            ->method('render')
            ->with('index', [
                'flash' => ['type' => 'success', 'message' => 'Connexion réussie.'],
            ]);

        (new HomeController($app, $session))->index();

        self::assertNull($session->get('flash'));
    }
}
