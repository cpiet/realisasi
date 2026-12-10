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
                item_group TEXT NULL,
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

        // Auto-migrate item_group column for existing databases and backfill from header rows
        $cols = $pdo->query('PRAGMA table_info(rkakl_items)')->fetchAll();
        $hasGroup = false;
        foreach ($cols as $col) {
            if (($col['name'] ?? '') === 'item_group') {
                $hasGroup = true;
                break;
            }
        }
        if (!$hasGroup) {
            $pdo->exec('ALTER TABLE rkakl_items ADD COLUMN item_group TEXT NULL;');
            self::backfillItemGroups($pdo);
        }
    }

    private static function backfillItemGroups(PDO $pdo): void
    {
        $rows = $pdo->query('
            SELECT id, snapshot_id, kdprogram, kdgiat, kdoutput, kdsoutput, kdkmpnen, kdskmpnen, kdakun, nmitem, volkeg, satkeg, hargasat, jumlah
            FROM rkakl_items
            ORDER BY snapshot_id ASC, kdprogram ASC, kdgiat ASC, kdoutput ASC, kdsoutput ASC, kdkmpnen ASC, kdskmpnen ASC, kdakun ASC, CAST(noitem AS INTEGER) ASC, id ASC
        ')->fetchAll();

        $currentBlock = '';
        $currentGroup = '';
        $upd = $pdo->prepare('UPDATE rkakl_items SET item_group = ? WHERE id = ?');
        $delIds = [];

        $pdo->beginTransaction();
        try {
            foreach ($rows as $r) {
                $block = $r['snapshot_id'] . '|' . $r['kdprogram'] . '|' . $r['kdgiat'] . '|' . $r['kdoutput'] . '|' . $r['kdsoutput'] . '|' . $r['kdkmpnen'] . '|' . $r['kdskmpnen'] . '|' . $r['kdakun'];
                if ($block !== $currentBlock) {
                    $currentBlock = $block;
                    $currentGroup = '';
                }

                $isHeader = ((float)$r['jumlah'] == 0.0 && (float)$r['volkeg'] == 0.0 && (float)$r['hargasat'] == 0.0 && trim((string)$r['satkeg']) === '');
                if ($isHeader) {
                    $currentGroup = trim((string)$r['nmitem']);
                    $delIds[] = (int)$r['id'];
                } elseif ($currentGroup !== '') {
                    $upd->execute([$currentGroup, (int)$r['id']]);
                }
            }

            if (!empty($delIds)) {
                $chunks = array_chunk($delIds, 200);
                foreach ($chunks as $chunk) {
                    $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                    $pdo->prepare("DELETE FROM rkakl_items WHERE id IN ({$placeholders})")->execute($chunk);
                }
                $pdo->exec('UPDATE rkakl_snapshots SET item_count = (SELECT COUNT(*) FROM rkakl_items WHERE rkakl_items.snapshot_id = rkakl_snapshots.id)');
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
}
