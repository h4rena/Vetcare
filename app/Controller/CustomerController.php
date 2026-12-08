<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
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
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            CustomerModel::allowedSorts(),
            'id',
            'desc',
            10
        );

        $result = $this->model->paginate($query);
        $result['flash'] = $this->pullFlash();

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

        $detail['flash'] = $this->pullFlash();
        $this->app->render('customers/show', $detail);
    }

    public function create(): void
    {
        $this->renderForm(
            '/clients',
            'Ajouter un client',
            ['nom' => '', 'prenom' => '', 'num' => '', 'adresse' => ''],
            []
        );
    }

    public function store(): void
    {
        $values = $this->customerValues();
        $errors = $this->validateCustomer($values);

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
            $this->renderForm('/clients', 'Ajouter un client', $values, $errors, 403);
            return;
        }

        if ($errors !== []) {
            $this->renderForm('/clients', 'Ajouter un client', $values, $errors, 422);
            return;
        }

        $id = $this->model->create($values);
        $this->setFlash('success', 'Le client a été créé.');
        $this->app->redirect('/clients/' . $id, 303);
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
        ], []);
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

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
            $this->renderForm('/clients/' . $customerId, 'Modifier un client', $values, $errors, 403);
            return;
        }

        if ($errors !== []) {
            $this->renderForm('/clients/' . $customerId, 'Modifier un client', $values, $errors, 422);
            return;
        }

        $this->model->update($customerId, $values);
        $this->setFlash('success', 'Le client a été modifié.');
        $this->app->redirect('/clients/' . $customerId, 303);
    }

    /**
     * @param string|int $id
     */
    public function confirmDelete($id): void
    {
        $customer = $this->model->findById((int) $id);
        if ($customer === null) {
            $this->renderNotFound();
            return;
        }

        $this->app->render('customers/delete', [
            'customer' => $customer,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function delete($id): void
    {
        $customerId = (int) $id;
        if ($this->model->findById($customerId) === null) {
            $this->renderNotFound();
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Confirmez à nouveau la suppression.');
            $this->app->redirect('/clients/' . $customerId, 303);
            return;
        }

        if (!$this->model->deleteIfUnlinked($customerId)) {
            $this->setFlash('error', 'Suppression refusée : ce client possède des animaux ou des commandes.');
            $this->app->redirect('/clients/' . $customerId, 303);
            return;
        }

        $this->setFlash('success', 'Le client a été supprimé définitivement.');
        $this->app->redirect('/clients', 303);
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string} $values
     * @param array<string, string> $errors
     */
    private function renderForm(string $action, string $title, array $values, array $errors, int $status = 200): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $this->app->render('customers/form', [
            'action' => $action,
            'title' => $title,
            'customer' => $values,
            'errors' => $errors,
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
