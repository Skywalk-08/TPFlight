<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AdminAuditLogController
{
    private Engine $app;
    private AuditLogModel $auditLogs;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->auditLogs = new AuditLogModel($db);
        $this->session = $session;
    }

    public function index(): void
    {
        if (empty($this->session->get('user_id'))) {
            $this->app->redirect('/auth/login');
            return;
        }
        if ($this->session->get('user_role') !== 'admin') {
            $this->app->halt(403, 'Accès réservé à l’administrateur.', false);
            return;
        }

        $query = $this->app->request()->query;
        $action = substr(trim((string) ($query->action ?? '')), 0, 100);
        $userId = filter_var($query->user_id ?? null, FILTER_VALIDATE_INT);
        $userId = $userId !== false && $userId > 0 ? $userId : null;
        $dateFrom = $this->validDate((string) ($query->date_from ?? ''));
        $dateTo = $this->validDate((string) ($query->date_to ?? ''));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $filters = [
            'action' => $action,
            'user_id' => $userId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
        $perPage = 20;
        $total = $this->auditLogs->countEntries($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($query->page ?? 1)), $totalPages);

        $this->app->render('admin/journal', [
            'entries' => $this->auditLogs->findEntries($filters, $perPage, ($page - 1) * $perPage),
            'actions' => $this->auditLogs->findActions(),
            'users' => $this->auditLogs->findUsers(),
            'filters' => $filters,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'sidebarRole' => 'admin',
            'activeNav' => 'audit-log',
        ]);
    }

    private function validDate(string $date): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }

        return $parsed->format('Y-m-d') === $date ? $date : '';
    }
}
