<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use App\Utils\ListQuery;
use flight\Engine;

final class AuditLogController
{
    public function __construct(
        private Engine $app,
        private AuditLogModel $model,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            ['created_at', 'id', 'action', 'user_email'],
            'created_at',
            'desc',
            ListQuery::DEFAULT_PER_PAGE
        );

        $action = $this->requestString($this->app->request()->query['action'] ?? null);
        $user = $this->requestString($this->app->request()->query['user'] ?? null);
        $dateFrom = $this->requestString($this->app->request()->query['date_from'] ?? null);
        $dateTo = $this->requestString($this->app->request()->query['date_to'] ?? null);

        $result = $this->model->search($query, $action, $user, $dateFrom, $dateTo);
        $this->app->render('admin/audit_log', $result);
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
