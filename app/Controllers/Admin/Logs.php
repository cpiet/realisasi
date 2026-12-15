<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AccessLogModel;

class Logs extends BaseController
{
    public function index()
    {
        AccessLogModel::ensureTable();
        $model = new AccessLogModel();

        $filters = [
            'q'          => trim((string)$this->request->getGet('q')),
            'event_type' => trim((string)$this->request->getGet('event_type')) ?: 'all',
            'role'       => trim((string)$this->request->getGet('role')) ?: 'all',
            'date_from'  => trim((string)$this->request->getGet('date_from')),
            'date_to'    => trim((string)$this->request->getGet('date_to')),
        ];

        $builder = $this->applyFilters($model, $filters);
        $logs = $builder->orderBy('id', 'DESC')->findAll(250);

        $today = date('Y-m-d');
        $db = \Config\Database::connect();
        $todayStats = [
            'total'        => (int)$db->table('access_logs')->where('created_at >=', $today . ' 00:00:00')->countAllResults(),
            'logins'       => (int)$db->table('access_logs')->where('created_at >=', $today . ' 00:00:00')->whereIn('event_type', ['login_pin', 'login_password'])->countAllResults(),
            'failed'       => (int)$db->table('access_logs')->where('created_at >=', $today . ' 00:00:00')->whereIn('event_type', ['login_failed', 'denied'])->countAllResults(),
            'unique_ips'   => (int)$db->query('SELECT COUNT(DISTINCT ip_address) AS c FROM access_logs WHERE created_at >= ?', [$today . ' 00:00:00'])->getRow('c'),
        ];

        return view('admin/logs/index', [
            'title'       => 'Log Aktivitas & Akses Pengguna — SIMRAN',
            'isFluid'     => true,
            'logs'        => $logs,
            'filters'     => $filters,
            'today_stats' => $todayStats,
        ]);
    }

    public function exportCsv()
    {
        AccessLogModel::ensureTable();
        $model = new AccessLogModel();

        $filters = [
            'q'          => trim((string)$this->request->getGet('q')),
            'event_type' => trim((string)$this->request->getGet('event_type')) ?: 'all',
            'role'       => trim((string)$this->request->getGet('role')) ?: 'all',
            'date_from'  => trim((string)$this->request->getGet('date_from')),
            'date_to'    => trim((string)$this->request->getGet('date_to')),
        ];

        $logs = $this->applyFilters($model, $filters)->orderBy('id', 'DESC')->findAll(2000);

        $fh = fopen('php://temp', 'w+');
        fputcsv($fh, ['ID', 'Waktu', 'Username', 'Nama', 'Role', 'Tipe Event', 'Method', 'URI', 'Query', 'IP Address', 'Perangkat', 'Status HTTP', 'Keterangan']);
        foreach ($logs as $row) {
            fputcsv($fh, [
                $row['id'],
                $row['created_at'],
                $row['username'],
                $row['name'],
                $row['role'],
                $row['event_type'],
                $row['method'],
                $row['uri'],
                $row['query_string'],
                $row['ip_address'],
                AccessLogModel::parseDeviceLabel($row['user_agent'] ?? ''),
                $row['status_code'],
                $row['description'],
            ]);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="simran_access_logs_' . date('Ymd_His') . '.csv"')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }

    public function prune()
    {
        AccessLogModel::ensureTable();
        $days = max(7, (int)($this->request->getPost('days') ?? 90));
        $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $db = \Config\Database::connect();
        $db->table('access_logs')->where('created_at <', $cutoff)->delete();
        $deleted = $db->affectedRows();

        return redirect()->to(base_url('admin/logs'))->with('success', "Berhasil membersihkan {$deleted} log aktivitas yang lebih lama dari {$days} hari.");
    }

    private function applyFilters(AccessLogModel $model, array $filters): AccessLogModel
    {
        if ($filters['event_type'] !== 'all') {
            if ($filters['event_type'] === 'login_success') {
                $model->whereIn('event_type', ['login_pin', 'login_password']);
            } else {
                $model->where('event_type', $filters['event_type']);
            }
        }

        if ($filters['role'] !== 'all') {
            $model->where('role', $filters['role']);
        }

        if ($filters['date_from'] !== '') {
            $model->where('created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if ($filters['date_to'] !== '') {
            $model->where('created_at <=', $filters['date_to'] . ' 23:59:59');
        }

        if ($filters['q'] !== '') {
            $q = $filters['q'];
            $model->groupStart()
                ->like('username', $q)
                ->orLike('name', $q)
                ->orLike('ip_address', $q)
                ->orLike('uri', $q)
                ->orLike('description', $q)
                ->groupEnd();
        }

        return $model;
    }
}
