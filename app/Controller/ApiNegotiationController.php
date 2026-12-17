<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\ApiVersionNegotiator;
use flight\Engine;

// The versioned API controllers predate the App\Controller namespace; they are
// reused here so both URL-versioning and Accept-negotiation share one business layer.
require_once dirname(__DIR__) . '/api/v1/CommandeControllerV1.php';
require_once dirname(__DIR__) . '/api/v2/CommandeControllerV2.php';
require_once dirname(__DIR__) . '/api/DeprecationMiddleware.php';
require_once dirname(__DIR__) . '/api/Reponse.php';

/**
 * Unversioned /api/commandes endpoints: the version is chosen from Accept.
 * Explicit /api/v1 and /api/v2 URLs keep working and take precedence.
 */
final class ApiNegotiationController
{
    /** @var Engine */
    private $app;

    /** @var ApiVersionNegotiator */
    private $negotiator;

    public function __construct(Engine $app, ApiVersionNegotiator $negotiator)
    {
        $this->app = $app;
        $this->negotiator = $negotiator;
    }

    public function lister(): void
    {
        $version = $this->resolveVersion();
        if ($version === null) {
            return;
        }
        $this->applyDeprecation($version);

        if ($version === 'v1') {
            \CommandeControllerV1::lister();
            return;
        }
        \CommandeControllerV2::lister();
    }

    public function lire(string $id): void
    {
        $version = $this->resolveVersion();
        if ($version === null) {
            return;
        }
        $this->applyDeprecation($version);

        if ($version === 'v1') {
            \CommandeControllerV1::lire($id);
            return;
        }
        \CommandeControllerV2::lire($id);
    }

    public function creer(): void
    {
        $version = $this->resolveVersion();
        if ($version === null) {
            return;
        }
        $this->applyDeprecation($version);

        if ($version === 'v1') {
            \CommandeControllerV1::creer();
            return;
        }
        \CommandeControllerV2::creer();
    }

    public function modifier(string $id): void
    {
        $version = $this->resolveVersion();
        if ($version === null) {
            return;
        }
        $this->applyDeprecation($version);

        if ($version === 'v1') {
            \CommandeControllerV1::modifier($id);
            return;
        }
        \CommandeControllerV2::modifier($id);
    }

    public function supprimer(string $id): void
    {
        $version = $this->resolveVersion();
        if ($version === null) {
            return;
        }
        $this->applyDeprecation($version);

        if ($version === 'v1') {
            \CommandeControllerV1::supprimer($id);
            return;
        }
        \CommandeControllerV2::supprimer($id);
    }

    private function resolveVersion(): ?string
    {
        $accept = (string) $this->app->request()->header('Accept');
        $version = $this->negotiator->resolve($accept);

        if ($version === null) {
            $this->app->json([
                'erreur' => [
                    'code' => 'NOT_ACCEPTABLE',
                    'message' => 'Accept non pris en charge : utilisez application/vnd.vetcare.v1+json ou application/vnd.vetcare.v2+json.',
                    'champs' => (object) [],
                ],
            ], 406);
        }

        return $version;
    }

    private function applyDeprecation(string $version): void
    {
        if ($version === 'v1') {
            (new \DeprecationMiddleware($this->app))->before([]);
        }
    }
}
