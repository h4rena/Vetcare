<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\OrderModel;
use App\Model\ProductModel;
use flight\Engine;
use flight\Session;

final class CartController
{
    public const CSRF_SESSION_KEY = 'cart_csrf';

    private const ITEMS_SESSION_KEY = 'cart_items';
    private const FLASH_SESSION_KEY = 'cart_flash';

    public function __construct(
        private Engine $app,
        private ProductModel $products,
        private OrderModel $orders,
        private Session $session,
    ) {}

    public function index(): void
    {
        [$items, $total] = $this->cartData();
        $this->app->render('cart/index', [
            'items' => $items,
            'total' => $total,
            'csrf_token' => $this->csrfToken(),
            'flash' => $this->pullFlash(),
        ]);
    }

    /** @param string|int $id */
    public function add($id): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Rechargez la page puis réessayez.');
            $this->app->redirect('/panier', 303);
            return;
        }

        $productId = (int) $id;
        if ($productId < 1 || $this->products->detail($productId) === null) {
            $this->setFlash('error', 'Ce produit n’est plus disponible.');
            $this->app->redirect('/panier', 303);
            return;
        }

        $quantity = $this->requestString($this->app->request()->data->quantity ?? null);
        if (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > 999) {
            $this->setFlash('error', 'La quantité doit être comprise entre 1 et 999.');
            $this->app->redirect('/panier', 303);
            return;
        }

        $cart = $this->cartQuantities();
        $updatedQuantity = ($cart[$productId] ?? 0) + (int) $quantity;
        if ($updatedQuantity > 999) {
            $this->setFlash('error', 'La quantité maximale pour un produit est de 999.');
        } else {
            $cart[$productId] = $updatedQuantity;
            $this->session->set(self::ITEMS_SESSION_KEY, $cart);
            $this->invalidateCheckoutKey();
            $this->setFlash('success', 'Le produit a été ajouté au panier.');
        }

        $this->app->redirect('/panier', 303);
    }

    /** @param string|int $id */
    public function update($id): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Rechargez la page puis réessayez.');
            $this->app->redirect('/panier', 303);
            return;
        }

        $productId = (int) $id;
        $quantity = $this->requestString($this->app->request()->data->quantity ?? null);
        $cart = $this->cartQuantities();
        if (!isset($cart[$productId])) {
            $this->setFlash('error', 'Ce produit n’est pas dans votre panier.');
        } elseif (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > 999) {
            $this->setFlash('error', 'La quantité doit être comprise entre 1 et 999.');
        } else {
            $cart[$productId] = (int) $quantity;
            $this->session->set(self::ITEMS_SESSION_KEY, $cart);
            $this->invalidateCheckoutKey();
            $this->setFlash('success', 'La quantité a été mise à jour.');
        }

        $this->app->redirect('/panier', 303);
    }

    /** @param string|int $id */
    public function remove($id): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Rechargez la page puis réessayez.');
            $this->app->redirect('/panier', 303);
            return;
        }

        $cart = $this->cartQuantities();
        unset($cart[(int) $id]);
        $this->session->set(self::ITEMS_SESSION_KEY, $cart);
        $this->invalidateCheckoutKey();
        $this->setFlash('success', 'Le produit a été retiré du panier.');
        $this->app->redirect('/panier', 303);
    }

    public function checkout(): void
    {
        $cart = $this->cartData();
        [$items] = $cart;
        if ($items === []) {
            $this->setFlash('error', 'Ajoutez au moins un produit avant de passer commande.');
            $this->app->redirect('/panier', 303);
            return;
        }

        $user = $this->currentUser();
        $values = $this->checkoutDefaults($user);
        $this->renderCheckout($values, [], 200, $cart);
    }

    public function submitCheckout(): void
    {
        $user = $this->currentUser();
        $values = [
            'nom' => $this->requestString($this->app->request()->data->nom ?? null),
            'prenom' => $this->requestString($this->app->request()->data->prenom ?? null),
            'num' => $this->requestString($this->app->request()->data->num ?? null),
            'adresse' => $this->requestString($this->app->request()->data->adresse ?? null),
            'email' => $this->requestString($this->app->request()->data->email ?? null),
        ];
        if ($user !== null) {
            $values['nom'] = (string) ($user['nom'] ?? '');
            $values['email'] = (string) ($user['email'] ?? '');
        }

        $errors = [];
        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
        }
        $idempotencyKey = $this->requestString($this->app->request()->data->idempotency_key ?? null);
        $expectedKey = $this->idempotencyKey();
        if ($idempotencyKey === '' || !hash_equals($expectedKey, $idempotencyKey)) {
            $errors['idempotency_key'] = 'Cette tentative a expiré. Vérifiez les données puis réessayez.';
        }

        if ($values['nom'] === '' || $this->characterLength($values['nom']) > 255) {
            $errors['nom'] = 'Saisissez un nom valide (255 caractères maximum).';
        }
        if ($this->characterLength($values['prenom']) > 255) {
            $errors['prenom'] = 'Le prénom ne peut pas dépasser 255 caractères.';
        }
        if ($values['num'] === '' || strlen($values['num']) > 20) {
            $errors['num'] = 'Saisissez un numéro de téléphone valide (20 caractères maximum).';
        }
        if ($values['adresse'] === '' || $this->characterLength($values['adresse']) > 255) {
            $errors['adresse'] = 'Saisissez une adresse valide (255 caractères maximum).';
        }
        if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false
            || $this->characterLength($values['email']) > 255
        ) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        if ($this->cartQuantities() === []) {
            $errors['cart'] = 'Votre panier est vide.';
        }

        if ($errors !== []) {
            $this->renderCheckout($values, $errors, isset($errors['csrf_token']) ? 403 : 422);
            return;
        }

        $orderId = $this->orders->createCheckoutOrder(
            $user === null ? null : (int) $user['id'],
            $values,
            $this->cartQuantities(),
            $idempotencyKey
        );
        if ($orderId === null) {
            $this->renderCheckout(
                $values,
                ['cart' => 'Un produit n’est plus disponible. Vérifiez votre panier avant de réessayer.'],
                422
            );
            return;
        }

        $this->session->set(self::FLASH_SESSION_KEY, [
            'order_id' => $orderId,
            'nom' => $values['nom'],
        ]);
        $this->app->redirect('/panier/confirmation', 303);
    }

    public function confirmation(): void
    {
        $flash = $this->pullOrderFlash();
        if ($flash === null) {
            $this->app->redirect('/produits', 303);
            return;
        }

        $this->session->delete(self::ITEMS_SESSION_KEY);
        $this->session->delete('checkout_idempotency_key');
        $this->app->render('cart/confirmation', ['order' => $flash]);
    }

    /**
     * @return array{0: list<array<string, mixed>>, 1: float}
     */
    private function cartData(): array
    {
        $quantities = $this->cartQuantities();
        $items = $this->products->cartItems($quantities);
        if (count($items) !== count($quantities)) {
            $available = [];
            foreach ($items as $item) {
                $available[(int) $item['id']] = $quantities[(int) $item['id']];
            }
            $this->session->set(self::ITEMS_SESSION_KEY, $available);
            $this->setFlash('error', 'Un produit indisponible a été retiré de votre panier.');
        }

        $total = array_sum(array_column($items, 'subtotal'));

        return [$items, (float) $total];
    }

    /** @return array<int, int> */
    private function cartQuantities(): array
    {
        $stored = $this->session->get(self::ITEMS_SESSION_KEY);
        if (!is_array($stored)) {
            return [];
        }

        $items = [];
        foreach ($stored as $id => $quantity) {
            if ((is_int($id) || ctype_digit((string) $id))
                && (int) $id > 0
                && is_int($quantity)
                && $quantity > 0
                && $quantity <= 999
            ) {
                $items[(int) $id] = $quantity;
            }
        }

        return $items;
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string, email: string} $values
     * @param array<string, string> $errors
     * @param array{0: list<array<string, mixed>>, 1: float}|null $cart
     */
    private function renderCheckout(array $values, array $errors, int $status = 200, ?array $cart = null): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }
        [$items, $total] = $cart ?? $this->cartData();

        $this->app->render('cart/checkout', [
            'values' => $values,
            'errors' => $errors,
            'items' => $items,
            'total' => $total,
            'csrf_token' => $this->csrfToken(),
            'idempotency_key' => $this->idempotencyKey(),
            'is_authenticated' => $this->currentUser() !== null,
        ]);
    }

    /**
     * @param array<string, mixed>|null $user
     * @return array{nom: string, prenom: string, num: string, adresse: string, email: string}
     */
    private function checkoutDefaults(?array $user): array
    {
        $customer = $user !== null ? $this->orders->customerForUser((int) $user['id']) : null;

        return [
            'nom' => $user === null ? '' : (string) ($user['nom'] ?? ''),
            'prenom' => $customer['prenom'] ?? '',
            'num' => $customer['num'] ?? '',
            'adresse' => $customer['adresse'] ?? '',
            'email' => $user === null ? '' : (string) ($user['email'] ?? ''),
        ];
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

    private function idempotencyKey(): string
    {
        $key = $this->session->get('checkout_idempotency_key');
        if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/', $key)) {
            $key = bin2hex(random_bytes(32));
            $this->session->set('checkout_idempotency_key', $key);
        }

        return $key;
    }

    private function invalidateCheckoutKey(): void
    {
        $this->session->delete('checkout_idempotency_key');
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

    /** @return array<string, mixed>|null */
    private function currentUser(): ?array
    {
        $user = $this->session->get('user');

        return is_array($user) && isset($user['id']) && (int) $user['id'] > 0 ? $user : null;
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function characterLength(string $value): int
    {
        $length = preg_match_all('/./us', $value);

        return $length === false ? PHP_INT_MAX : $length;
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set(self::FLASH_SESSION_KEY, ['type' => $type, 'message' => $message]);
    }

    /** @return array{type: string, message: string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get(self::FLASH_SESSION_KEY);
        $this->session->delete(self::FLASH_SESSION_KEY);

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return ['type' => (string) $flash['type'], 'message' => (string) $flash['message']];
    }

    /** @return array{order_id: int, nom: string}|null */
    private function pullOrderFlash(): ?array
    {
        $flash = $this->session->get(self::FLASH_SESSION_KEY);
        $this->session->delete(self::FLASH_SESSION_KEY);

        if (!is_array($flash) || !isset($flash['order_id'], $flash['nom'])) {
            return null;
        }

        return ['order_id' => (int) $flash['order_id'], 'nom' => (string) $flash['nom']];
    }
}
