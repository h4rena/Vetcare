<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ConsultationModel;
use flight\Engine;
use flight\Session;

/**
 * Parcours public de demande de consultation (sans compte obligatoire).
 */
final class ConsultationController
{
    private const CSRF_SESSION_KEY = 'consultation_form_csrf';
    private const FLASH_SESSION_KEY = 'consultation_flash';

    public function __construct(
        private Engine $app,
        private ConsultationModel $model,
        private Session $session,
    ) {}

    public function create(): void
    {
        $this->renderForm($this->emptyValues(), []);
    }

    public function store(): void
    {
        $values = $this->formValues();
        $errors = $this->validate($values);

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
            $this->renderForm($values, $errors, 403);
            return;
        }

        if ($this->isHoneypotFilled()) {
            $errors['form'] = 'La demande est invalide.';
        }

        if ($errors !== []) {
            $this->renderForm($values, $errors, 422);
            return;
        }

        $reference = $this->model->requestConsultation($values);

        $this->session->set(self::FLASH_SESSION_KEY, [
            'reference' => $reference,
            'nom' => trim($values['prenom'] . ' ' . $values['nom']),
            'num' => $values['num'],
        ]);

        $this->app->redirect('/consultations/merci', 303);
    }

    public function confirmation(): void
    {
        $flash = $this->pullFlash();
        if ($flash === null) {
            $this->app->redirect('/consultations', 303);
            return;
        }

        $this->app->render('consultations/confirmation', ['flash' => $flash]);
    }

    public function suivi(): void
    {
        $this->renderSuivi(['reference' => '', 'num' => ''], [], null);
    }

    public function lookup(): void
    {
        $data = $this->app->request()->data;
        $values = [
            'reference' => $this->requestString($data->reference ?? null),
            'num' => $this->requestString($data->num ?? null),
        ];
        $errors = [];

        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
            $this->renderSuivi($values, $errors, null, 403);
            return;
        }

        $reference = (int) $values['reference'];
        if ($reference <= 0) {
            $errors['reference'] = 'La référence de la demande est obligatoire.';
        }

        $phone = ConsultationModel::normalizePhone($values['num']);
        if (strlen($phone) < 6 || strlen($phone) > 20) {
            $errors['num'] = 'Le numéro de téléphone est invalide.';
        }

        if ($errors !== []) {
            $this->renderSuivi($values, $errors, null, 422);
            return;
        }

        $result = $this->model->findForCustomer($reference, $phone);
        if ($result === null) {
            $errors['lookup'] = 'Aucune demande ne correspond à cette référence et à ce téléphone.';
        }

        $this->renderSuivi($values, $errors, $result);
    }

    /**
     * @param array{reference: string, num: string} $values
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $result
     */
    private function renderSuivi(array $values, array $errors, ?array $result, int $status = 200): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $this->app->render('consultations/suivi', [
            'values' => $values,
            'errors' => $errors,
            'result' => $result,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /**
     * @param array{
     *   nom: string, prenom: string, num: string, adresse: string,
     *   animal_nom: string, animal_type: string, animal_naissance: string,
     *   animal_poids: string, animal_sexe: string,
     *   motif: string, date_souhaitee: string
     * } $values
     * @param array<string, string> $errors
     */
    private function renderForm(array $values, array $errors, int $status = 200): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $this->app->render('consultations/form', [
            'values' => $values,
            'errors' => $errors,
            'animal_types' => $this->model->animalTypes(),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /**
     * @return array{
     *   nom: string, prenom: string, num: string, adresse: string,
     *   animal_nom: string, animal_type: string, animal_naissance: string,
     *   animal_poids: string, animal_sexe: string,
     *   motif: string, date_souhaitee: string
     * }
     */
    private function emptyValues(): array
    {
        return [
            'nom' => '',
            'prenom' => '',
            'num' => '',
            'adresse' => '',
            'animal_nom' => '',
            'animal_type' => '',
            'animal_naissance' => '',
            'animal_poids' => '',
            'animal_sexe' => '',
            'motif' => '',
            'date_souhaitee' => '',
        ];
    }

    /**
     * @return array{
     *   nom: string, prenom: string, num: string, adresse: string,
     *   animal_nom: string, animal_type: string, animal_naissance: string,
     *   animal_poids: string, animal_sexe: string,
     *   motif: string, date_souhaitee: string
     * }
     */
    private function formValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom' => $this->requestString($data->nom ?? null),
            'prenom' => $this->requestString($data->prenom ?? null),
            'num' => $this->requestString($data->num ?? null),
            'adresse' => $this->requestString($data->adresse ?? null),
            'animal_nom' => $this->requestString($data->animal_nom ?? null),
            'animal_type' => $this->requestString($data->animal_type ?? null),
            'animal_naissance' => $this->requestString($data->animal_naissance ?? null),
            'animal_poids' => $this->requestString($data->animal_poids ?? null),
            'animal_sexe' => $this->requestString($data->animal_sexe ?? null),
            'motif' => $this->requestString($data->motif ?? null),
            'date_souhaitee' => $this->requestString($data->date_souhaitee ?? null),
        ];
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @param array{
     *   nom: string, prenom: string, num: string, adresse: string,
     *   animal_nom: string, animal_type: string, animal_naissance: string,
     *   animal_poids: string, animal_sexe: string,
     *   motif: string, date_souhaitee: string
     * } $values
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        $textFields = [
            'nom' => ['Nom', 255, true],
            'prenom' => ['Prénom', 255, true],
            'adresse' => ['Adresse', 255, false],
            'animal_nom' => ["Nom de l'animal", 255, true],
            'motif' => ['Motif de la consultation', 1000, true],
        ];
        foreach ($textFields as $field => [$label, $maximumLength, $required]) {
            $error = $this->textError($values[$field], $label, $maximumLength, $required);
            if ($error !== null) {
                $errors[$field] = $error;
            }
        }

        $phone = ConsultationModel::normalizePhone($values['num']);
        if ($values['num'] === '') {
            $errors['num'] = 'Le téléphone est obligatoire.';
        } elseif (strlen($phone) < 6 || strlen($phone) > 20) {
            $errors['num'] = 'Le téléphone doit contenir entre 6 et 20 chiffres.';
        }

        $typeId = (int) $values['animal_type'];
        if ($typeId <= 0) {
            $errors['animal_type'] = "Le type d'animal est obligatoire.";
        } elseif (!$this->model->animalTypeExists($typeId)) {
            $errors['animal_type'] = "Le type d'animal sélectionné est invalide.";
        }

        $birthDate = $this->parseDate($values['animal_naissance']);
        if ($values['animal_naissance'] === '') {
            $errors['animal_naissance'] = 'La date de naissance est obligatoire.';
        } elseif ($birthDate === null) {
            $errors['animal_naissance'] = 'La date de naissance est invalide.';
        } elseif ($birthDate > new \DateTimeImmutable('today')) {
            $errors['animal_naissance'] = 'La date de naissance ne peut pas être dans le futur.';
        }

        if ($values['animal_poids'] === '') {
            $errors['animal_poids'] = 'Le poids est obligatoire.';
        } elseif (!is_numeric($values['animal_poids']) || (float) $values['animal_poids'] <= 0) {
            $errors['animal_poids'] = 'Le poids doit être un nombre positif.';
        }

        if (!in_array($values['animal_sexe'], ['M', 'F'], true)) {
            $errors['animal_sexe'] = 'Le sexe est obligatoire.';
        }

        $wantedDate = $this->parseDate($values['date_souhaitee']);
        if ($values['date_souhaitee'] === '') {
            $errors['date_souhaitee'] = 'La date souhaitée est obligatoire.';
        } elseif ($wantedDate === null) {
            $errors['date_souhaitee'] = 'La date souhaitée est invalide.';
        } elseif ($wantedDate < new \DateTimeImmutable('today')) {
            $errors['date_souhaitee'] = 'La date souhaitée ne peut pas être dans le passé.';
        }

        return $errors;
    }

    private function textError(string $value, string $label, int $maximumLength, bool $required): ?string
    {
        if ($value === '') {
            return $required ? $label . ' est obligatoire.' : null;
        }

        $length = preg_match_all('/./us', $value);
        if ($length === false) {
            return $label . ' contient des caractères invalides.';
        }
        if ($length > $maximumLength) {
            return $label . ' ne peut pas dépasser ' . $maximumLength . ' caractères.';
        }

        return null;
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
    }

    private function isHoneypotFilled(): bool
    {
        return $this->requestString($this->app->request()->data->website ?? null) !== '';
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

    /** @return array{reference: int, nom: string, num: string}|null */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get(self::FLASH_SESSION_KEY);
        $this->session->delete(self::FLASH_SESSION_KEY);

        if (!is_array($flash) || !isset($flash['reference'], $flash['nom'], $flash['num'])) {
            return null;
        }

        return [
            'reference' => (int) $flash['reference'],
            'nom' => (string) $flash['nom'],
            'num' => (string) $flash['num'],
        ];
    }
}
