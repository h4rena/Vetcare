<?php

declare(strict_types=1);

namespace App\Middleware;

final class ListAccessMiddleware extends RoleGuardMiddleware
{
    /** @return list<string> */
    protected function allowedRoles(): array
    {
        return ['utilisateur', 'gestionnaire', 'admin'];
    }
}
