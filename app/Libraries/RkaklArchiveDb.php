<?php

namespace App\Libraries;

use PDO;

/**
 * RkaklArchiveDb
 *
 * Standalone SQLite database for multi-year RKAKL ADK archives,
 * revision snapshots, and cross-year executive analytics.
 */
class RkaklArchiveDb
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dbPath = WRITEPATH . 'database/rkakl_archive.sqlite';
        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA foreign_keys = ON;');

        self::ensureSchema($pdo);
        self::$pdo = $pdo;

        return $pdo;
    }

    private static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rkakl_snapshots (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                year INTEGER NOT NULL,
                revision_label TEXT NOT NULL,
                source_filename TEXT NOT NULL,
                pdf_filename TEXT NULL,
                satker_code TEXT NOT NULL DEFAULT '642321',
                is_latest INTEGER NOT NULL DEFAULT 1,
                total_51 REAL NOT NULL DEFAULT 0,
                total_52 REAL NOT NULL DEFAULT 0,
                total_53 REAL NOT NULL DEFAULT 0,
                total_other REAL NOT NULL DEFAULT 0,
                total_pagu REAL NOT NULL DEFAULT 0,
                total_blokir REAL NOT NULL DEFAULT 0,
                item_count INTEGER NOT NULL DEFAULT 0,
                notes TEXT NULL,
                uploaded_by TEXT NULL,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS rkakl_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                snapshot_id INTEGER NOT NULL,
                year INTEGER NOT NULL,
                kdprogram TEXT,
                kdgiat TEXT,
                kdoutput TEXT,
                kdsoutput TEXT,
                ursoutput TEXT,
                kdkmpnen TEXT,
                urkmpnen TEXT,
                kdskmpnen TEXT,
                urskmpnen TEXT,
                kdakun TEXT,
                jenis_belanja TEXT,
                noitem TEXT,
                nmitem TEXT,
                volkeg REAL DEFAULT 0,
                satkeg TEXT,
                hargasat REAL DEFAULT 0,
                jumlah REAL DEFAULT 0,
                rphblokir REAL DEFAULT 0,
                item_key TEXT,
                FOREIGN KEY (snapshot_id) REFERENCES rkakl_snapshots(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS rkakl_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                year INTEGER NOT NULL,
                snapshot_id INTEGER NULL,
                action TEXT NOT NULL,
                revision_label TEXT,
                prev_total REAL DEFAULT 0,
                new_total REAL DEFAULT 0,
                notes TEXT,
                actor TEXT,
                created_at TEXT NOT NULL
            );

            CREATE INDEX IF NOT EXISTS idx_rkakl_snap_year_latest ON rkakl_snapshots(year, is_latest);
            CREATE INDEX IF NOT EXISTS idx_rkakl_items_snap ON rkakl_items(snapshot_id);
            CREATE INDEX IF NOT EXISTS idx_rkakl_items_year ON rkakl_items(year);
            CREATE INDEX IF NOT EXISTS idx_rkakl_items_akun ON rkakl_items(kdakun);
            CREATE INDEX IF NOT EXISTS idx_rkakl_items_jenis ON rkakl_items(jenis_belanja);
            CREATE INDEX IF NOT EXISTS idx_rkakl_items_key ON rkakl_items(item_key);
        ");
    }
}
