<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\OrderModel;
use App\Utils\ListQuery;
use flight\Engine;

class OrderController
{
    public function __construct(
        private Engine $app,
        private OrderModel $model,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            OrderModel::allowedSorts(),
            'id',
            'desc',
            ListQuery::DEFAULT_PER_PAGE
        );
        $status = $query->enum('status', OrderModel::STATUSES, '');

        $result = $this->model->getOrders($query, $status);
        $result['statuses'] = OrderModel::STATUSES;

        $this->app->render('orders/index', $result);
    }
}
