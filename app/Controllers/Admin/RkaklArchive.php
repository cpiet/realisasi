<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RkaklArchiveRepository;
use App\Services\RkaklAdkParser;
use App\Services\RkaklPdfParser;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RkaklArchive extends BaseController
{
    private RkaklArchiveRepository $repo;

    public function __construct()
    {
        $this->repo = new RkaklArchiveRepository();
    }

    public function index()
    {
        $filters = [
            'q'           => trim((string)$this->request->getGet('q')),
            'year'        => trim((string)$this->request->getGet('year')) ?: 'all',
            'jenis'       => trim((string)$this->request->getGet('jenis')) ?: 'all',
            'kdakun'      => trim((string)$this->request->getGet('kdakun')) ?: 'all',
            'kdgiat'      => trim((string)$this->request->getGet('kdgiat')) ?: 'all',
            'snapshot_id' => (int)$this->request->getGet('snapshot_id'),
        ];

        $hasActiveFilter = $filters['q'] !== ''
            || $filters['year'] !== 'all'
            || $filters['jenis'] !== 'all'
            || $filters['kdakun'] !== 'all'
            || $filters['kdgiat'] !== 'all'
            || $filters['snapshot_id'] > 0;

        $searchResult = $this->repo->searchItems($filters, 300, 0);

        return view('admin/rkakl_archive/index', [
            'title'             => 'Arsip & Komparasi RKAKL Multi-Tahun — SIMRAN',
            'isFluid'           => true,
            'filters'           => $filters,
            'has_active_filter' => $hasActiveFilter,
            'comparison'        => $this->repo->getYearlyComparison(),
            'snapshots'         => $this->repo->getAllSnapshots(),
            'logs'              => $this->repo->getLogs(40),
            'filter_options'    => $this->repo->getFilterOptions(),
            'search_result'     => $searchResult,
        ]);
    }

    public function inspect()
    {
        $adkFile = $this->request->getFile('adk_file');
        if (!$adkFile || !$adkFile->isValid()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'File ADK tidak valid.',
                'csrf'    => csrf_hash(),
            ]);
        }

        try {
            $ext = strtolower((string)$adkFile->getClientExtension());
            if ($ext === 'pdf') {
                $parser = new RkaklPdfParser();
                $parsed = $parser->parsePdf($adkFile->getTempName());
            } else {
                $parser = new RkaklAdkParser();
                $parsed = $parser->parseArchive($adkFile->getTempName());
            }
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
                'csrf'    => csrf_hash(),
            ]);
        }

        $existing = null;
        foreach ($this->repo->getYearlyComparison() as $snap) {
            if ((int)$snap['year'] === (int)$parsed['year']) {
                $existing = [
                    'id'             => (int)$snap['id'],
                    'revision_label' => $snap['revision_label'],
                    'total_pagu'     => (float)$snap['total_pagu'],
                    'created_at'     => $snap['created_at'],
                ];
                break;
            }
        }

        return $this->response->setJSON([
            'success'         => true,
            'year'            => $parsed['year'],
            'satker_code'     => $parsed['satker_code'],
            'item_count'      => count($parsed['items']),
            'totals'          => $parsed['totals'],
            'existing_latest' => $existing,
            'csrf'            => csrf_hash(),
        ]);
    }

    public function upload()
    {
        $adkFile = $this->request->getFile('adk_file');
        if (!$adkFile || !$adkFile->isValid()) {
            return redirect()->back()->with('error', 'Pilih file ADK SAKTI (.s24/.s25/.s26/.s27 atau .zip) yang valid.');
        }

        $mode = $this->request->getPost('upload_mode') === 'overwrite_latest' ? 'overwrite_latest' : 'new_revision';
        $revisionLabel = trim((string)$this->request->getPost('revision_label'));
        $notes = trim((string)$this->request->getPost('notes'));
        $actor = (string)(session()->get('name') ?? session()->get('username') ?? 'Admin');

        $tmpPath = $adkFile->getTempName();
        $origName = $adkFile->getClientName();
        $ext = strtolower((string)$adkFile->getClientExtension());

        try {
            if ($ext === 'pdf') {
                $parser = new RkaklPdfParser();
                $parsed = $parser->parsePdf($tmpPath);
            } else {
                $parser = new RkaklAdkParser();
                $parsed = $parser->parseArchive($tmpPath);
            }
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal memproses file RKAKL: ' . $e->getMessage());
        }

        if ($revisionLabel === '') {
            $revisionLabel = 'RKAKL T.A. ' . $parsed['year'] . ' (' . date('d/m/Y H:i') . ')';
        }

        // Handle PDF archiving (either uploaded as main file or optional attachment)
        $pdfStoredName = null;
        $pdfDir = WRITEPATH . 'uploads/rkakl_pdfs';
        if ($ext === 'pdf') {
            if (!is_dir($pdfDir)) {
                mkdir($pdfDir, 0775, true);
            }
            $pdfStoredName = 'rkakl_' . $parsed['year'] . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.pdf';
            $adkFile->move($pdfDir, $pdfStoredName);
        } else {
            $pdfFile = $this->request->getFile('pdf_file');
            if ($pdfFile && $pdfFile->isValid() && strtolower($pdfFile->getClientExtension()) === 'pdf') {
                if (!is_dir($pdfDir)) {
                    mkdir($pdfDir, 0775, true);
                }
                $pdfStoredName = 'rkakl_' . $parsed['year'] . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.pdf';
                $pdfFile->move($pdfDir, $pdfStoredName);
            }
        }

        $snapshotId = $this->repo->saveSnapshot(
            $parsed,
            $mode,
            $revisionLabel,
            $origName,
            $pdfStoredName,
            $notes,
            $actor
        );

        $totFormatted = 'Rp ' . number_format($parsed['totals']['all'], 0, ',', '.');
        $modeText = $mode === 'overwrite_latest' ? 'menimpa versi aktif' : 'disimpan sebagai revisi baru';

        return redirect()->to(base_url('admin/rkakl-archive'))
            ->with('success', "RKAKL T.A. {$parsed['year']} ({$revisionLabel}) berhasil {$modeText}: " . count($parsed['items']) . " item belanja, total {$totFormatted} (ID #{$snapshotId}).");
    }

    public function uploadManual()
    {
        $year = (int)$this->request->getPost('year');
        if ($year < 2000 || $year > 2099) {
            return redirect()->back()->with('error', 'Tahun anggaran tidak valid.');
        }

        $cleanNum = static fn($v) => (float)preg_replace('/[^0-9]/', '', (string)$v);
        $t51 = $cleanNum($this->request->getPost('total_51'));
        $t52 = $cleanNum($this->request->getPost('total_52'));
        $t53 = $cleanNum($this->request->getPost('total_53'));
        $all = $t51 + $t52 + $t53;

        $mode = $this->request->getPost('upload_mode') === 'overwrite_latest' ? 'overwrite_latest' : 'new_revision';
        $revisionLabel = trim((string)$this->request->getPost('revision_label')) ?: ('RKAKL Manual T.A. ' . $year);
        $notes = trim((string)$this->request->getPost('notes'));
        $actor = (string)(session()->get('name') ?? session()->get('username') ?? 'Admin');

        $pdfStoredName = null;
        $origName = 'Input_Manual_' . $year;
        $pdfFile = $this->request->getFile('pdf_file');
        if ($pdfFile && $pdfFile->isValid() && strtolower($pdfFile->getClientExtension()) === 'pdf') {
            $pdfDir = WRITEPATH . 'uploads/rkakl_pdfs';
            if (!is_dir($pdfDir)) {
                mkdir($pdfDir, 0775, true);
            }
            $origName = $pdfFile->getClientName();
            $pdfStoredName = 'rkakl_' . $year . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.pdf';
            $pdfFile->move($pdfDir, $pdfStoredName);
        }

        $parsed = [
            'year'        => $year,
            'satker_code' => '642321',
            'totals'      => [
                '51'     => $t51,
                '52'     => $t52,
                '53'     => $t53,
                'other'  => 0.0,
                'all'    => $all,
                'blokir' => 0.0,
            ],
            'items' => [],
        ];

        $snapshotId = $this->repo->saveSnapshot($parsed, $mode, $revisionLabel, $origName, $pdfStoredName, $notes, $actor);
        return redirect()->to(base_url('admin/rkakl-archive'))
            ->with('success', "Ringkasan RKAKL T.A. {$year} ({$revisionLabel}) berhasil disimpan: Rp " . number_format($all, 0, ',', '.') . " (ID #{$snapshotId}).");
    }

    public function setLatest(int $id)
    {
        $actor = (string)(session()->get('name') ?? session()->get('username') ?? 'Admin');
        if ($this->repo->setLatestSnapshot($id, $actor)) {
            return redirect()->to(base_url('admin/rkakl-archive'))->with('success', "Versi arsip #{$id} berhasil diaktifkan sebagai versi terbaru.");
        }
        return redirect()->to(base_url('admin/rkakl-archive'))->with('error', 'Versi arsip tidak ditemukan.');
    }

    public function delete(int $id)
    {
        $actor = (string)(session()->get('name') ?? session()->get('username') ?? 'Admin');
        if ($this->repo->deleteSnapshot($id, $actor)) {
            return redirect()->to(base_url('admin/rkakl-archive'))->with('success', "Snapshot arsip #{$id} berhasil dihapus.");
        }
        return redirect()->to(base_url('admin/rkakl-archive'))->with('error', 'Snapshot tidak ditemukan.');
    }

    public function downloadPdf(int $id)
    {
        $snap = $this->repo->getSnapshot($id);
        if (!$snap || empty($snap['pdf_filename'])) {
            return redirect()->back()->with('error', 'Lampiran PDF tidak tersedia untuk arsip ini.');
        }

        $path = WRITEPATH . 'uploads/rkakl_pdfs/' . basename($snap['pdf_filename']);
        if (!is_file($path)) {
            return redirect()->back()->with('error', 'File PDF tidak ditemukan di penyimpanan server.');
        }

        return $this->response->download($path, null)->setFileName('RKAKL_' . $snap['year'] . '_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', $snap['revision_label']) . '.pdf');
    }

    public function diff()
    {
        $snapA = (int)$this->request->getGet('snap_a');
        $snapB = (int)$this->request->getGet('snap_b');
        $snapshots = $this->repo->getAllSnapshots();

        if ($snapA === 0 && $snapB === 0 && count($snapshots) >= 2) {
            $snapB = (int)$snapshots[0]['id'];
            $snapA = (int)$snapshots[1]['id'];
        }

        $diffData = ($snapA > 0 && $snapB > 0) ? $this->repo->diffSnapshots($snapA, $snapB) : null;

        return view('admin/rkakl_archive/diff', [
            'title'     => 'Bandingkan Revisi / Tahun RKAKL — SIMRAN',
            'snapshots' => $snapshots,
            'snap_a'    => $snapA,
            'snap_b'    => $snapB,
            'diff'      => $diffData,
        ]);
    }

    public function exportExcel()
    {
        $filters = [
            'q'           => trim((string)$this->request->getGet('q')),
            'year'        => trim((string)$this->request->getGet('year')) ?: 'all',
            'jenis'       => trim((string)$this->request->getGet('jenis')) ?: 'all',
            'kdakun'      => trim((string)$this->request->getGet('kdakun')) ?: 'all',
            'kdgiat'      => trim((string)$this->request->getGet('kdgiat')) ?: 'all',
            'snapshot_id' => (int)$this->request->getGet('snapshot_id'),
        ];

        $result = $this->repo->searchItems($filters, 0, 0);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Arsip RKAKL');

        $sheet->setCellValue('A1', 'EKSPOR ARSIP & PENCARIAN RKAKL MULTI-TAHUN — DIVHUMAS POLRI');
        $sheet->setCellValue('A2', 'Filter: Tahun=' . $filters['year'] . ' | Jenis=' . $filters['jenis'] . ' | Akun=' . $filters['kdakun'] . ' | Kata Kunci="' . $filters['q'] . '"');
        $sheet->setCellValue('A3', 'Total Item: ' . $result['summary']['total_items'] . ' | Total Pagu: Rp ' . number_format($result['summary']['total_jumlah'], 0, ',', '.'));

        $headers = ['Tahun', 'Versi/Revisi', 'Program', 'Giat', 'KRO', 'RO', 'Uraian RO', 'Komponen', 'Sub-Komponen', 'Akun', 'Jenis', 'Uraian Item', 'Volume', 'Satuan', 'Harga Satuan', 'Jumlah', 'Blokir'];
        $sheet->fromArray([$headers], null, 'A5');

        $r = 6;
        foreach ($result['rows'] as $row) {
            $sheet->fromArray([[
                (int)$row['year'],
                $row['revision_label'],
                $row['kdprogram'],
                $row['kdgiat'],
                $row['kdoutput'],
                $row['kdsoutput'],
                $row['ursoutput'],
                $row['kdkmpnen'] . ' - ' . $row['urkmpnen'],
                $row['kdskmpnen'] . ' - ' . $row['urskmpnen'],
                $row['kdakun'],
                $row['jenis_belanja'],
                $row['nmitem'],
                (float)$row['volkeg'],
                $row['satkeg'],
                (float)$row['hargasat'],
                (float)$row['jumlah'],
                (float)$row['rphblokir'],
            ]], null, 'A' . $r);
            $r++;
        }

        $filename = 'arsip_rkakl_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
