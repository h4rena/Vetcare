<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\ApiVersionMiddleware;
use flight\Engine;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

final class ApiVersionMiddlewareTest extends TestCase
{
    public function testBeforeSetsCurrentApiVersionHeader(): void
    {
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

        (new ApiVersionMiddleware($app))->before([]);

        self::assertSame('2', $headers['X-API-Version']);
    }
}
