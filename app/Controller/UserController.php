<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuthModel;
use App\Model\AuditLogModel;
use flight\Engine;
use flight\Session;

final class UserController
{
    private const CSRF_SESSION_KEY = 'user_role_csrf';
    private const FLASH_SESSION_KEY = 'user_role_flash';

    public function __construct(
        private Engine $app,
        private AuthModel $model,
        private Session $session,
        private ?AuditLogModel $audit = null,
    ) {}

    public function index(): void
    {
        $this->app->render('users/index', [
            'users' => $this->model->listUsers(),
            'roles' => $this->model->roles(),
            'csrf_token' => $this->csrfToken(),
            'flash' => $this->pullFlash(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function updateRole($id): void
    {
        $role = $this->requestString($this->app->request()->data->role ?? null);

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucun rôle n’a été modifié.');
        } elseif (!in_array($role, $this->model->roles(), true)) {
            $this->setFlash('error', 'Le rôle sélectionné est invalide.');
        } else {
            $user = $this->session->get('user');
            $actorId = is_array($user) && is_numeric($user['id'] ?? null) ? (int) $user['id'] : 0;
            $target = $this->model->findById((int) $id);
            $oldRole = is_array($target) ? (string) ($target['role'] ?? '') : '';
            $result = $this->model->updateRole((int) $id, $role, $actorId);

            if ($result === 'updated') {
                $this->logAudit($action = 'user_role_changed', 'user', (int) $id, 'Rôle: ' . $oldRole . ' -> ' . $role);
                $this->setFlash('success', 'Le rôle du compte a été modifié.');
            } elseif ($result === 'not_found') {
                $this->setFlash('error', 'Ce compte est introuvable.');
            } elseif ($result === 'self_demotion') {
                $this->setFlash('error', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
            } elseif ($result === 'last_admin') {
                $this->setFlash('error', 'Le dernier administrateur ne peut pas être rétrogradé.');
            } else {
                $this->setFlash('error', 'Le rôle sélectionné est invalide.');
            }
        }

        $this->app->redirect('/utilisateurs', 303);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get(self::CSRF_SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::CSRF_SESSION_KEY, $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $expected = $this->session->get(self::CSRF_SESSION_KEY);
        $submitted = $this->requestString($this->app->request()->data->csrf_token ?? null);

        return is_string($expected)
            && $expected !== ''
            && $submitted !== ''
            && hash_equals($expected, $submitted);
    }

    private function logAudit(string $action, ?string $entityType, ?int $entityId, ?string $details): void
    {
        if ($this->audit === null) {
            return;
        }
        $user = $this->session->get('user');
        $userId = is_array($user) && is_numeric($user['id'] ?? null) ? (int) $user['id'] : null;
        $email = is_array($user) && is_string($user['email'] ?? null) ? $user['email'] : null;
        $ip = $this->app->request()->ip ?? null;
        $this->audit->log($userId, $email, $action, $entityType, $entityId, $details, is_string($ip) ? $ip : null);
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set(self::FLASH_SESSION_KEY, [
            'type' => $type,
            'message' => $message,
        ]);
    }

    /** @return array{type: string, message: string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get(self::FLASH_SESSION_KEY);
        $this->session->delete(self::FLASH_SESSION_KEY);

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return [
            'type' => (string) $flash['type'],
            'message' => (string) $flash['message'],
        ];
    }
}
