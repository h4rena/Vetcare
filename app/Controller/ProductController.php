<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ProductModel;
use flight\Engine;

class ProductController
{
    public function __construct(
        private Engine $app,
        private ProductModel $model,
    ) {}

    public function index(): void
    {
        $q = $this->app->request()->query['q'] ?? '';
        $sort = $this->app->request()->query['sort'] ?? 'id';
        $dir = $this->app->request()->query['dir'] ?? 'desc';
        $page = (int) ($this->app->request()->query['page'] ?? 1);
        $category = (int) ($this->app->request()->query['category'] ?? 0);

        $result = $this->model->paginate((string) $q, (string) $sort, (string) $dir, $page, 10, $category);
        $result['categories'] = $this->model->categories();

        $this->app->render('products/index', $result);
    }
}
