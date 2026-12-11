<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use App\Model\TrashModel;
use flight\Engine;
use flight\Session;

final class TrashController
{
    private const CSRF_KEY = 'trash_csrf';

    public function __construct(
        private Engine $app,
        private TrashModel $model,
        private Session $session,
        private AuditLogModel $audit,
    ) {}

    public function index(): void
    {
        $type = $this->requestString($this->app->request()->query['type'] ?? null);
        $this->app->render('trash/index', [
            'items' => $this->model->items($type),
            'type' => $type,
            'csrf_token' => $this->csrfToken(),
            'flash' => $this->pullFlash(),
        ]);
    }

    /**
     * @param string $type
     * @param string|int $id
     */
    public function restore($type, $id): void
    {
        $entityType = $this->requestString($type);
        $entityId = (int) $id;
        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune restauration effectuée.');
        } elseif ($this->model->restore($entityType, $entityId)) {
            $this->audit('trash_item_restored', $entityType, $entityId, 'Élément restauré depuis la corbeille.');
            $this->setFlash('success', 'L’élément a été restauré.');
        } else {
            $this->setFlash('error', 'Cet élément est introuvable ou déjà restauré.');
        }
        $this->app->redirect('/corbeille');
    }

    /**
     * @param string $type
     * @param string|int $id
     */
    public function hardDelete($type, $id): void
    {
        $entityType = $this->requestString($type);
        $entityId = (int) $id;
        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune suppression effectuée.');
        } else {
            $result = $this->model->hardDelete($entityType, $entityId);
            if ($result === 'deleted') {
                $this->audit('trash_item_permanently_deleted', $entityType, $entityId, 'Élément supprimé définitivement.');
                $this->setFlash('success', 'L’élément a été supprimé définitivement.');
            } elseif ($result === 'has_relations') {
                $this->setFlash('error', 'Impossible de supprimer définitivement cet élément : des données liées sont conservées.');
            } else {
                $this->setFlash('error', 'Cet élément est introuvable ou déjà supprimé.');
            }
        }
        $this->app->redirect('/corbeille');
    }

    private function audit(string $action, string $type, int $id, string $details): void
    {
        $user = $this->session->get('user');
        $userId = is_array($user) && is_numeric($user['id'] ?? null) ? (int) $user['id'] : null;
        $email = is_array($user) && is_string($user['email'] ?? null) ? $user['email'] : null;
        $ip = $this->app->request()->ip ?? null;
        $this->audit->log($userId, $email, $action, $type, $id, $details, is_string($ip) ? $ip : null);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get(self::CSRF_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::CSRF_KEY, $token);
        }
        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $expected = $this->session->get(self::CSRF_KEY);
        $submitted = $this->requestString($this->app->request()->data->csrf_token ?? null);
        return is_string($expected) && $expected !== '' && $submitted !== '' && hash_equals($expected, $submitted);
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** @return array{type: string, message: string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get('trash_flash');
        $this->session->delete('trash_flash');
        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }
        return ['type' => (string) $flash['type'], 'message' => (string) $flash['message']];
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('trash_flash', ['type' => $type, 'message' => $message]);
    }
}
