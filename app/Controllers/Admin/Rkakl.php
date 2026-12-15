<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AccountCodeRepository;
use App\Models\FiscalYearModel;
use App\Models\RkaklArchiveRepository;
use App\Services\RkaklAdkParser;
use App\Services\RkaklPdfParser;

class Rkakl extends BaseController
{
    private RkaklArchiveRepository $repo;

    public function __construct()
    {
        $this->repo = new RkaklArchiveRepository();
    }

    public function index()
    {
        $fyModel = new FiscalYearModel();
        $allYears = $fyModel->orderBy('year', 'DESC')->findAll();
        $yearParam = $this->request->getGet('year');
        $fy = $fyModel->determineSelectedYear($yearParam ? (int)$yearParam : null);
        $selectedYear = (int)($fy['year'] ?? date('Y'));

        $jenis = trim((string)$this->request->getGet('jenis')) ?: 'all';
        if (!in_array($jenis, ['all', '51', '52', '53'], true)) {
            $jenis = 'all';
        }

        $snapshotsForYear = $this->repo->getSnapshotsByYear($selectedYear);
        $requestedSnapId = (int)$this->request->getGet('snapshot_id');

        $activeSnapshot = null;
        if ($requestedSnapId > 0) {
            foreach ($snapshotsForYear as $snap) {
                if ((int)$snap['id'] === $requestedSnapId) {
                    $activeSnapshot = $snap;
                    break;
                }
            }
        }
        if (!$activeSnapshot && !empty($snapshotsForYear)) {
            $activeSnapshot = $snapshotsForYear[0];
        }

        $items = $activeSnapshot
            ? $this->repo->getSnapshotItems((int)$activeSnapshot['id'], $jenis)
            : [];

        $accountNames = [];
        try {
            $accRepo = new AccountCodeRepository();
            foreach ($accRepo->getAllAccounts() as $acc) {
                if (!empty($acc['kode']) && !empty($acc['nama'])) {
                    $accountNames[(string)$acc['kode']] = (string)$acc['nama'];
                }
            }
        } catch (\Throwable $e) {
            // Optional enrichment
        }

        $tree = $this->buildSaktiTree($items, $accountNames);

        return view('admin/rkakl/index', [
            'title'              => 'Rincian Kertas Kerja (RKAKL) T.A. ' . $selectedYear . ' — SIMRAN',
            'isFluid'            => true,
            'fy'                 => $fy,
            'allYears'           => $allYears,
            'selectedYear'       => $selectedYear,
            'jenis'              => $jenis,
            'snapshots_for_year' => $snapshotsForYear,
            'active_snapshot'    => $activeSnapshot,
            'tree'               => $tree,
            'item_count'         => count($items),
        ]);
    }

    public function upload()
    {
        $adkFile = $this->request->getFile('adk_file');
        if (!$adkFile || !$adkFile->isValid()) {
            return redirect()->back()->with('error', 'Pilih file ADK SAKTI (.s24/.s25/.s26/.s27 atau .zip/.pdf) yang valid.');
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
            $revisionLabel = 'Revisi RKAKL T.A. ' . $parsed['year'] . ' (' . date('d/m/Y H:i') . ')';
        }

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
        $modeText = $mode === 'overwrite_latest'
            ? 'menimpa versi aktif terakhir'
            : 'disimpan sebagai revisi baru (versi sebelum revisi tetap tersimpan di Arsip)';

        return redirect()->to(base_url('admin/rkakl?year=' . (int)$parsed['year'] . '&snapshot_id=' . $snapshotId))
            ->with('success', "RKAKL T.A. {$parsed['year']} ({$revisionLabel}) berhasil {$modeText}: " . count($parsed['items']) . " item, total {$totFormatted}.");
    }

    /**
     * Build nested SAKTI hierarchy:
     * Program -> Kegiatan -> RO/Output -> Komponen -> Sub-Komponen -> Akun -> Item.
     *
     * @param list<array<string, mixed>> $items
     * @param array<string, string> $accountNames
     * @return list<array<string, mixed>>
     */
    private function buildSaktiTree(array $items, array $accountNames): array
    {
        $programs = [];

        foreach ($items as $it) {
            $progCode = trim((string)($it['kdprogram'] ?? '')) ?: '00';
            $giatCode = trim((string)($it['kdgiat'] ?? '')) ?: '0000';
            $outCode  = trim((string)($it['kdoutput'] ?? ''));
            $soutCode = trim((string)($it['kdsoutput'] ?? ''));
            $roKey    = trim($outCode . ($soutCode !== '' ? '.' . $soutCode : '')) ?: 'RO';
            $roName   = trim((string)($it['ursoutput'] ?? '')) ?: ('Rincian Output ' . $roKey);

            $kmpCode  = trim((string)($it['kdkmpnen'] ?? '')) ?: '000';
            $kmpName  = trim((string)($it['urkmpnen'] ?? '')) ?: ('Komponen ' . $kmpCode);

            $skmpCode = trim((string)($it['kdskmpnen'] ?? '')) ?: '-';
            $skmpName = trim((string)($it['urskmpnen'] ?? '')) ?: ('Sub-Komponen ' . $skmpCode);

            $akunCode = trim((string)($it['kdakun'] ?? '')) ?: '000000';
            $akunName = $accountNames[$akunCode] ?? ('Akun Belanja ' . $akunCode);
            $jenis    = trim((string)($it['jenis_belanja'] ?? substr($akunCode, 0, 2)));

            $jumlah = (float)($it['jumlah'] ?? 0);
            $blokir = (float)($it['rphblokir'] ?? 0);

            if (!isset($programs[$progCode])) {
                $programs[$progCode] = [
                    'code'         => $progCode,
                    'name'         => 'Program ' . $progCode,
                    'total_pagu'   => 0.0,
                    'total_blokir' => 0.0,
                    'children'     => [],
                ];
            }
            $programs[$progCode]['total_pagu'] += $jumlah;
            $programs[$progCode]['total_blokir'] += $blokir;

            if (!isset($programs[$progCode]['children'][$giatCode])) {
                $programs[$progCode]['children'][$giatCode] = [
                    'code'         => $giatCode,
                    'name'         => 'Kegiatan ' . $giatCode,
                    'total_pagu'   => 0.0,
                    'total_blokir' => 0.0,
                    'children'     => [],
                ];
            }
            $programs[$progCode]['children'][$giatCode]['total_pagu'] += $jumlah;
            $programs[$progCode]['children'][$giatCode]['total_blokir'] += $blokir;

            if (!isset($programs[$progCode]['children'][$giatCode]['children'][$roKey])) {
                $programs[$progCode]['children'][$giatCode]['children'][$roKey] = [
                    'code'         => $roKey,
                    'name'         => $roName,
                    'total_pagu'   => 0.0,
                    'total_blokir' => 0.0,
                    'children'     => [],
                ];
            }
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['total_pagu'] += $jumlah;
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['total_blokir'] += $blokir;

            if (!isset($programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode])) {
                $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode] = [
                    'code'         => $kmpCode,
                    'name'         => $kmpName,
                    'total_pagu'   => 0.0,
                    'total_blokir' => 0.0,
                    'children'     => [],
                ];
            }
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['total_pagu'] += $jumlah;
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['total_blokir'] += $blokir;

            if (!isset($programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode])) {
                $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode] = [
                    'code'         => $skmpCode,
                    'name'         => $skmpName,
                    'total_pagu'   => 0.0,
                    'total_blokir' => 0.0,
                    'children'     => [],
                ];
            }
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode]['total_pagu'] += $jumlah;
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode]['total_blokir'] += $blokir;

            if (!isset($programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode]['children'][$akunCode])) {
                $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode]['children'][$akunCode] = [
                    'code'         => $akunCode,
                    'name'         => $akunName,
                    'jenis'        => $jenis,
                    'total_pagu'   => 0.0,
                    'total_blokir' => 0.0,
                    'items'        => [],
                ];
            }
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode]['children'][$akunCode]['total_pagu'] += $jumlah;
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode]['children'][$akunCode]['total_blokir'] += $blokir;
            $programs[$progCode]['children'][$giatCode]['children'][$roKey]['children'][$kmpCode]['children'][$skmpCode]['children'][$akunCode]['items'][] = [
                'noitem'    => (string)($it['noitem'] ?? ''),
                'nmitem'    => (string)($it['nmitem'] ?? ''),
                'volkeg'    => (float)($it['volkeg'] ?? 0),
                'satkeg'    => (string)($it['satkeg'] ?? ''),
                'hargasat'  => (float)($it['hargasat'] ?? 0),
                'jumlah'    => $jumlah,
                'rphblokir' => $blokir,
            ];
        }

        // Re-index nested associative arrays into ordered lists
        $result = [];
        foreach ($programs as $p) {
            $giats = [];
            foreach ($p['children'] as $g) {
                $ros = [];
                foreach ($g['children'] as $ro) {
                    $kmps = [];
                    foreach ($ro['children'] as $kmp) {
                        $skmps = [];
                        foreach ($kmp['children'] as $skmp) {
                            $akuns = array_values($skmp['children']);
                            $skmp['children'] = $akuns;
                            $skmps[] = $skmp;
                        }
                        $kmp['children'] = $skmps;
                        $kmps[] = $kmp;
                    }
                    $ro['children'] = $kmps;
                    $ros[] = $ro;
                }
                $g['children'] = $ros;
                $giats[] = $g;
            }
            $p['children'] = $giats;
            $result[] = $p;
        }

        return $result;
    }
}
