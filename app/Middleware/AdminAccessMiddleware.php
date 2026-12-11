<?php

declare(strict_types=1);

namespace App\Middleware;

final class AdminAccessMiddleware extends RoleGuardMiddleware
{
    /** @return list<string> */
    protected function allowedRoles(): array
    {
        return ['admin'];
    }
}
