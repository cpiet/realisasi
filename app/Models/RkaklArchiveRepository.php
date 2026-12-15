<?php

namespace App\Models;

use App\Libraries\RkaklArchiveDb;
use PDO;

/**
 * RkaklArchiveRepository
 *
 * Manages versioned RKAKL ADK snapshots, audit logs, cross-year executive comparisons,
 * multi-keyword item search, and revision diffing.
 */
class RkaklArchiveRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = RkaklArchiveDb::pdo();
    }

    public function saveSnapshot(
        array $parsed,
        string $mode,
        string $revisionLabel,
        string $sourceFilename,
        ?string $pdfFilename,
        string $notes,
        string $actor
    ): int {
        $year = (int)$parsed['year'];
        $totals = $parsed['totals'];
        $items = $parsed['items'];
        $now = date('Y-m-d H:i:s');

        $this->pdo->beginTransaction();
        try {
            $existingLatest = $this->pdo->prepare('SELECT * FROM rkakl_snapshots WHERE year = ? AND is_latest = 1 LIMIT 1');
            $existingLatest->execute([$year]);
            $current = $existingLatest->fetch();

            $prevTotal = $current ? (float)$current['total_pagu'] : 0.0;
            $action = $current ? ($mode === 'overwrite_latest' ? 'overwrite_latest' : 'upload_revision') : 'upload_new';

            if ($current && $mode === 'overwrite_latest') {
                $snapshotId = (int)$current['id'];
                $finalPdf = $pdfFilename ?: ($current['pdf_filename'] ?? null);

                $this->pdo->prepare('DELETE FROM rkakl_items WHERE snapshot_id = ?')->execute([$snapshotId]);
                $stmt = $this->pdo->prepare('
                    UPDATE rkakl_snapshots
                    SET revision_label = ?, source_filename = ?, pdf_filename = ?, satker_code = ?,
                        total_51 = ?, total_52 = ?, total_53 = ?, total_other = ?, total_pagu = ?,
                        total_blokir = ?, item_count = ?, notes = ?, uploaded_by = ?, created_at = ?
                    WHERE id = ?
                ');
                $stmt->execute([
                    $revisionLabel,
                    $sourceFilename,
                    $finalPdf,
                    $parsed['satker_code'],
                    $totals['51'],
                    $totals['52'],
                    $totals['53'],
                    $totals['other'],
                    $totals['all'],
                    $totals['blokir'],
                    count($items),
                    $notes,
                    $actor,
                    $now,
                    $snapshotId,
                ]);
            } else {
                if ($current) {
                    $this->pdo->prepare('UPDATE rkakl_snapshots SET is_latest = 0 WHERE year = ?')->execute([$year]);
                }

                $stmt = $this->pdo->prepare('
                    INSERT INTO rkakl_snapshots (
                        year, revision_label, source_filename, pdf_filename, satker_code, is_latest,
                        total_51, total_52, total_53, total_other, total_pagu, total_blokir,
                        item_count, notes, uploaded_by, created_at
                    ) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $year,
                    $revisionLabel,
                    $sourceFilename,
                    $pdfFilename,
                    $parsed['satker_code'],
                    $totals['51'],
                    $totals['52'],
                    $totals['53'],
                    $totals['other'],
                    $totals['all'],
                    $totals['blokir'],
                    count($items),
                    $notes,
                    $actor,
                    $now,
                ]);
                $snapshotId = (int)$this->pdo->lastInsertId();
            }

            $itemStmt = $this->pdo->prepare('
                INSERT INTO rkakl_items (
                    snapshot_id, year, kdprogram, kdgiat, kdoutput, kdsoutput, ursoutput,
                    kdkmpnen, urkmpnen, kdskmpnen, urskmpnen, kdakun, jenis_belanja,
                    noitem, nmitem, volkeg, satkeg, hargasat, jumlah, rphblokir, item_group, item_key
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');

            foreach ($items as $it) {
                $itemStmt->execute([
                    $snapshotId,
                    $year,
                    $it['kdprogram'],
                    $it['kdgiat'],
                    $it['kdoutput'],
                    $it['kdsoutput'],
                    $it['ursoutput'],
                    $it['kdkmpnen'],
                    $it['urkmpnen'],
                    $it['kdskmpnen'],
                    $it['urskmpnen'],
                    $it['kdakun'],
                    $it['jenis_belanja'],
                    $it['noitem'],
                    $it['nmitem'],
                    $it['volkeg'],
                    $it['satkeg'],
                    $it['hargasat'],
                    $it['jumlah'],
                    $it['rphblokir'],
                    $it['item_group'] ?? null,
                    $it['item_key'],
                ]);
            }

            $logStmt = $this->pdo->prepare('
                INSERT INTO rkakl_logs (year, snapshot_id, action, revision_label, prev_total, new_total, notes, actor, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $logStmt->execute([
                $year,
                $snapshotId,
                $action,
                $revisionLabel,
                $prevTotal,
                $totals['all'],
                $notes ?: ($sourceFilename . ' (' . count($items) . ' item)'),
                $actor,
                $now,
            ]);

            $this->pdo->commit();
            return $snapshotId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function setLatestSnapshot(int $snapshotId, string $actor): bool
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rkakl_snapshots WHERE id = ?');
        $stmt->execute([$snapshotId]);
        $target = $stmt->fetch();
        if (!$target) {
            return false;
        }

        $year = (int)$target['year'];
        $curStmt = $this->pdo->prepare('SELECT total_pagu FROM rkakl_snapshots WHERE year = ? AND is_latest = 1 LIMIT 1');
        $curStmt->execute([$year]);
        $prevTotal = (float)($curStmt->fetchColumn() ?: 0);

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE rkakl_snapshots SET is_latest = 0 WHERE year = ?')->execute([$year]);
            $this->pdo->prepare('UPDATE rkakl_snapshots SET is_latest = 1 WHERE id = ?')->execute([$snapshotId]);
            $this->pdo->prepare('
                INSERT INTO rkakl_logs (year, snapshot_id, action, revision_label, prev_total, new_total, notes, actor, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([
                $year,
                $snapshotId,
                'set_latest',
                $target['revision_label'],
                $prevTotal,
                (float)$target['total_pagu'],
                'Mengaktifkan kembali versi arsip #' . $snapshotId,
                $actor,
                date('Y-m-d H:i:s'),
            ]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteSnapshot(int $snapshotId, string $actor): bool
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rkakl_snapshots WHERE id = ?');
        $stmt->execute([$snapshotId]);
        $target = $stmt->fetch();
        if (!$target) {
            return false;
        }

        $year = (int)$target['year'];
        $wasLatest = (int)$target['is_latest'] === 1;

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM rkakl_snapshots WHERE id = ?')->execute([$snapshotId]);
            if ($wasLatest) {
                $next = $this->pdo->prepare('SELECT id FROM rkakl_snapshots WHERE year = ? ORDER BY id DESC LIMIT 1');
                $next->execute([$year]);
                $nextId = $next->fetchColumn();
                if ($nextId) {
                    $this->pdo->prepare('UPDATE rkakl_snapshots SET is_latest = 1 WHERE id = ?')->execute([$nextId]);
                }
            }
            $this->pdo->prepare('
                INSERT INTO rkakl_logs (year, snapshot_id, action, revision_label, prev_total, new_total, notes, actor, created_at)
                VALUES (?, NULL, ?, ?, ?, 0, ?, ?, ?)
            ')->execute([
                $year,
                'delete',
                $target['revision_label'],
                (float)$target['total_pagu'],
                'Menghapus snapshot #' . $snapshotId . ' (' . $target['source_filename'] . ')',
                $actor,
                date('Y-m-d H:i:s'),
            ]);
            $this->pdo->commit();

            if (!empty($target['pdf_filename'])) {
                $pdfPath = WRITEPATH . 'uploads/rkakl_pdfs/' . $target['pdf_filename'];
                if (is_file($pdfPath)) {
                    @unlink($pdfPath);
                }
            }
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return list<array<string, mixed>> */
    public function getYearlyComparison(): array
    {
        $rows = $this->pdo->query('
            SELECT * FROM rkakl_snapshots
            WHERE is_latest = 1
            ORDER BY year ASC
        ')->fetchAll();

        $prevTotal = null;
        foreach ($rows as &$r) {
            $tot = (float)$r['total_pagu'];
            if ($prevTotal !== null && $prevTotal > 0) {
                $r['diff_total'] = $tot - $prevTotal;
                $r['diff_pct'] = (($tot - $prevTotal) / $prevTotal) * 100;
            } else {
                $r['diff_total'] = null;
                $r['diff_pct'] = null;
            }
            $prevTotal = $tot;
        }
        unset($r);

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public function getAllSnapshots(): array
    {
        return $this->pdo->query('
            SELECT * FROM rkakl_snapshots
            ORDER BY year DESC, is_latest DESC, id DESC
        ')->fetchAll();
    }

    public function getSnapshot(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rkakl_snapshots WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function getLogs(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rkakl_logs ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed> */
    public function getFilterOptions(): array
    {
        $years = $this->pdo->query('SELECT DISTINCT year FROM rkakl_snapshots ORDER BY year DESC')->fetchAll(PDO::FETCH_COLUMN);
        $accounts = $this->pdo->query('
            SELECT DISTINCT i.kdakun
            FROM rkakl_items i
            JOIN rkakl_snapshots s ON s.id = i.snapshot_id
            WHERE s.is_latest = 1 AND i.kdakun != ""
            ORDER BY i.kdakun ASC
        ')->fetchAll(PDO::FETCH_COLUMN);
        $giats = $this->pdo->query('
            SELECT DISTINCT i.kdgiat
            FROM rkakl_items i
            JOIN rkakl_snapshots s ON s.id = i.snapshot_id
            WHERE s.is_latest = 1 AND i.kdgiat != ""
            ORDER BY i.kdgiat ASC
        ')->fetchAll(PDO::FETCH_COLUMN);

        return [
            'years'    => $years,
            'accounts' => $accounts,
            'giats'    => $giats,
        ];
    }

    /**
     * Search items across years or within a specific snapshot.
     * Supports multi-keyword OR queries separated by comma (,) or semicolon (;).
     *
     * @return array{
     *   summary: array{total_items: int, total_jumlah: float, total_blokir: float, by_year: list<array<string, mixed>>},
     *   rows: list<array<string, mixed>>
     * }
     */
    public function searchItems(array $filters, int $limit = 250, int $offset = 0): array
    {
        $where = [];
        $params = [];

        $snapshotId = (int)($filters['snapshot_id'] ?? 0);
        if ($snapshotId > 0) {
            $where[] = 'i.snapshot_id = ?';
            $params[] = $snapshotId;
        } else {
            $where[] = 's.is_latest = 1';
        }

        $year = trim((string)($filters['year'] ?? ''));
        if ($year !== '' && $year !== 'all') {
            $where[] = 'i.year = ?';
            $params[] = (int)$year;
        }

        $jenis = trim((string)($filters['jenis'] ?? ''));
        if ($jenis !== '' && $jenis !== 'all') {
            $where[] = 'i.jenis_belanja = ?';
            $params[] = $jenis;
        }

        $kdakun = trim((string)($filters['kdakun'] ?? ''));
        if ($kdakun !== '' && $kdakun !== 'all') {
            $where[] = 'i.kdakun LIKE ?';
            $params[] = $kdakun . '%';
        }

        $kdgiat = trim((string)($filters['kdgiat'] ?? ''));
        if ($kdgiat !== '' && $kdgiat !== 'all') {
            $where[] = 'i.kdgiat = ?';
            $params[] = $kdgiat;
        }

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $terms = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $q))));
            if (!empty($terms)) {
                $orClauses = [];
                foreach ($terms as $term) {
                    $like = '%' . mb_strtolower($term, 'UTF-8') . '%';
                    $orClauses[] = '(
                        LOWER(i.nmitem) LIKE ? OR
                        LOWER(COALESCE(i.item_group, "")) LIKE ? OR
                        LOWER(i.ursoutput) LIKE ? OR
                        LOWER(i.urkmpnen) LIKE ? OR
                        LOWER(i.urskmpnen) LIKE ? OR
                        LOWER(i.kdakun) LIKE ? OR
                        LOWER(i.kdgiat) LIKE ? OR
                        LOWER(i.kdoutput) LIKE ? OR
                        LOWER(i.kdsoutput) LIKE ?
                    )';
                    array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
                }
                $where[] = '(' . implode(' OR ', $orClauses) . ')';
            }
        }

        $whereSql = implode(' AND ', $where);
        $baseFrom = 'FROM rkakl_items i JOIN rkakl_snapshots s ON s.id = i.snapshot_id WHERE ' . $whereSql;

        // Per-year summary
        $sumStmt = $this->pdo->prepare("
            SELECT i.year, COUNT(*) AS item_count, COALESCE(SUM(i.jumlah), 0) AS total_jumlah, COALESCE(SUM(i.rphblokir), 0) AS total_blokir
            {$baseFrom}
            GROUP BY i.year
            ORDER BY i.year ASC
        ");
        $sumStmt->execute($params);
        $byYear = $sumStmt->fetchAll();

        $totalItems = 0;
        $totalJumlah = 0.0;
        $totalBlokir = 0.0;
        foreach ($byYear as $by) {
            $totalItems += (int)$by['item_count'];
            $totalJumlah += (float)$by['total_jumlah'];
            $totalBlokir += (float)$by['total_blokir'];
        }

        $sql = "
            SELECT i.*, s.revision_label, s.is_latest
            {$baseFrom}
            ORDER BY i.year DESC, i.jumlah DESC, i.id ASC
        ";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
        }
        $rowStmt = $this->pdo->prepare($sql);
        $rowStmt->execute($params);
        $rows = $rowStmt->fetchAll();

        return [
            'summary' => [
                'total_items'  => $totalItems,
                'total_jumlah' => $totalJumlah,
                'total_blokir' => $totalBlokir,
                'by_year'      => $byYear,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Compare two snapshots by item_key.
     *
     * @return array<string, mixed>
     */
    public function diffSnapshots(int $snapAId, int $snapBId): array
    {
        $snapA = $this->getSnapshot($snapAId);
        $snapB = $this->getSnapshot($snapBId);
        if (!$snapA || !$snapB) {
            return ['error' => 'Snapshot pembanding tidak ditemukan.'];
        }

        $itemsA = $this->groupItemsByKey($snapAId);
        $itemsB = $this->groupItemsByKey($snapBId);

        $added = [];
        $removed = [];
        $changed = [];

        foreach ($itemsB as $key => $b) {
            if (!isset($itemsA[$key])) {
                $added[] = $b;
            } else {
                $a = $itemsA[$key];
                $delta = $b['jumlah'] - $a['jumlah'];
                if (abs($delta) >= 1 || abs($b['volkeg'] - $a['volkeg']) >= 0.001) {
                    $changed[] = [
                        'kdgiat'    => $b['kdgiat'],
                        'kdakun'    => $b['kdakun'],
                        'nmitem'    => $b['nmitem'],
                        'urskmpnen' => $b['urskmpnen'],
                        'vol_a'     => $a['volkeg'],
                        'vol_b'     => $b['volkeg'],
                        'satkeg'    => $b['satkeg'],
                        'jumlah_a'  => $a['jumlah'],
                        'jumlah_b'  => $b['jumlah'],
                        'delta'     => $delta,
                    ];
                }
            }
        }

        foreach ($itemsA as $key => $a) {
            if (!isset($itemsB[$key])) {
                $removed[] = $a;
            }
        }

        usort($changed, fn($x, $y) => abs($y['delta']) <=> abs($x['delta']));
        usort($added, fn($x, $y) => $y['jumlah'] <=> $x['jumlah']);
        usort($removed, fn($x, $y) => $y['jumlah'] <=> $x['jumlah']);

        return [
            'snap_a'  => $snapA,
            'snap_b'  => $snapB,
            'added'   => $added,
            'removed' => $removed,
            'changed' => $changed,
        ];
    }

    /**
     * Get all revision snapshots for a given fiscal year, latest first.
     *
     * @return list<array<string, mixed>>
     */
    public function getSnapshotsByYear(int $year): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rkakl_snapshots WHERE year = ? ORDER BY is_latest DESC, id DESC');
        $stmt->execute([$year]);
        return $stmt->fetchAll();
    }

    /**
     * Fetch all RKAKL items for a snapshot ordered by SAKTI hierarchy.
     *
     * @return list<array<string, mixed>>
     */
    public function getSnapshotItems(int $snapshotId, string $jenis = 'all'): array
    {
        $sql = 'SELECT * FROM rkakl_items WHERE snapshot_id = ?';
        $params = [$snapshotId];
        if (in_array($jenis, ['51', '52', '53'], true)) {
            $sql .= ' AND jenis_belanja = ?';
            $params[] = $jenis;
        }
        $sql .= ' ORDER BY kdprogram ASC, kdgiat ASC, kdoutput ASC, kdsoutput ASC, kdkmpnen ASC, kdskmpnen ASC, kdakun ASC, CAST(noitem AS INTEGER) ASC, id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string, array<string, mixed>> */
    private function groupItemsByKey(int $snapshotId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rkakl_items WHERE snapshot_id = ?');
        $stmt->execute([$snapshotId]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $k = $row['item_key'];
            if (!isset($map[$k])) {
                $map[$k] = [
                    'kdgiat'    => $row['kdgiat'],
                    'kdakun'    => $row['kdakun'],
                    'nmitem'    => $row['nmitem'],
                    'urskmpnen' => $row['urskmpnen'],
                    'satkeg'    => $row['satkeg'],
                    'volkeg'    => (float)$row['volkeg'],
                    'jumlah'    => (float)$row['jumlah'],
                ];
            } else {
                $map[$k]['volkeg'] += (float)$row['volkeg'];
                $map[$k]['jumlah'] += (float)$row['jumlah'];
            }
        }
        return $map;
    }
}
