<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\OrderModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\Session;

class OrderController
{
    private const CSRF_SESSION_KEY = 'order_delete_csrf';
    private const FLASH_SESSION_KEY = 'order_flash';

    public function __construct(
        private Engine $app,
        private OrderModel $model,
        private Session $session,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            OrderModel::allowedSorts(),
            'id',
            'desc',
            ListQuery::DEFAULT_PER_PAGE
        );
        $status = $query->enum('status', OrderModel::STATUSES, '');

        $result = $this->model->getOrders($query, $status);
        $result['statuses'] = OrderModel::STATUSES;
        $result['flash'] = $this->pullFlash();
        $result['csrf_token'] = $this->csrfToken();
        $user = $this->session->get('user');
        $role = is_array($user) ? ($user['role'] ?? null) : null;
        $result['can_manage'] = in_array($role, ['gestionnaire', 'admin'], true);
        $result['can_delete_permanently'] = $role === 'admin';

        $this->app->render('orders/index', $result);
    }

    /**
     * @param string|int $id
     */
    public function softDelete($id): void
    {
        $listPath = $this->listPath($this->deleteQuery());

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune suppression effectuée.');
        } elseif ($this->model->softDelete((int) $id)) {
            $this->setFlash('success', 'La commande a été supprimée. Ses lignes sont conservées.');
        } else {
            $this->setFlash('error', 'Cette commande est introuvable ou déjà supprimée.');
        }

        $this->app->redirect($listPath, 303);
    }

    /**
     * @param string|int $id
     */
    public function hardDelete($id): void
    {
        $listPath = $this->listPath($this->deleteQuery());

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune suppression effectuée.');
        } else {
            $result = $this->model->hardDelete((int) $id);
            if ($result === 'deleted') {
                $this->setFlash('success', 'La commande a été supprimée définitivement.');
            } elseif ($result === 'has_relations') {
                $this->setFlash('error', 'Suppression définitive refusée : cette commande contient des lignes.');
            } else {
                $this->setFlash('error', 'Cette commande est introuvable.');
            }
        }

        $this->app->redirect($listPath, 303);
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
            OrderModel::allowedSorts(),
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
        $status = $query->enum('status', OrderModel::STATUSES, '');
        if ($status !== '') {
            $params['status'] = $status;
        }
        if ($query->page > 1) {
            $params['page'] = $query->page;
        }

        $queryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return '/commandes' . ($queryString === '' ? '' : '?' . $queryString);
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
