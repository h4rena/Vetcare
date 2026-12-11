<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ProductModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\Session;

class ProductController
{
    public function __construct(
        private Engine $app,
        private ProductModel $model,
        private Session $session,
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
        $result['csrf_token'] = $this->csrfToken();

        $this->app->render('products/index', $result);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $product = $this->model->detail((int) $id);

        if ($product === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $this->app->render('products/show', [
            'product' => $product,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get(CartController::CSRF_SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(CartController::CSRF_SESSION_KEY, $token);
        }

        return $token;
    }
}