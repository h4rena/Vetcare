<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ApiVersionsController;
use flight\Engine;
use PHPUnit\Framework\TestCase;

final class ApiVersionsControllerTest extends TestCase
{
    public function testIndexListsBothVersionsWithTheirState(): void
    {
        /** @var array<string, mixed>|null $payload */
        $payload = null;

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->method('json')->willReturnCallback(static function (array $data) use (&$payload): void {
            $payload = $data;
        });

        (new ApiVersionsController($app))->index();

        self::assertNotNull($payload);
        $versions = $payload['versions'] ?? null;
        self::assertIsArray($versions);
        self::assertSame([
            [
                'version' => 'v1',
                'etat' => 'dépréciée',
                'url' => '/api/v1',
                'documentation' => '/docs/api',
                'sunset' => 'Wed, 30 Jun 2027 23:59:59 GMT',
            ],
            [
                'version' => 'v2',
                'etat' => 'stable',
                'url' => '/api/v2',
                'documentation' => '/docs/api',
            ],
        ], $versions);
    }
}
