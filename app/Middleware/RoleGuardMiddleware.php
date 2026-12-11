<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Model\AuthModel;
use flight\Session;
use flight\Engine;
use Twig\Environment;

abstract class RoleGuardMiddleware
{
    public function __construct(
        private Engine $app,
        private Session $session,
        private Environment $twig,
        private AuthModel $authModel
    ) {}

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $user = $this->session->get('user');
        $userId = is_array($user) && is_numeric($user['id'] ?? null) ? (int) $user['id'] : 0;
        $freshUser = $userId > 0 ? $this->authModel->findById($userId) : null;
        $role = is_array($freshUser) ? ($freshUser['role'] ?? null) : null;

        if (!is_array($freshUser) || !is_string($role) || !in_array($role, $this->allowedRoles(), true)) {
            $this->app->halt(403, $this->twig->render('errors/403.twig'));
            return;
        }

        if (!$this->authModel->isEmailVerified($freshUser)) {
            $this->session->set('user', [
                'id' => $freshUser['id'],
                'nom' => $freshUser['nom'],
                'email' => $freshUser['email'],
                'role_id' => $freshUser['role_id'],
                'role' => $role,
                'email_verified_at' => $freshUser['email_verified_at'] ?? null,
            ]);
            $this->session->set('flash', [
                'type' => 'warning',
                'message' => "Veuillez vérifier votre adresse e-mail pour accéder à cette fonctionnalité.",
            ]);
            $this->app->redirect('/profil', 303);
            $this->app->halt(303, '');
        }
    }

    /** @return list<string> */
    abstract protected function allowedRoles(): array;
}
