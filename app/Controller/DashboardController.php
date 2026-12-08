<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\DashboardModel;
use flight\Engine;
use flight\Session;

final class DashboardController
{
    public function __construct(
        private Engine $app,
        private DashboardModel $model,
        private Session $session,
    ) {}

    public function index(): void
    {
        $user = $this->session->get('user');
        if (!is_array($user) || ($user['role'] ?? null) !== 'admin') {
            $this->app->response()->status(403);
            $this->app->render('errors/403');
            return;
        }

        $this->app->render('dashboard/index', $this->model->overview());
    }
}