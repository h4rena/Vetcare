<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use App\Model\StockModel;
use flight\Engine;
use flight\Session;

final class StockController
{
    private const CSRF_KEY = 'stock_csrf';

    public function __construct(
        private Engine $app,
        private StockModel $model,
        private Session $session,
        private AuditLogModel $audit,
    ) {}

    public function index(): void
    {
        $lowOnly = $this->requestString($this->app->request()->query['low'] ?? null) === '1';
        $this->app->render('stock/index', [
            'products' => $this->model->products($lowOnly),
            'low_only' => $lowOnly,
            'csrf_token' => $this->csrfToken(),
            'flash' => $this->pullFlash(),
        ]);
    }

    /** @param string|int $id */
    public function update($id): void
    {
        $productId = (int) $id;
        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Rechargez la page puis réessayez.');
        } else {
            $quantity = $this->requestInt($this->app->request()->data->stock_quantity ?? null);
            $threshold = $this->requestInt($this->app->request()->data->low_stock_threshold ?? null);
            if ($quantity === null || $threshold === null) {
                $this->setFlash('error', 'Le stock et son seuil doivent être des nombres positifs.');
            } elseif ($this->model->update($productId, $quantity, $threshold)) {
                $this->audit->log(
                    $this->actorId(),
                    $this->actorEmail(),
                    'product_stock_updated',
                    'product',
                    $productId,
                    'Stock: ' . $quantity . '; seuil: ' . $threshold,
                    $this->requestIp()
                );
                $this->setFlash('success', 'Le stock du produit a été mis à jour.');
            } else {
                $this->setFlash('error', 'Produit introuvable ou valeurs de stock inchangées.');
            }
        }

        $this->app->redirect('/gestion/stock');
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

    /** @param mixed $value */
    private function requestInt($value): ?int
    {
        $raw = $this->requestString($value);
        if (!ctype_digit($raw) || (int) $raw > 1000000) {
            return null;
        }

        return (int) $raw;
    }

    private function actorId(): ?int
    {
        $user = $this->session->get('user');
        return is_array($user) && is_numeric($user['id'] ?? null) ? (int) $user['id'] : null;
    }

    private function actorEmail(): ?string
    {
        $user = $this->session->get('user');
        return is_array($user) && is_string($user['email'] ?? null) ? $user['email'] : null;
    }

    private function requestIp(): ?string
    {
        $ip = $this->app->request()->ip ?? null;
        return is_string($ip) ? $ip : null;
    }

    /** @return array{type: string, message: string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get('stock_flash');
        $this->session->delete('stock_flash');
        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return ['type' => (string) $flash['type'], 'message' => (string) $flash['message']];
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('stock_flash', ['type' => $type, 'message' => $message]);
    }
}
