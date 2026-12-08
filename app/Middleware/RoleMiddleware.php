<?php

namespace App\Middleware;

use Flight;

class RoleMiddleware
{
    public function __construct(
        private string $roleRequis
    ) {
    }

    public function before(array $params = []): bool
    {
        $utilisateur = $_SESSION['utilisateur'] ?? null;

        if ($utilisateur === null) {
            Flight::redirect('/connexion');
            return false;
        }

        if ($utilisateur['role'] !== $this->roleRequis) {
            Flight::halt(403, 'Accès refusé : rôle insuffisant.');
            return false;
        }

        return true;
    }
}
?>