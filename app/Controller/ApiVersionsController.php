<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

/**
 * GET /api — catalogue of the available API versions and their state.
 */
final class ApiVersionsController
{
    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $this->app->json([
            'versions' => [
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
            ],
        ]);
    }
}
