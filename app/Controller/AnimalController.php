<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AnimalModel;
use App\Model\AuditLogModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\Session;

final class AnimalController
{
    private const CSRF_SESSION_KEY = 'animal_delete_csrf';
    private const FLASH_SESSION_KEY = 'animal_flash';

    public function __construct(
        private Engine $app,
        private AnimalModel $model,
        private Session $session,
        private ?AuditLogModel $audit = null,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            AnimalModel::allowedSorts(),
            'id',
            'desc'
        );
        $result = $this->model->getAnimals($query);
        $result['flash'] = $this->pullFlash();
        $result['csrf_token'] = $this->csrfToken();
        $user = $this->session->get('user');
        $role = is_array($user) ? ($user['role'] ?? null) : null;
        $result['can_manage'] = in_array($role, ['gestionnaire', 'admin'], true);
        $result['can_delete_permanently'] = $role === 'admin';

        $this->app->render('animals/index', $result);
    }

    /**
     * @param string|int $id
     */
    public function softDelete($id): void
    {
        $query = $this->deleteQuery();

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune suppression effectuée.');
        } elseif ($this->model->softDelete((int) $id)) {
            $this->logAudit('animal_soft_deleted', 'animal', (int) $id, "Suppression logique de l'animal");
            $this->setFlash('success', "L'animal a été supprimé. Ses propriétaires et ses consultations sont conservés.");
        } else {
            $this->setFlash('error', 'Cet animal est introuvable ou déjà supprimé.');
        }

        $this->app->redirect($this->listPath($query), 303);
    }

    /**
     * @param string|int $id
     */
    public function hardDelete($id): void
    {
        $query = $this->deleteQuery();

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune suppression effectuée.');
        } else {
            $result = $this->model->hardDelete((int) $id);
            if ($result === 'deleted') {
                $this->logAudit('animal_hard_deleted', 'animal', (int) $id, "Suppression définitive de l'animal");
                $this->setFlash('success', "L'animal a été supprimé définitivement.");
            } elseif ($result === 'has_relations') {
                $this->setFlash('error', 'Suppression définitive refusée : cet animal est lié à des propriétaires ou à des consultations.');
            } else {
                $this->setFlash('error', 'Cet animal est introuvable.');
            }
        }

        $this->app->redirect($this->listPath($query), 303);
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

    private function deleteQuery(): ListQuery
    {
        return ListQuery::fromRequest(
            $this->app->request()->data,
            AnimalModel::allowedSorts(),
            'id',
            'desc'
        );
    }

    private function listPath(ListQuery $query): string
    {
        $params = [];
        if ($query->q !== '') {
            $params['q'] = $query->q;
        }
        if ($query->sort !== 'id') {
            $params['sort'] = $query->sort;
        }
        if ($query->dir !== 'desc') {
            $params['dir'] = $query->dir;
        }
        if ($query->page > 1) {
            $params['page'] = $query->page;
        }

        $queryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return '/animaux' . ($queryString === '' ? '' : '?' . $queryString);
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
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
