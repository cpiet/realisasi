<?php

namespace App\Filters;

use App\Models\AccessLogModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AccessLogFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // No-op before request
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (is_cli()) {
            return;
        }

        $uri = trim($request->getUri()->getPath(), '/');
        if ($uri === '') {
            $uri = 'dashboard';
        }

        // Skip noisy AJAX polling / static assets / auth endpoints handled explicitly in Auth controller
        $skipPrefixes = [
            'api/dashboard-data',
            'api/kegiatan/search',
            'akun/api/search',
            'auth/process',
            'logout',
            'assets/',
            'css/',
            'js/',
            'images/',
        ];
        foreach ($skipPrefixes as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                return;
            }
        }
        if (preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|woff2?|map)$/i', $uri)) {
            return;
        }

        $method = strtoupper($request->getMethod());
        $status = $response->getStatusCode();
        $session = session();
        $isLoggedIn = (bool)$session->get('is_logged_in');

        $eventType = $method === 'POST' ? 'action' : 'pageview';
        if ($status === 403) {
            $eventType = 'denied';
        }

        AccessLogModel::record([
            'user_id'      => $isLoggedIn ? (int)$session->get('user_id') : null,
            'username'     => $isLoggedIn ? (string)$session->get('username') : 'publik',
            'name'         => $isLoggedIn ? (string)$session->get('name') : 'Pengunjung Publik',
            'role'         => $isLoggedIn ? (string)$session->get('role') : 'guest',
            'event_type'   => $eventType,
            'method'       => $method,
            'uri'          => $uri,
            'query_string' => $request->getUri()->getQuery(),
            'ip_address'   => AccessLogModel::resolveClientIp($request),
            'user_agent'   => (string)$request->getUserAgent(),
            'status_code'  => $status,
            'description'  => $this->describeRequest($method, $uri, $status),
        ]);
    }

    private function describeRequest(string $method, string $uri, int $status): string
    {
        $map = [
            'dashboard'                 => 'Membuka Dashboard Monitoring Pimpinan',
            'login'                     => 'Membuka Halaman Login',
            'panduan'                   => 'Membuka Buku Panduan (Manual Book)',
            'sbm'                       => 'Membuka Referensi Standar Biaya (SBM)',
            'akun'                      => 'Membuka Kamus Kode Akun Belanja',
            'kegiatan'                  => 'Membuka Rincian Akun & Realisasi Kegiatan',
            'kegiatan/uraian'           => 'Membuka Daftar Uraian Kegiatan',
            'admin/pagu'                => 'Membuka Pagu DIPA & Target RPD',
            'admin/rpa'                 => 'Membuka Lembar Kerja RPA',
            'admin/rkakl'               => 'Membuka Rincian Kertas Kerja (RKAKL)',
            'admin/rkakl/upload'        => 'Mengunggah / Merevisi ADK RKAKL',
            'admin/rkakl-archive'       => 'Membuka Arsip & Komparasi RKAKL',
            'admin/realisasi'           => 'Membuka Input Cepat Realisasi SP2D',
            'admin/realisasi/update-cell' => 'Memperbarui Nominal Sel Realisasi SP2D',
            'admin/import'              => 'Membuka Import File LRA Excel',
            'admin/ikpa'                => 'Membuka Scorecard Kinerja IKPA',
            'admin/users'               => 'Membuka Kelola Pengguna & Hak Akses',
            'admin/settings'            => 'Membuka Pengaturan & Backup Sistem',
            'admin/logs'                => 'Membuka Log Aktivitas & Akses',
        ];

        if (isset($map[$uri])) {
            return $map[$uri];
        }
        if (str_starts_with($uri, 'admin/users/update-modules/')) {
            return 'Memperbarui Hak Akses Modul Pengguna';
        }
        if (str_starts_with($uri, 'admin/rpa/import')) {
            return 'Mengimpor Dokumen RPA';
        }
        if (str_starts_with($uri, 'admin/rpa/detail/')) {
            return 'Melihat Detail Akun RPA';
        }
        if ($status === 403) {
            return 'Akses Ditolak (403) ke ' . $uri;
        }

        return ($method === 'POST' ? 'Mengirim data ke ' : 'Mengakses ') . $uri;
    }
}
