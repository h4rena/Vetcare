<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuthModel;
use flight\Engine;
use flight\Session;

final class AuthController
{
    public function __construct(
        private Engine $app,
        private AuthModel $model,
        private Session $session,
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
            $this->setFlash('error', 'Adresse e-mail ou mot de passe incorrect.');
            $this->app->redirect('/connexion');
            return;
        }

        // Recreate the session id after authentication to reduce fixation risk.
        $this->session->regenerate();

        $this->session->set('user', [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role_id' => $user['role_id'],
            'role' => (string) ($user['role'] ?? ''),
        ]);

        $this->app->redirect('/');
    }

    public function deconnexion(): void
    {
        $this->session->clear();
        $this->session->regenerate(true);

        $this->app->redirect('/connexion?deconnecte=1');
    }

    public function traiterInscription(): void
    {
        $nom = trim((string) ($this->app->request()->data->nom ?? ''));
        $email = trim((string) ($this->app->request()->data->email ?? ''));
        $motDePasse = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        if ($nom === '' || $email === '' || $motDePasse === '') {
            $this->app->redirect('/inscription');
            return;
        }

        if ($motDePasse !== $confirmation) {
            $this->app->redirect('/inscription');
            return;
        }

        if ($this->model->findByEmail($email) !== null) {
            $this->app->redirect('/inscription');
            return;
        }

        $this->model->createUser($nom, $email, $motDePasse);

        $this->setFlash('success', 'Votre compte a été créé. Vous pouvez maintenant vous connecter.');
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
        $user = $this->model->findByEmail($email);

        // Message identique que le compte existe ou non (anti-énumération).
        $this->setFlash(
            'success',
            "Si un compte existe avec cet e-mail, un lien de réinitialisation a été généré."
        );

        if ($user !== null) {
            $token = $this->model->createPasswordReset((int) $user['id']);

            // Aucun envoi d'e-mail n'est configuré : en développement, on affiche le lien.
            // En production, ce lien devra être envoyé par e-mail et jamais affiché.
            $this->setFlashLink('/reinitialisation/' . $token);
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

    /** @param array{type:string,message:string,link?:string} $flash */
    private function setFlash(string $type, string $message): void
    {
        $this->session->set('flash', [
            'type' => $type,
            'message' => $message,
        ]);
    }

    private function setFlashLink(string $link): void
    {
        $flash = $this->session->get('flash');
        if (is_array($flash)) {
            $flash['link'] = $link;
            $this->session->set('flash', $flash);
        }
    }

    /** @return array{type:string,message:string,link?:string}|null */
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

        return $result;
    }
}
