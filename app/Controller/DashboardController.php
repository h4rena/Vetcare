<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\DashboardModel;
use App\Model\UserPreferenceModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\Session;
use DateTimeImmutable;

final class DashboardController
{
    public function __construct(
        private Engine $app,
        private DashboardModel $model,
        private Session $session,
        private ?UserPreferenceModel $preferences = null,
    ) {}

    public function index(): void
    {
        $user = $this->session->get('user');
        if (!is_array($user) || ($user['role'] ?? null) !== 'admin') {
            $this->app->response()->status(403);
            $this->app->render('errors/403');
            return;
        }

        $query = ListQuery::fromRequest($this->app->request()->query, []);
        $today = new DateTimeImmutable('today');
        $defaultFrom = $today->modify('first day of this month')->setTime(0, 0);
        $fromValue = $query->string('from');
        $toValue = $query->string('to');
        $from = $fromValue === '' ? null : $this->parseDate($fromValue);
        $to = $toValue === '' ? null : $this->parseDate($toValue);
        $periodError = null;

        if ($fromValue !== '' && $from === null) {
            $periodError = 'La date de début est invalide.';
        } elseif ($toValue !== '' && $to === null) {
            $periodError = 'La date de fin est invalide.';
        }

        $from = $from ?? $defaultFrom;
        $to = $to ?? $today;

        if ($periodError === null && $from > $to) {
            $periodError = 'La date de début doit précéder ou égaler la date de fin.';
        } elseif ($periodError === null && (int) $from->diff($to)->format('%a') > 365) {
            $periodError = 'La période sélectionnée ne peut pas dépasser 366 jours.';
        }

        if ($periodError !== null) {
            $from = $defaultFrom;
            $to = $today;
        }

        $overview = $this->model->overview($from, $to, $today);
        $overview['period_start'] = $from->format('Y-m-d');
        $overview['period_end'] = $to->format('Y-m-d');
        $overview['period_error'] = $periodError;
        $overview['flash'] = $this->pullFlash();
        $notificationsEnabled = true;
        if ($this->preferences !== null && is_numeric($user['id'] ?? null)) {
            $notificationsEnabled = $this->preferences->find((int) $user['id'])['notifications_enabled'];
        }
        $overview['low_stock_products'] = $notificationsEnabled ? $this->model->lowStockProducts() : [];
        $overview['late_orders'] = $notificationsEnabled ? $this->model->lateOrders($today) : [];

        $this->app->render('dashboard/index', $overview);
    }

    /** @return array{type: string, message: string}|null */
    private function pullFlash(): ?array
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

    private function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $date;
    }
}