<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['username', 'password_hash', 'name', 'role', 'module_permissions', 'login_token', 'is_active', 'last_login_at'];
    protected $useTimestamps    = true;

    /**
     * Daftar modul yang dapat diatur aksesnya per pengguna.
     */
    public const MODULES = [
        'rpa'           => 'RPA — Lihat Lembar Kerja',
        'rpa_import'    => 'RPA — Import / Revisi Dokumen',
        'rkakl'         => 'RKAKL — Lihat Rincian Kertas Kerja',
        'rkakl_upload'  => 'RKAKL — Upload & Revisi ADK',
        'pagu'          => 'Pagu DIPA & Target RPD',
        'rkakl_archive' => 'Arsip & Komparasi RKAKL',
        'kegiatan'      => 'Kegiatan & Uraian Kegiatan',
        'realisasi'     => 'Input Cepat Realisasi SP2D',
        'import_lra'    => 'Import File LRA Excel',
        'ikpa'          => 'Kinerja IKPA Kemenkeu',
        'sbm_admin'     => 'Kelola Regulasi SBM',
    ];

    /** @var array<int, array<string, mixed>|null> */
    private static array $userCache = [];
    private static bool $columnChecked = false;

    public static function ensurePermissionsColumn(): void
    {
        if (self::$columnChecked) {
            return;
        }
        self::$columnChecked = true;
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('module_permissions', 'users')) {
                $db->query('ALTER TABLE users ADD COLUMN module_permissions TEXT NULL');
            }
        } catch (\Throwable $e) {
            // Ignore if already exists or read-only
        }
    }

    /**
     * Default modules when module_permissions is NULL (backward compatible).
     *
     * @return list<string>
     */
    public static function defaultModulesForRole(string $role): array
    {
        $role = strtolower($role);
        if ($role === 'admin') {
            return array_keys(self::MODULES);
        }
        if ($role === 'operator') {
            return ['rpa', 'rpa_import', 'rkakl', 'rkakl_upload', 'pagu', 'rkakl_archive', 'kegiatan', 'realisasi', 'import_lra', 'ikpa'];
        }
        // pimpinan / viewer
        return ['rpa', 'rkakl', 'rkakl_archive', 'kegiatan'];
    }

    /**
     * @return list<string>
     */
    public static function parseUserModules(array $user): array
    {
        $role = strtolower((string)($user['role'] ?? ''));
        if ($role === 'admin') {
            return array_keys(self::MODULES);
        }

        $raw = $user['module_permissions'] ?? null;
        if ($raw === null || $raw === '') {
            return self::defaultModulesForRole($role);
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return self::defaultModulesForRole($role);
        }

        return array_values(array_intersect($decoded, array_keys(self::MODULES)));
    }

    public static function currentUserCan(string $module): bool
    {
        $session = session();
        if (!$session->get('is_logged_in')) {
            return false;
        }

        $role = strtolower((string)$session->get('role'));
        if ($role === 'admin') {
            return true;
        }

        $userId = (int)$session->get('user_id');
        if ($userId <= 0) {
            return false;
        }

        self::ensurePermissionsColumn();

        if (!array_key_exists($userId, self::$userCache)) {
            $model = new self();
            self::$userCache[$userId] = $model->find($userId);
        }

        $user = self::$userCache[$userId];
        if (!$user || (int)($user['is_active'] ?? 0) !== 1) {
            return false;
        }

        $allowed = self::parseUserModules($user);
        return in_array($module, $allowed, true);
    }

    /**
     * Generate 6-digit random numeric PIN unik
     */
    public function generateUniquePin(int $digits = 6): string
    {
        do {
            $min = (int)(10 ** ($digits - 1));
            $max = (int)((10 ** $digits) - 1);
            $pin = (string)random_int($min, $max);
        } while ($this->where('login_token', $pin)->countAllResults() > 0);

        return $pin;
    }

    /**
     * Backward-compatible token generator (mengembalikan 6-digit PIN numerik)
     */
    public function generateUniqueToken(): string
    {
        return $this->generateUniquePin(6);
    }
}
