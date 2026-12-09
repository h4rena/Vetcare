<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ProductModel;
use App\Utils\ListQuery;
use flight\Engine;

class ProductController
{
    public function __construct(
        private Engine $app,
        private ProductModel $model,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            ProductModel::allowedSorts(),
            'id',
            'desc',
            ListQuery::DEFAULT_PER_PAGE
        );
        $category = max(0, $query->int('category', 0));

        $result = $this->model->getProduct($query, $category);
        $result['categories'] = $this->model->categories();

        $this->app->render('products/index', $result);
    }
}