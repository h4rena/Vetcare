<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\Engine;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

final class DeprecationMiddlewareTest extends TestCase
{
    public function testBeforeSetsDeprecationHeaders(): void
    {
        require_once __DIR__ . '/../../app/api/DeprecationMiddleware.php';

        $headers = [];
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->method('header')
            ->willReturnCallback(static function (string $name, ?string $value = null) use (&$headers, $response) {
                if ($value !== null) {
                    $headers[$name] = $value;
                }

                return $response;
            });

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response'])
            ->getMock();
        $app->method('response')->willReturn($response);

        $middleware = new \DeprecationMiddleware($app);
        $middleware->before([]);

        self::assertSame('true', $headers['Deprecation']);
        self::assertSame('Wed, 30 Jun 2027 23:59:59 GMT', $headers['Sunset']);
        self::assertSame('</api/v2>; rel="successor-version"', $headers['Link']);
    }
}
