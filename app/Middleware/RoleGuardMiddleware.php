<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Session;
use flight\Engine;
use Twig\Environment;

abstract class RoleGuardMiddleware
{
    public function __construct(
        private Engine $app,
        private Session $session,
        private Environment $twig
    ) {}

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $user = $this->session->get('user');
        $role = is_array($user) ? ($user['role'] ?? null) : null;

        if (!is_string($role) || !in_array($role, $this->allowedRoles(), true)) {
            $this->app->halt(403, $this->twig->render('errors/403.twig'));
        }
    }

    /** @return list<string> */
    abstract protected function allowedRoles(): array;
}
