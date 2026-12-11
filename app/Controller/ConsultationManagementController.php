<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ConsultationModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\Session;

/**
 * Gestion des demandes de consultation (gestionnaire et admin).
 */
final class ConsultationManagementController
{
    private const CSRF_SESSION_KEY = 'consultation_manage_csrf';
    private const FLASH_SESSION_KEY = 'consultation_manage_flash';

    public function __construct(
        private Engine $app,
        private ConsultationModel $model,
        private Session $session,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            ConsultationModel::allowedSorts(),
            'date_souhaitee',
            'asc'
        );

        $status = $query->enum('status', ConsultationModel::STATUSES, '');
        $from = $this->validDate($query->string('from'));
        $to = $this->validDate($query->string('to'));

        $result = $this->model->getConsultations($query, $status, $from, $to);
        $result['statuses'] = ConsultationModel::STATUSES;
        $result['counts'] = $this->model->statusCounts();
        $result['total_all'] = array_sum($result['counts']);
        $result['flash'] = $this->pullFlash() ?? $this->pullGenericFlash();
        $result['csrf_token'] = $this->csrfToken();

        $this->app->render('consultations/manage_index', $result);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $consultation = $this->model->findDetailed((int) $id);

        if ($consultation === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $this->app->render('consultations/manage_show', [
            'consultation' => $consultation,
            'flash' => $this->pullFlash() ?? $this->pullGenericFlash(),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function updateStatus($id): void
    {
        $consultationId = (int) $id;

        if (!$this->hasValidCsrfToken()) {
            $this->setFlash('error', 'Le formulaire a expiré. Aucune modification effectuée.');
            $this->redirectToDetail($consultationId);
            return;
        }

        $data = $this->app->request()->data;
        $action = $this->requestString($data->action ?? null);

        if ($action === 'confirm') {
            $this->confirm($consultationId, $data);
        } elseif ($action === 'cancel') {
            $this->cancel($consultationId, $data);
        } elseif ($action === 'complete') {
            $this->complete($consultationId);
        } else {
            $this->setFlash('error', "L'action demandée est invalide.");
        }

        $this->redirectToDetail($consultationId);
    }

    /** @param mixed $data */
    private function confirm(int $id, $data): void
    {
        $date = $this->parseAppointment($this->requestString($data->date_confirmee ?? null));
        $notes = $this->requestString($data->notes ?? null);

        if ($date === null) {
            $this->setFlash('error', 'Choisissez une date et une heure valides, à venir.');
            return;
        }

        if (strlen($notes) > 1000) {
            $this->setFlash('error', 'La note interne ne peut pas dépasser 1000 caractères.');
            return;
        }

        if ($this->model->confirm($id, $date, $notes)) {
            $this->setFlash('success', 'La consultation a été confirmée.');
        } else {
            $this->setFlash('error', 'Cette demande ne peut plus être confirmée.');
        }
    }

    /** @param mixed $data */
    private function cancel(int $id, $data): void
    {
        $reason = $this->requestString($data->motif_annulation ?? null);

        if ($reason === '') {
            $this->setFlash('error', "Indiquez le motif de l'annulation.");
            return;
        }

        if (strlen($reason) > 500) {
            $this->setFlash('error', "Le motif d'annulation ne peut pas dépasser 500 caractères.");
            return;
        }

        if ($this->model->cancel($id, $reason)) {
            $this->setFlash('success', 'La consultation a été annulée.');
        } else {
            $this->setFlash('error', 'Cette demande ne peut plus être annulée.');
        }
    }

    private function complete(int $id): void
    {
        if ($this->model->complete($id)) {
            $this->setFlash('success', 'La consultation a été marquée comme terminée.');
        } else {
            $this->setFlash('error', 'Seule une consultation confirmée peut être terminée.');
        }
    }

    private function redirectToDetail(int $id): void
    {
        $this->app->redirect('/gestion/consultations/' . $id, 303);
    }

    /** Accepte la valeur d'un champ datetime-local et retourne un datetime SQL. */
    private function parseAppointment(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $normalized = str_replace('T', ' ', $value);
        $date = \DateTimeImmutable::createFromFormat('Y-m-d H:i', substr($normalized, 0, 16));

        if ($date === false) {
            return null;
        }

        $errors = \DateTimeImmutable::getLastErrors();
        if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }

        if ($date < new \DateTimeImmutable('now')) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    /** @param mixed $value */
    private function validDate($value): string
    {
        $date = is_scalar($value) ? trim((string) $value) : '';
        if ($date === '') {
            return '';
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '';
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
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

    /**
     * Message générique de connexion, affiché à l'arrivée sur la gestion.
     *
     * @return array{type: string, message: string}|null
     */
    private function pullGenericFlash(): ?array
    {
        $flash = $this->session->get('flash');
        $this->session->delete('flash');

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return [
            'type' => (string) $flash['type'],
            'message' => (string) $flash['message'],
        ];
    }
}
