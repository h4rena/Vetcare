<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\OrderModel;
use flight\Engine;

class OrderController
{
    public function __construct(
        private Engine $app,
        private OrderModel $model,
    ) {}

    public function index(): void
    {
        $q = $this->app->request()->query['q'] ?? '';
        $sort = $this->app->request()->query['sort'] ?? 'id';
        $dir = $this->app->request()->query['dir'] ?? 'desc';
        $page = (int) ($this->app->request()->query['page'] ?? 1);
        $status = (string) ($this->app->request()->query['status'] ?? '');

        $result = $this->model->paginate((string) $q, (string) $sort, (string) $dir, $page, 10, $status);
        $result['statuses'] = OrderModel::STATUSES;

        $this->app->render('orders/index', $result);
    }
}
