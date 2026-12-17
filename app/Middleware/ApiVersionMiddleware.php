<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

/**
 * Advertises the current API version on every HTTP response, including
 * versioned endpoints, web pages, 404 and 500 responses.
 */
final class ApiVersionMiddleware
{
    public const CURRENT_VERSION = '2';

    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $this->app->response()->header('X-API-Version', self::CURRENT_VERSION);
    }
}
