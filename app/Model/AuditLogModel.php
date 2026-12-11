<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
use flight\database\SimplePdo;
use PDO;

class AuditLogModel
{
    public function __construct(private SimplePdo $db) {}

    public function log(
        ?int $userId,
        ?string $userEmail,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null,
        ?string $ipAddress = null
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_log (user_id, user_email, action, entity_type, entity_id, details, ip_address)
             VALUES (:user_id, :user_email, :action, :entity_type, :entity_id, :details, :ip_address)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':user_email' => $userEmail,
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':details' => $details,
            ':ip_address' => $ipAddress,
        ]);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, action: string, user: string, date_from: string, date_to: string, actions: list<string>}
     */
    public function search(ListQuery $query, string $action, string $user, string $dateFrom, string $dateTo): array
    {
        $conditions = [];
        $params = [];

        if ($query->q !== '') {
            $conditions[] = '(action LIKE :q1 OR COALESCE(user_email, \'\') LIKE :q2 OR COALESCE(details, \'\') LIKE :q3)';
            $like = '%' . $query->q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if ($action !== '') {
            $conditions[] = 'action = :action';
            $params[':action'] = $action;
        }
        if ($user !== '') {
            $conditions[] = '(COALESCE(user_email, \'\') LIKE :user OR CAST(user_id AS TEXT) = :user_exact)';
            $params[':user'] = '%' . $user . '%';
            $params[':user_exact'] = $user;
        }
        if ($this->isValidDate($dateFrom)) {
            $conditions[] = 'date(created_at) >= date(:date_from)';
            $params[':date_from'] = $dateFrom;
        }
        if ($this->isValidDate($dateTo)) {
            $conditions[] = 'date(created_at) <= date(:date_to)';
            $params[':date_to'] = $dateTo;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $sortMap = [
            'id' => 'id',
            'created_at' => 'created_at',
            'action' => 'action',
            'user_email' => 'user_email',
        ];
        $orderBy = $sortMap[$query->sort] ?? 'created_at';
        $dir = $query->sqlDir();

        $result = Paginator::paginate(
            $this->db,
            'SELECT COUNT(*) FROM audit_log' . $where,
            'SELECT id, user_id, user_email, action, entity_type, entity_id, details, ip_address, created_at FROM audit_log'
                . $where . ' ORDER BY ' . $orderBy . ' ' . $dir . ', id DESC',
            $params,
            $query->page,
            $query->perPage
        );

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'action' => $action,
            'user' => $user,
            'date_from' => $this->isValidDate($dateFrom) ? $dateFrom : '',
            'date_to' => $this->isValidDate($dateTo) ? $dateTo : '',
            'actions' => $this->distinctActions(),
        ];
    }

    /** @return list<string> */
    public function distinctActions(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT action FROM audit_log ORDER BY action ASC');
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $actions = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_string($row) && $row !== '') {
                $actions[] = $row;
            }
        }
        return $actions;
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return false;
        }
        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }
}
