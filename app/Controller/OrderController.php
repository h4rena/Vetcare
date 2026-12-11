<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\OrderModel;
use App\Model\AuditLogModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\Session;

class OrderController
{
    private const CSRF_SESSION_KEY = 'order_delete_csrf';
    private const FORM_CSRF_SESSION_KEY = 'order_form_csrf';
    private const FLASH_SESSION_KEY = 'order_flash';

    public function __construct(
        private Engine $app,
        private OrderModel $model,
        private Session $session,
        private ?AuditLogModel $audit = null,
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
        $lateOnly = $query->enum('late', ['1'], '') === '1';

        $result = $this->model->getOrders($query, $status, $lateOnly);
        $result['statuses'] = OrderModel::STATUSES;
        $result['flash'] = $this->pullFlash();
        $result['csrf_token'] = $this->csrfToken();
        $user = $this->session->get('user');
        $role = is_array($user) ? ($user['role'] ?? null) : null;
        $result['can_delete'] = $role === 'admin';

        $this->app->render('orders/index', $result);
    }

    public function create(): void
    {
        $this->renderForm([
            'customer_id' => '',
            'product_id' => '',
            'quantity' => '1',
            'date_commande' => date('Y-m-d'),
        ], [], 200);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $values = [
            'customer_id' => $this->requestString($data->customer_id ?? null),
            'product_id' => $this->requestString($data->product_id ?? null),
            'quantity' => $this->requestString($data->quantity ?? null),
            'date_commande' => $this->requestString($data->date_commande ?? null),
        ];
        $errors = [];

        if (!$this->hasValidFormCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
        }

        if (!ctype_digit($values['customer_id']) || (int) $values['customer_id'] < 1) {
            $errors['customer_id'] = 'Sélectionnez un client valide.';
        } elseif (!$this->optionExists($this->model->availableCustomers(), (int) $values['customer_id'])) {
            $errors['customer_id'] = 'Ce client est introuvable ou supprimé.';
        }

        if (!ctype_digit($values['product_id']) || (int) $values['product_id'] < 1) {
            $errors['product_id'] = 'Sélectionnez un produit valide.';
        } elseif (!$this->optionExists($this->model->availableProducts(), (int) $values['product_id'])) {
            $errors['product_id'] = 'Ce produit est introuvable.';
        }

        if (!ctype_digit($values['quantity']) || (int) $values['quantity'] < 1 || (int) $values['quantity'] > 999) {
            $errors['quantity'] = 'La quantité doit être comprise entre 1 et 999.';
        }

        if (!$this->isValidDate($values['date_commande'])) {
            $errors['date_commande'] = 'Saisissez une date valide.';
        }

        if ($errors !== []) {
            $this->renderForm($values, $errors, isset($errors['csrf_token']) ? 403 : 422);
            return;
        }

        $actor = $this->actor();
        $id = $this->model->createOrder(
            (int) $values['customer_id'],
            $values['date_commande'],
            (int) $values['product_id'],
            (int) $values['quantity'],
            $actor['id'],
            $actor['email']
        );
        if ($id === null) {
            $this->setFlash('error', 'Le client ou le produit sélectionné n’est plus disponible.');
            $this->app->redirect('/commandes/nouveau', 303);
            return;
        }

        $this->audit('order_created', 'order', $id, 'Commande créée (statut initial: en cours)', $actor);

        $this->setFlash('success', 'La commande a été créée.');
        $this->app->redirect('/commandes/' . $id, 303);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $order = $this->model->findById((int) $id);
        if ($order === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $current = (string) ($order['status'] ?? '');
        $allowed = OrderModel::STATUS_TRANSITIONS[$current] ?? [];

        $this->app->render('orders/show', [
            'order' => $order,
            'lines' => $this->model->linesForOrder((int) $id),
            'history' => $this->model->statusHistory((int) $id),
            'allowed_statuses' => $allowed,
            'csrf_token' => $this->statusCsrfToken(),
            'flash' => $this->pullFlash(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function updateStatus($id): void
    {
        $orderId = (int) $id;
        $status = $this->requestString($this->app->request()->data->status ?? null);

        if (!$this->hasValidStatusCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Le statut n’a pas été modifié.');
            $this->app->redirect('/commandes/' . $orderId, 303);
            return;
        }

        $actor = $this->actor();
        $result = $this->model->changeStatus($orderId, $status, $actor['id'], $actor['email']);

        if ($result === 'updated') {
            $this->audit('order_status_changed', 'order', $orderId, 'Nouveau statut: ' . $status, $actor);
            $this->setFlash('success', 'Le statut de la commande a été mis à jour.');
        } elseif ($result === 'not_found') {
            $this->setFlash('error', 'Cette commande est introuvable.');
        } elseif ($result === 'invalid_status') {
            $this->setFlash('error', 'Le statut sélectionné est invalide.');
        } elseif ($result === 'same_status') {
            $this->setFlash('warning', 'La commande a déjà ce statut.');
        } else {
            $this->setFlash('error', 'Transition de statut non autorisée.');
        }

        $this->app->redirect('/commandes/' . $orderId, 303);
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
            $this->audit('order_soft_deleted', 'order', (int) $id, 'Suppression logique de la commande', $this->actor());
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
                $this->audit('order_hard_deleted', 'order', (int) $id, 'Suppression définitive de la commande', $this->actor());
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

    private function hasValidFormCsrfToken(): bool
    {
        $expected = $this->session->get(self::FORM_CSRF_SESSION_KEY);
        $submitted = $this->requestString($this->app->request()->data->csrf_token ?? null);

        return is_string($expected)
            && $expected !== ''
            && $submitted !== ''
            && hash_equals($expected, $submitted);
    }

    private function statusCsrfToken(): string
    {
        $token = $this->session->get('order_status_csrf');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('order_status_csrf', $token);
        }
        return $token;
    }

    private function hasValidStatusCsrfToken(): bool
    {
        $expected = $this->session->get('order_status_csrf');
        $submitted = $this->requestString($this->app->request()->data->csrf_token ?? null);
        return is_string($expected) && $expected !== '' && $submitted !== '' && hash_equals($expected, $submitted);
    }

    /** @return array{id: int|null, email: string|null} */
    private function actor(): array
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            return ['id' => null, 'email' => null];
        }
        $id = is_numeric($user['id'] ?? null) ? (int) $user['id'] : null;
        $email = is_string($user['email'] ?? null) ? $user['email'] : null;
        return ['id' => $id, 'email' => $email];
    }

    /** @param array{id: int|null, email: string|null} $actor */
    private function audit(string $action, ?string $entityType, ?int $entityId, ?string $details, array $actor): void
    {
        if ($this->audit === null) {
            return;
        }
        $ip = $this->app->request()->ip ?? null;
        $this->audit->log($actor['id'], $actor['email'], $action, $entityType, $entityId, $details, is_string($ip) ? $ip : null);
    }

    /**
     * @param array{customer_id: string, product_id: string, quantity: string, date_commande: string} $values
     * @param array<string, string> $errors
     */
    private function renderForm(array $values, array $errors, int $status): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $formToken = $this->session->get(self::FORM_CSRF_SESSION_KEY);
        if (!is_string($formToken) || $formToken === '') {
            $formToken = bin2hex(random_bytes(32));
            $this->session->set(self::FORM_CSRF_SESSION_KEY, $formToken);
        }

        $this->app->render('orders/form', [
            'values' => $values,
            'errors' => $errors,
            'csrf_token' => $formToken,
            'customers' => $this->model->availableCustomers(),
            'products' => $this->model->availableProducts(),
        ]);
    }

    /**
     * @param list<array{id: int, nom?: string, prenom?: string, libelle?: string, prix_unitaire?: float}> $options
     */
    private function optionExists(array $options, int $id): bool
    {
        foreach ($options as $option) {
            if ($option['id'] === $id) {
                return true;
            }
        }

        return false;
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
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
