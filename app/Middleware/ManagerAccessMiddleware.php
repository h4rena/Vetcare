<?php

declare(strict_types=1);

namespace App\Middleware;

final class ManagerAccessMiddleware extends RoleGuardMiddleware
{
    /** @return list<string> */
    protected function allowedRoles(): array
    {
        return ['gestionnaire', 'admin'];
    }
}
