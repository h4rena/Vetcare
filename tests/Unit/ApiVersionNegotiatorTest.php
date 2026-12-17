<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\ApiVersionNegotiator;
use PHPUnit\Framework\TestCase;

final class ApiVersionNegotiatorTest extends TestCase
{
    /**
     * @dataProvider acceptProvider
     */
    public function testResolve(string $accept, ?string $expected): void
    {
        self::assertSame($expected, (new ApiVersionNegotiator())->resolve($accept));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public function acceptProvider(): array
    {
        return [
            'empty header defaults to v2' => ['', 'v2'],
            'any media type defaults to v2' => ['*/*', 'v2'],
            'plain json defaults to v2' => ['application/json', 'v2'],
            'q values with json fallback' => ['application/json;q=0.9, */*;q=0.1', 'v2'],
            'v1 vendor type' => ['application/vnd.vetcare.v1+json', 'v1'],
            'v2 vendor type' => ['application/vnd.vetcare.v2+json', 'v2'],
            'other vendor prefix' => ['application/vnd.monapp.v1+json', 'v1'],
            'vendor type with charset' => ['application/vnd.vetcare.v2+json; charset=utf-8', 'v2'],
            'vendor type after html' => ['text/html,application/vnd.vetcare.v1+json;q=0.9', 'v1'],
            'unknown vendor version' => ['application/vnd.vetcare.v9+json', null],
            'unsupported media type' => ['text/html', null],
        ];
    }
}
