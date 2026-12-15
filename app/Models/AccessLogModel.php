<?php

namespace App\Models;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Model;

class AccessLogModel extends Model
{
    protected $table            = 'access_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'username',
        'name',
        'role',
        'event_type',
        'method',
        'uri',
        'query_string',
        'ip_address',
        'user_agent',
        'status_code',
        'description',
        'created_at',
    ];
    protected $useTimestamps = false;

    private static bool $tableEnsured = false;

    public static function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }
        self::$tableEnsured = true;

        try {
            $db = \Config\Database::connect();
            $db->query("
                CREATE TABLE IF NOT EXISTS access_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NULL,
                    username VARCHAR(100) NULL,
                    name VARCHAR(150) NULL,
                    role VARCHAR(50) NULL,
                    event_type VARCHAR(40) NOT NULL,
                    method VARCHAR(10) NOT NULL,
                    uri VARCHAR(255) NOT NULL,
                    query_string VARCHAR(255) NULL,
                    ip_address VARCHAR(64) NOT NULL,
                    user_agent VARCHAR(255) NULL,
                    status_code INTEGER NOT NULL DEFAULT 200,
                    description VARCHAR(255) NULL,
                    created_at DATETIME NOT NULL
                )
            ");
            $db->query('CREATE INDEX IF NOT EXISTS idx_access_logs_created_at ON access_logs(created_at)');
            $db->query('CREATE INDEX IF NOT EXISTS idx_access_logs_ip ON access_logs(ip_address)');
            $db->query('CREATE INDEX IF NOT EXISTS idx_access_logs_username ON access_logs(username)');
        } catch (\Throwable $e) {
            // Ignore to avoid breaking requests
        }
    }

    public static function resolveClientIp(RequestInterface $request): string
    {
        $cfIp = trim((string)$request->getHeaderLine('CF-Connecting-IP'));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }

        $xff = trim((string)$request->getHeaderLine('X-Forwarded-For'));
        if ($xff !== '') {
            $first = trim(explode(',', $xff)[0]);
            if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP)) {
                return $first;
            }
        }

        return (string)$request->getIPAddress();
    }

    public static function record(array $data): void
    {
        try {
            self::ensureTable();
            $model = new self();
            $model->insert([
                'user_id'      => $data['user_id'] ?? null,
                'username'     => isset($data['username']) ? mb_substr((string)$data['username'], 0, 100) : null,
                'name'         => isset($data['name']) ? mb_substr((string)$data['name'], 0, 150) : null,
                'role'         => isset($data['role']) ? mb_substr((string)$data['role'], 0, 50) : null,
                'event_type'   => mb_substr((string)($data['event_type'] ?? 'pageview'), 0, 40),
                'method'       => mb_substr((string)($data['method'] ?? 'GET'), 0, 10),
                'uri'          => mb_substr((string)($data['uri'] ?? '/'), 0, 255),
                'query_string' => isset($data['query_string']) && $data['query_string'] !== '' ? mb_substr((string)$data['query_string'], 0, 255) : null,
                'ip_address'   => mb_substr((string)($data['ip_address'] ?? '0.0.0.0'), 0, 64),
                'user_agent'   => isset($data['user_agent']) ? mb_substr((string)$data['user_agent'], 0, 255) : null,
                'status_code'  => (int)($data['status_code'] ?? 200),
                'description'  => isset($data['description']) ? mb_substr((string)$data['description'], 0, 255) : null,
                'created_at'   => $data['created_at'] ?? date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Never fail the main request due to logging
        }
    }

    public static function parseDeviceLabel(?string $ua): string
    {
        $ua = (string)$ua;
        if ($ua === '') {
            return 'Tidak diketahui';
        }

        $browser = 'Browser';
        if (str_contains($ua, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($ua, 'Chrome/') && !str_contains($ua, 'Edg/')) {
            $browser = 'Chrome';
        } elseif (str_contains($ua, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome/')) {
            $browser = 'Safari';
        } elseif (str_contains($ua, 'curl/')) {
            $browser = 'cURL';
        }

        $os = 'Desktop';
        if (str_contains($ua, 'Android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) {
            $os = 'iOS';
        } elseif (str_contains($ua, 'Windows')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'Linux')) {
            $os = 'Linux';
        }

        return $browser . ' • ' . $os;
    }
}
