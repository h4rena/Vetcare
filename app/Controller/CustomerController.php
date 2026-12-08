<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use flight\Engine;

class CustomerController
{
    public function __construct(
        private Engine $app,
        private CustomerModel $model,
    ) {}

    public function index(): void
    {
        $q = $this->app->request()->query['q'] ?? '';
        $sort = $this->app->request()->query['sort'] ?? 'id';
        $dir = $this->app->request()->query['dir'] ?? 'desc';
        $page = (int) ($this->app->request()->query['page'] ?? 1);

        $result = $this->model->paginate((string) $q, (string) $sort, (string) $dir, $page, 10);

        $this->app->render('customers/index', $result);
    }
}
