<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

/**
 * GET /docs/api — Swagger UI fed by /openapi.yaml.
 *
 * Swagger UI is served from a CDN, so this page narrows the CSP to that single
 * trusted origin. The global SecurityHeadersMiddleware policy is untouched.
 */
final class ApiDocsController
{
    private const CDN = 'https://cdn.jsdelivr.net';

    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $nonce = (string) $this->app->get('csp_nonce');
        $csp = "default-src 'self'; "
            . "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic'; "
            . "style-src 'self' 'nonce-{$nonce}' 'unsafe-inline' " . self::CDN . '; '
            . "font-src 'self' " . self::CDN . ' data:; '
            . "img-src 'self' " . self::CDN . ' data:; '
            . "connect-src 'self';";

        $this->app->response()->header('Content-Security-Policy', $csp);
        $this->app->render('docs/api');
    }
}
