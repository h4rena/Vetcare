<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UserPreferenceModel;
use App\Utils\Translations;
use flight\Engine;
use flight\Session;

final class PreferencesController
{
    private const CSRF_KEY = 'preferences_csrf';

    public function __construct(
        private Engine $app,
        private UserPreferenceModel $model,
        private Session $session,
    ) {}

    public function index(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $preferences = $this->model->find($user['id']);
        $this->app->render('preferences/index', [
            'preferences' => $preferences,
            'messages' => Translations::messages($preferences['locale']),
            'csrf_token' => $this->csrfToken(),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function save(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $submitted = $this->requestString($this->app->request()->data->csrf_token ?? null);
        $expected = $this->session->get(self::CSRF_KEY);
        if (!is_string($expected) || $expected === '' || $submitted === '' || !hash_equals($expected, $submitted)) {
            $this->setFlash('error', 'Le formulaire a expiré. Rechargez la page puis réessayez.');
            $this->app->redirect('/preferences');
            return;
        }

        $locale = $this->requestString($this->app->request()->data->locale ?? null);
        $notifications = $this->app->request()->data->notifications_enabled ?? null;
        if (!in_array($locale, UserPreferenceModel::LOCALES, true)
            || !in_array($notifications, ['0', '1', 0, 1, null], true)
        ) {
            $this->setFlash('error', 'Choisissez une langue et une préférence de notification valides.');
            $this->app->redirect('/preferences');
            return;
        }

        $this->model->save($user['id'], $locale, $notifications === '1' || $notifications === 1);
        $this->setFlash('success', 'Vos préférences ont été enregistrées.');
        $this->app->redirect('/preferences');
    }

    /** @return array{id: int}|null */
    private function currentUser(): ?array
    {
        $user = $this->session->get('user');
        if (!is_array($user) || !is_numeric($user['id'] ?? null) || (int) $user['id'] < 1) {
            return null;
        }

        return ['id' => (int) $user['id']];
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

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** @return array{type: string, message: string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get('preferences_flash');
        $this->session->delete('preferences_flash');
        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return ['type' => (string) $flash['type'], 'message' => (string) $flash['message']];
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('preferences_flash', ['type' => $type, 'message' => $message]);
    }
}
