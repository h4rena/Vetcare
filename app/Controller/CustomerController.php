<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use App\Model\AuditLogModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\Session;

class CustomerController
{
    private const CSRF_SESSION_KEY = 'customer_form_csrf';

    public function __construct(
        private Engine $app,
        private CustomerModel $model,
        private Session $session,
        private ?AuditLogModel $audit = null,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            CustomerModel::allowedSorts(),
            'id',
            'desc',
            ListQuery::DEFAULT_PER_PAGE
        );

        $result = $this->model->getCustomers($query);
        $result['flash'] = $this->pullFlash();
        $result['csrf_token'] = $this->csrfToken();
        $user = $this->session->get('user');
        $role = is_array($user) ? ($user['role'] ?? null) : null;
        $result['can_manage'] = in_array($role, ['gestionnaire', 'admin'], true);
        $result['can_delete'] = $role === 'admin';
        $result['can_delete_permanently'] = $role === 'admin';

        $this->app->render('customers/index', $result);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $detail = $this->model->detail((int) $id);

        if ($detail === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $context = $this->listContext();
        $detail['flash'] = $this->pullFlash();
        $detail['context'] = $context;
        $detail['list_url'] = $this->listPath($context);
        $user = $this->session->get('user');
        $role = is_array($user) ? ($user['role'] ?? null) : null;
        $detail['can_manage'] = in_array($role, ['gestionnaire', 'admin'], true);
        $detail['can_delete'] = $role === 'admin';
        $this->app->render('customers/show', $detail);
    }

    /**
     * @param string|int $id
     */
    public function softDelete($id): void
    {
        $context = $this->submittedContext();

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune suppression effectuée.');
        } elseif ($this->model->softDelete((int) $id)) {
            $this->logAudit('customer_soft_deleted', 'customer', (int) $id, 'Suppression logique du client');
            $this->setFlash('success', 'Le client a été supprimé. Ses données liées sont conservées.');
        } else {
            $this->setFlash('error', 'Ce client est introuvable ou déjà supprimé.');
        }

        $this->app->redirect($this->listPath($context), 303);
    }

    /**
     * @param string|int $id
     */
    public function hardDelete($id): void
    {
        $context = $this->submittedContext();

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune suppression effectuée.');
        } else {
            $result = $this->model->hardDelete((int) $id);
            if ($result === 'deleted') {
                $this->logAudit('customer_hard_deleted', 'customer', (int) $id, 'Suppression définitive du client');
                $this->setFlash('success', 'Le client a été supprimé définitivement.');
            } elseif ($result === 'has_relations') {
                $this->setFlash('error', 'Suppression définitive refusée : ce client est lié à des animaux, commandes ou consultations.');
            } else {
                $this->setFlash('error', 'Ce client est introuvable.');
            }
        }

        $this->app->redirect($this->listPath($context), 303);
    }

    public function create(): void
    {
        $this->renderForm(
            '/clients',
            'Ajouter un client',
            ['nom' => '', 'prenom' => '', 'num' => '', 'adresse' => ''],
            [],
            $this->listContext()
        );
    }

    public function store(): void
    {
        $values = $this->customerValues();
        $errors = $this->validateCustomer($values);
        $context = $this->submittedContext();

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
            $this->renderForm('/clients', 'Ajouter un client', $values, $errors, $context, 403);
            return;
        }

        if ($errors !== []) {
            $this->renderForm('/clients', 'Ajouter un client', $values, $errors, $context, 422);
            return;
        }

        $id = $this->model->create($values);
        $this->setFlash('success', 'Le client a été créé.');
        $this->app->redirect($this->detailPath($id, $context), 303);
    }

    /**
     * @param string|int $id
     */
    public function edit($id): void
    {
        $customer = $this->model->findById((int) $id);
        if ($customer === null) {
            $this->renderNotFound();
            return;
        }

        $this->renderForm('/clients/' . (int) $id, 'Modifier un client', [
            'nom' => (string) $customer['nom'],
            'prenom' => (string) $customer['prenom'],
            'num' => (string) $customer['num'],
            'adresse' => (string) $customer['adresse'],
        ], [], $this->listContext());
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $customerId = (int) $id;
        $customer = $this->model->findById($customerId);
        if ($customer === null) {
            $this->renderNotFound();
            return;
        }

        $values = $this->customerValues();
        $errors = $this->validateCustomer($values);
        $context = $this->submittedContext();

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
            $this->renderForm('/clients/' . $customerId, 'Modifier un client', $values, $errors, $context, 403);
            return;
        }

        if ($errors !== []) {
            $this->renderForm('/clients/' . $customerId, 'Modifier un client', $values, $errors, $context, 422);
            return;
        }

        $this->model->update($customerId, $values);
        $this->setFlash('success', 'Le client a été modifié.');
        $this->app->redirect($this->detailPath($customerId, $context), 303);
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string} $values
     * @param array<string, string> $errors
     * @param array{q: string, sort: string, dir: string, page: int} $context
     */
    private function renderForm(
        string $action,
        string $title,
        array $values,
        array $errors,
        array $context,
        int $status = 200
    ): void {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $this->app->render('customers/form', [
            'action' => $action,
            'title' => $title,
            'customer' => $values,
            'errors' => $errors,
            'context' => $context,
            'list_url' => $this->listPath($context),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /** @return array{nom: string, prenom: string, num: string, adresse: string} */
    private function customerValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom' => $this->requestString($data->nom ?? null),
            'prenom' => $this->requestString($data->prenom ?? null),
            'num' => $this->requestString($data->num ?? null),
            'adresse' => $this->requestString($data->adresse ?? null),
        ];
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string} $values
     * @return array<string, string>
     */
    private function validateCustomer(array $values): array
    {
        $labels = [
            'nom' => ['Nom', 255],
            'prenom' => ['Prénom', 255],
            'num' => ['Téléphone', 20],
            'adresse' => ['Adresse', 255],
        ];
        $errors = [];

        foreach ($labels as $field => [$label, $maximumLength]) {
            if ($values[$field] === '') {
                $errors[$field] = $label . ' est obligatoire.';
                continue;
            }

            $length = preg_match_all('/./us', $values[$field]);
            if ($length === false) {
                $errors[$field] = $label . ' contient des caractères invalides.';
            } elseif ($length > $maximumLength) {
                $errors[$field] = $label . ' ne peut pas dépasser ' . $maximumLength . ' caractères.';
            }
        }

        return $errors;
    }

    /**
     * @return array{q: string, sort: string, dir: string, page: int}
     */
    private function listContext(): array
    {
        return $this->contextFrom($this->app->request()->query);
    }

    /**
     * @return array{q: string, sort: string, dir: string, page: int}
     */
    private function submittedContext(): array
    {
        return $this->contextFrom($this->app->request()->data);
    }

    /**
     * @param mixed $raw
     * @return array{q: string, sort: string, dir: string, page: int}
     */
    private function contextFrom($raw): array
    {
        $query = ListQuery::fromRequest(
            $raw,
            CustomerModel::allowedSorts(),
            'id',
            'desc',
            ListQuery::DEFAULT_PER_PAGE
        );

        return [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'page' => $query->page,
        ];
    }

    /**
     * @param array{q: string, sort: string, dir: string, page: int} $context
     */
    private function listPath(array $context): string
    {
        $params = [];
        if ($context['q'] !== '') {
            $params['q'] = $context['q'];
        }
        if ($context['sort'] !== '' && $context['sort'] !== 'id') {
            $params['sort'] = $context['sort'];
        }
        if ($context['dir'] !== '' && $context['dir'] !== 'desc') {
            $params['dir'] = $context['dir'];
        }
        if ($context['page'] > 1) {
            $params['page'] = $context['page'];
        }

        $queryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return '/clients' . ($queryString === '' ? '' : '?' . $queryString);
    }

    /**
     * @param array{q: string, sort: string, dir: string, page: int} $context
     */
    private function detailPath(int $id, array $context): string
    {
        $listPath = $this->listPath($context);
        $queryString = parse_url($listPath, PHP_URL_QUERY);

        return '/clients/' . $id
            . (is_string($queryString) && $queryString !== '' ? '?' . $queryString : '');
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

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('customer_flash', [
            'type' => $type,
            'message' => $message,
        ]);
    }

    /** @return array{type: string, message: string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get('customer_flash');
        $this->session->delete('customer_flash');

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return [
            'type' => (string) $flash['type'],
            'message' => (string) $flash['message'],
        ];
    }

    private function renderNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }
}
