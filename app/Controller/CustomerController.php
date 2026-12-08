<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use App\Utils\ListQuery;
use flight\Engine;

class CustomerController
{
    public function __construct(
        private Engine $app,
        private CustomerModel $model,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            CustomerModel::allowedSorts(),
            'id',
            'desc',
            10
        );

        $result = $this->model->paginate($query);

        $this->app->render('customers/index', $result);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $detail = $this->model->detail((int) $id);

        if ($detail === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $this->app->render('customers/show', $detail);
    }
}
