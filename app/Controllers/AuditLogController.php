<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;

class AuditLogController
{
    public function index(Request $request): string
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Admin or manager access required.');
        }

        $perPage = 50;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value('SELECT COUNT(*) FROM audit_logs');
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $logs = Database::fetchAll(
            'SELECT al.*, u.name AS user_name
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            []
        );

        return view('audit-logs/index', [
            'title' => 'Audit Log',
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ]);
    }
}