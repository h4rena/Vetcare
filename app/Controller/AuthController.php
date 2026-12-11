<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuthModel;
use App\Model\AuditLogModel;
use flight\Engine;
use flight\Session;

final class AuthController
{
    private const PROFILE_CSRF_SESSION_KEY = 'profile_csrf';
    private const PASSWORD_RESET_LIMIT_SESSION_KEY = 'password_reset_requests';
    private const PASSWORD_RESET_MAX_REQUESTS = 3;
    private const PASSWORD_RESET_WINDOW_SECONDS = 900;

    public function __construct(
        private Engine $app,
        private AuthModel $model,
        private Session $session,
        private ?AuditLogModel $audit = null,
    ) {}

    public function connexion(): void
    {
        $this->app->render('auth/connexion', [
            'flash' => $this->pullFlash(),
            'deconnecte' => $this->app->request()->query['deconnecte'] !== null,
        ]);
    }

    public function inscription(): void
    {
        $this->app->render('auth/inscription', [
            'flash' => $this->pullFlash(),
        ]);
    }

    public function traiterConnexion(): void
    {
        $email = (string) ($this->app->request()->data->email ?? '');
        $motDePasse = (string) ($this->app->request()->data->mot_de_passe ?? '');

        $user = $this->model->findByEmail($email);

        if ($user === null || !password_verify($motDePasse, (string) $user['mot_de_passe'])) {
            $this->logAudit('login_failed', 'user', is_array($user) ? (int) ($user['id'] ?? 0) ?: null : null, 'E-mail: ' . strtolower(trim($email)));
            $this->setFlash('error', 'Adresse e-mail ou mot de passe incorrect.');
            $this->app->redirect('/connexion');
            return;
        }

        // Recreate the session id after authentication to reduce fixation risk.
        $this->session->regenerate();

        $role = (string) ($user['role'] ?? '');

        $this->session->set('user', [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role_id' => $user['role_id'],
            'role' => $role,
            'email_verified_at' => $user['email_verified_at'] ?? null,
        ]);

        if (!$this->model->isEmailVerified($user)) {
            $this->setFlash('warning', "Connexion réussie, mais votre adresse e-mail n'est pas encore vérifiée. Certaines fonctionnalités restent bloquées.");
            $this->app->redirect('/profil');
            return;
        }

        $this->setFlash('success', 'Connexion réussie. Bienvenue sur VetCare.');
        $this->app->redirect($this->homePathForRole($role));
    }

    public function deconnexion(): void
    {
        $this->session->clear();
        $this->session->regenerate(true);

        $this->app->redirect('/connexion?deconnecte=1');
    }

    public function profil(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $fresh = $this->model->findById((int) $user['id']);
        if ($fresh === null) {
            $this->session->clear();
            $this->session->regenerate(true);
            $this->app->redirect('/connexion');
            return;
        }

        $this->renderProfile([
            'nom' => (string) $fresh['nom'],
            'email' => (string) $fresh['email'],
        ], []);
    }

    public function traiterProfil(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $userId = (int) $user['id'];
        $values = [
            'nom' => $this->requestString($this->app->request()->data->nom ?? null),
            'email' => $this->requestString($this->app->request()->data->email ?? null),
        ];
        $errors = $this->validateProfile($values, $userId);

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
        }

        if ($errors !== []) {
            $this->renderProfile($values, $errors, [], 422);
            return;
        }

        $fresh = $this->model->findById($userId);
        if ($fresh === null) {
            $this->session->clear();
            $this->session->regenerate(true);
            $this->app->redirect('/connexion');
            return;
        }

        // Seuls le nom et l'e-mail sont lus : aucun champ rôle n'est accepté.
        $currentEmail = (string) $fresh['email'];
        $nameChanged = $values['nom'] !== (string) $fresh['nom'];
        $emailChanged = strcasecmp($values['email'], $currentEmail) !== 0;

        $this->model->updateProfile($userId, $values['nom'], $currentEmail);

        $user['nom'] = $values['nom'];
        $user['email'] = $currentEmail;
        $user['email_verified_at'] = $fresh['email_verified_at'] ?? null;
        $this->session->set('user', $user);
        $this->session->delete(self::PROFILE_CSRF_SESSION_KEY);

        if ($emailChanged) {
            $token = $this->model->createEmailVerification($userId, $values['email']);
            $this->setFlash('success', "Nom mis à jour. Un lien de vérification a été généré pour confirmer la nouvelle adresse e-mail. L'ancienne adresse reste active tant que la nouvelle n'est pas confirmée.");
            $this->setFlashLink('/verification-email/' . $token, "Confirmer la nouvelle adresse e-mail");
            $this->app->redirect('/profil', 303);
            return;
        }

        $this->setFlash('success', $nameChanged ? 'Vos informations ont été mises à jour.' : 'Aucune modification détectée.');
        $this->app->redirect('/profil', 303);
    }

    public function traiterMotDePasseProfil(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $fresh = $this->model->findById((int) $user['id']);
        if ($fresh === null) {
            $this->session->clear();
            $this->session->regenerate(true);
            $this->app->redirect('/connexion');
            return;
        }

        $ancien = $this->requestRawString($this->app->request()->data->ancien_mot_de_passe ?? null);
        $nouveau = $this->requestRawString($this->app->request()->data->mot_de_passe ?? null);
        $confirmation = $this->requestRawString($this->app->request()->data->confirmation ?? null);

        $errors = [];
        if ($ancien === '') {
            $errors['ancien_mot_de_passe'] = "L'ancien mot de passe est obligatoire.";
        } elseif (!password_verify($ancien, (string) $fresh['mot_de_passe'])) {
            $errors['ancien_mot_de_passe'] = "L'ancien mot de passe est incorrect.";
        }

        if (strlen($nouveau) < 8) {
            $errors['mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }

        if ($nouveau !== $confirmation) {
            $errors['confirmation'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
        }

        if ($errors !== []) {
            $this->renderProfile([
                'nom' => (string) $fresh['nom'],
                'email' => (string) $fresh['email'],
            ], [], $errors, 422);
            return;
        }

        $this->model->updatePassword((int) $fresh['id'], $nouveau);

        $this->session->delete(self::PROFILE_CSRF_SESSION_KEY);
        $this->setFlash('success', 'Votre mot de passe a été modifié.');
        $this->app->redirect('/profil', 303);
    }

    public function traiterInscription(): void
    {
        $nom = trim((string) ($this->app->request()->data->nom ?? ''));
        $email = trim((string) ($this->app->request()->data->email ?? ''));
        $motDePasse = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        if ($nom === '' || $email === '' || $motDePasse === '') {
            $this->setFlash('error', 'Tous les champs sont obligatoires pour créer un compte.');
            $this->app->redirect('/inscription');
            return;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->setFlash('error', "L'adresse e-mail n'est pas valide.");
            $this->app->redirect('/inscription');
            return;
        }

        if (strlen($motDePasse) < 8) {
            $this->setFlash('error', 'Le mot de passe doit contenir au moins 8 caractères.');
            $this->app->redirect('/inscription');
            return;
        }

        if ($motDePasse !== $confirmation) {
            $this->setFlash('error', 'Les deux mots de passe ne correspondent pas.');
            $this->app->redirect('/inscription');
            return;
        }

        if ($this->model->findByEmail($email) !== null) {
            $this->setFlash('error', 'Un compte existe déjà avec cette adresse e-mail.');
            $this->app->redirect('/inscription');
            return;
        }

        $userId = $this->model->createUser($nom, $email, $motDePasse);
        $token = $this->model->createEmailVerification($userId);

        $this->setFlash('success', "Votre compte a été créé. Vérifiez votre adresse e-mail avant d'accéder aux fonctionnalités réservées.");
        $this->setFlashLink('/verification-email/' . $token, "Vérifier mon adresse e-mail");
        $this->app->redirect('/connexion');
    }

    public function motDePasseOublie(): void
    {
        $this->app->render('auth/mot_de_passe_oublie', [
            'flash' => $this->pullFlash(),
        ]);
    }

    public function traiterMotDePasseOublie(): void
    {
        $email = trim((string) ($this->app->request()->data->email ?? ''));
        $normalizedEmail = strtolower($email);

        // Message identique que le compte existe ou non (anti-énumération).
        $this->setFlash(
            'success',
            "Si un compte existe avec cet e-mail, un lien de réinitialisation a été généré."
        );

        if ($this->isPasswordResetRateLimited($normalizedEmail)) {
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $user = $this->model->findByEmail($email);

        if ($user !== null) {
            $token = $this->model->createPasswordReset((int) $user['id']);

            // Aucun envoi d'e-mail n'est configuré : en développement, on affiche le lien.
            // En production, ce lien devra être envoyé par e-mail et jamais affiché.
            $this->setFlashLink('/reinitialisation/' . $token, 'Réinitialiser mon mot de passe');
        }

        $this->app->redirect('/mot-de-passe-oublie');
    }

    public function reinitialiser(string $token): void
    {
        $reset = $this->model->findPasswordReset($token);

        if ($reset === null) {
            $this->setFlash('error', 'Ce lien de réinitialisation est invalide ou a expiré.');
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $this->app->render('auth/reinitialisation', [
            'token' => $token,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function traiterReinitialisation(): void
    {
        $token = (string) ($this->app->request()->data->token ?? '');
        $motDePasse = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        $reset = $this->model->findPasswordReset($token);

        if ($reset === null) {
            $this->setFlash('error', 'Ce lien de réinitialisation est invalide ou a expiré.');
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        if (strlen($motDePasse) < 8) {
            $this->setFlash('error', 'Le mot de passe doit contenir au moins 8 caractères.');
            $this->app->redirect('/reinitialisation/' . $token);
            return;
        }

        if ($motDePasse !== $confirmation) {
            $this->setFlash('error', 'Les deux mots de passe ne correspondent pas.');
            $this->app->redirect('/reinitialisation/' . $token);
            return;
        }

        $this->model->updatePassword((int) $reset['user_id'], $motDePasse);
        $this->model->consumePasswordReset((int) $reset['id']);

        $this->setFlash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        $this->app->redirect('/connexion');
    }

    public function verifierEmail(string $token): void
    {
        $result = $this->model->consumeEmailVerification($token);

        if ($result === 'not_found' || $result === 'invalid') {
            $this->setFlash('error', "Ce lien de vérification est invalide ou a expiré.");
            $this->app->redirect('/connexion');
            return;
        }

        if ($result === 'email_taken') {
            $this->setFlash('error', "Cette adresse e-mail est déjà utilisée. Demandez un nouveau changement depuis votre profil.");
            $this->app->redirect('/profil');
            return;
        }

        $this->refreshSessionUser();

        if ($result === 'email_changed') {
            $this->setFlash('success', 'Votre nouvelle adresse e-mail a été confirmée.');
        } else {
            $this->setFlash('success', 'Votre adresse e-mail est vérifiée. Merci.');
        }

        $this->app->redirect($this->session->get('user') ? '/profil' : '/connexion', 303);
    }

    public function renvoyerVerification(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/connexion');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Veuillez réessayer.');
            $this->app->redirect('/profil', 303);
            return;
        }

        $fresh = $this->model->findById((int) $user['id']);
        if ($fresh === null) {
            $this->app->redirect('/connexion');
            return;
        }

        if ($this->model->isEmailVerified($fresh)) {
            $pending = $this->model->findPendingEmailChange((int) $fresh['id']);
            if ($pending !== null && is_string($pending['new_email'] ?? null)) {
                $token = $this->model->createEmailVerification((int) $fresh['id'], (string) $pending['new_email']);
                $this->setFlash('success', "Un nouveau lien de confirmation a été généré pour la nouvelle adresse e-mail.");
                $this->setFlashLink('/verification-email/' . $token, "Confirmer la nouvelle adresse e-mail");
                $this->app->redirect('/profil', 303);
                return;
            }
            $this->setFlash('success', 'Votre adresse e-mail est déjà vérifiée.');
            $this->app->redirect('/profil', 303);
            return;
        }

        $token = $this->model->createEmailVerification((int) $fresh['id']);
        $this->setFlash('success', "Un nouveau lien de vérification a été généré.");
        $this->setFlashLink('/verification-email/' . $token, "Vérifier mon adresse e-mail");
        $this->app->redirect('/profil', 303);
    }

    private function refreshSessionUser(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }
        $fresh = $this->model->findById((int) $user['id']);
        if ($fresh === null) {
            return;
        }
        $this->session->set('user', [
            'id' => $fresh['id'],
            'nom' => $fresh['nom'],
            'email' => $fresh['email'],
            'role_id' => $fresh['role_id'],
            'role' => (string) ($fresh['role'] ?? ''),
            'email_verified_at' => $fresh['email_verified_at'] ?? null,
        ]);
    }

    /** @return array<string, mixed>|null */
    private function currentUser(): ?array
    {
        $user = $this->session->get('user');

        if (!is_array($user) || !isset($user['id'])) {
            return null;
        }

        return $user;
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** @param mixed $value */
    private function requestRawString($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function logAudit(string $action, ?string $entityType, ?int $entityId, ?string $details): void
    {
        if ($this->audit === null) {
            return;
        }
        $ip = $this->app->request()->ip ?? null;
        $this->audit->log(null, null, $action, $entityType, $entityId, $details, is_string($ip) ? $ip : null);
    }

    private function isPasswordResetRateLimited(string $email): bool
    {
        $key = $email !== '' ? $email : 'unknown';
        $now = time();
        $windowStart = $now - self::PASSWORD_RESET_WINDOW_SECONDS;

        $state = $this->session->get(self::PASSWORD_RESET_LIMIT_SESSION_KEY);
        $entries = is_array($state) ? $state : [];
        $timestamps = $entries[$key] ?? [];
        $recent = [];

        if (is_array($timestamps)) {
            foreach ($timestamps as $timestamp) {
                if (is_int($timestamp) && $timestamp >= $windowStart) {
                    $recent[] = $timestamp;
                } elseif (is_string($timestamp) && ctype_digit($timestamp) && (int) $timestamp >= $windowStart) {
                    $recent[] = (int) $timestamp;
                }
            }
        }

        if (count($recent) >= self::PASSWORD_RESET_MAX_REQUESTS) {
            $entries[$key] = array_values($recent);
            $this->session->set(self::PASSWORD_RESET_LIMIT_SESSION_KEY, $entries);
            return true;
        }

        $recent[] = $now;
        $entries[$key] = array_values($recent);
        $this->session->set(self::PASSWORD_RESET_LIMIT_SESSION_KEY, $entries);

        return false;
    }

    /**
     * @param array{nom: string, email: string} $values
     * @return array<string, string>
     */
    private function validateProfile(array $values, int $userId): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } else {
            $length = preg_match_all('/./us', $values['nom']);
            if ($length === false) {
                $errors['nom'] = 'Le nom contient des caractères invalides.';
            } elseif ($length > 255) {
                $errors['nom'] = 'Le nom ne peut pas dépasser 255 caractères.';
            }
        }

        if ($values['email'] === '') {
            $errors['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = "L'adresse e-mail n'est pas valide.";
        } elseif ($this->model->emailExists($values['email'], $userId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        return $errors;
    }

    /**
     * @param array{nom: string, email: string} $values
     * @param array<string, string> $errors
     * @param array<string, string> $passwordErrors
     */
    private function renderProfile(array $values, array $errors, array $passwordErrors = [], int $status = 200): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $pending = null;
        $current = $this->currentUser();
        if (is_array($current) && isset($current['id'])) {
            $pendingRow = $this->model->findPendingEmailChange((int) $current['id']);
            if (is_array($pendingRow) && is_string($pendingRow['new_email'] ?? null)) {
                $pending = $pendingRow['new_email'];
            }
        }

        $this->app->render('auth/profil', [
            'values' => $values,
            'errors' => $errors,
            'password_errors' => $passwordErrors,
            'pending_email' => $pending,
            'flash' => $this->pullFlash(),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get(self::PROFILE_CSRF_SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::PROFILE_CSRF_SESSION_KEY, $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $expected = $this->session->get(self::PROFILE_CSRF_SESSION_KEY);
        $submitted = $this->requestString($this->app->request()->data->csrf_token ?? null);

        return is_string($expected)
            && $expected !== ''
            && $submitted !== ''
            && hash_equals($expected, $submitted);
    }

    /** Page d'accueil selon le rôle : l'admin atterrit sur son tableau de bord. */
    private function homePathForRole(string $role): string
    {
        return match ($role) {
            'admin' => '/dashboard',
            'gestionnaire' => '/gestion/consultations',
            default => '/',
        };
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('flash', [
            'type' => $type,
            'message' => $message,
        ]);
    }

    private function setFlashLink(string $link, string $label = 'Continuer'): void
    {
        $flash = $this->session->get('flash');
        if (is_array($flash)) {
            $flash['link'] = $link;
            $flash['link_label'] = $label;
            $this->session->set('flash', $flash);
        }
    }

    /** @return array{type:string,message:string,link?:string,link_label?:string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get('flash');
        $this->session->delete('flash');

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        $result = [
            'type' => (string) $flash['type'],
            'message' => (string) $flash['message'],
        ];
        if (isset($flash['link']) && is_string($flash['link'])) {
            $result['link'] = $flash['link'];
        }
        if (isset($flash['link_label']) && is_string($flash['link_label'])) {
            $result['link_label'] = $flash['link_label'];
        }

        return $result;
    }
}
