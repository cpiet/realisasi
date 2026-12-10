<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * RkaklAdkParser
 *
 * Parses Kemenkeu SAKTI ADK archives (.s24, .s25, .s26, .s27, ..., .rar, .zip)
 * containing VFPData XML files (d_soutput, d_kmpnen, d_skmpnen, d_item).
 */
class RkaklAdkParser
{
    /**
     * Extract and parse an uploaded ADK archive (.sXX, .rar, or .zip).
     *
     * @return array{
     *   year: int,
     *   satker_code: string,
     *   totals: array{51: float, 52: float, 53: float, other: float, all: float, blokir: float},
     *   items: list<array<string, mixed>>
     * }
     */
    public function parseArchive(string $archivePath): array
    {
        if (!is_file($archivePath)) {
            throw new RuntimeException('File ADK tidak ditemukan di server.');
        }

        $tmpDir = WRITEPATH . 'uploads/adk_tmp_' . uniqid('', true);
        if (!mkdir($tmpDir, 0775, true) && !is_dir($tmpDir)) {
            throw new RuntimeException('Gagal membuat direktori sementara untuk ekstraksi ADK.');
        }

        try {
            $this->extractArchive($archivePath, $tmpDir);
            return $this->parseExtractedDir($tmpDir);
        } finally {
            $this->recursiveDelete($tmpDir);
        }
    }

    private function extractArchive(string $archivePath, string $destDir): void
    {
        $fh = fopen($archivePath, 'rb');
        $magic = $fh ? fread($fh, 8) : '';
        if ($fh) {
            fclose($fh);
        }

        // ZIP signature: PK\x03\x04
        if (str_starts_with($magic, "PK\x03\x04")) {
            if (!class_exists(ZipArchive::class)) {
                throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
            }
            $zip = new ZipArchive();
            if ($zip->open($archivePath) !== true) {
                throw new RuntimeException('Gagal membuka arsip ZIP ADK.');
            }
            $zip->extractTo($destDir);
            $zip->close();
            return;
        }

        // RAR signature: Rar!
        if (str_starts_with($magic, 'Rar!')) {
            $unrarBin = $this->findUnrarBinary();
            if (!$unrarBin) {
                throw new RuntimeException('Binary unrar tidak ditemukan di server. Anda tetap dapat mengupload versi .zip dari isi ADK.');
            }
            if (!function_exists('proc_open')) {
                throw new RuntimeException('Fungsi proc_open dinonaktifkan di server. Gunakan format .zip untuk upload.');
            }

            $cmd = escapeshellarg($unrarBin) . ' x -o+ -inul ' . escapeshellarg($archivePath) . ' ' . escapeshellarg($destDir . DIRECTORY_SEPARATOR);
            $descriptors = [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open($cmd, $descriptors, $pipes);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan proses unrar.');
            }
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($proc);

            if ($exitCode !== 0) {
                throw new RuntimeException('Gagal mengekstrak arsip ADK RAR (kode ' . $exitCode . '): ' . trim($stderr ?: $stdout));
            }
            return;
        }

        throw new RuntimeException('Format arsip ADK tidak dikenali. Pastikan file asli SAKTI (.s24/.s25/.s26/.s27) atau .zip.');
    }

    private function findUnrarBinary(): ?string
    {
        $candidates = [
            '/usr/bin/unrar',
            '/usr/local/bin/unrar',
            'C:\\Program Files\\WinRAR\\UnRAR.exe',
            'C:\\Program Files (x86)\\WinRAR\\UnRAR.exe',
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    private function parseExtractedDir(string $dir): array
    {
        $files = $this->collectXmlFiles($dir);

        $soutputMap = [];
        if (isset($files['d_soutput'])) {
            $xml = @simplexml_load_file($files['d_soutput']);
            if ($xml && isset($xml->c_soutput)) {
                foreach ($xml->c_soutput as $row) {
                    $key = $this->str($row->kdprogram) . '|' . $this->str($row->kdgiat) . '|' . $this->str($row->kdoutput) . '|' . $this->str($row->kdsoutput);
                    $soutputMap[$key] = $this->str($row->ursoutput);
                }
            }
        }

        $kmpnenMap = [];
        if (isset($files['d_kmpnen'])) {
            $xml = @simplexml_load_file($files['d_kmpnen']);
            if ($xml && isset($xml->c_kmpnen)) {
                foreach ($xml->c_kmpnen as $row) {
                    $key = $this->str($row->kdprogram) . '|' . $this->str($row->kdgiat) . '|' . $this->str($row->kdoutput) . '|' . $this->str($row->kdsoutput) . '|' . $this->str($row->kdkmpnen);
                    $kmpnenMap[$key] = $this->str($row->urkmpnen);
                }
            }
        }

        $skmpnenMap = [];
        if (isset($files['d_skmpnen'])) {
            $xml = @simplexml_load_file($files['d_skmpnen']);
            if ($xml && isset($xml->c_skmpnen)) {
                foreach ($xml->c_skmpnen as $row) {
                    $key = $this->str($row->kdprogram) . '|' . $this->str($row->kdgiat) . '|' . $this->str($row->kdoutput) . '|' . $this->str($row->kdsoutput) . '|' . $this->str($row->kdkmpnen) . '|' . $this->str($row->kdskmpnen);
                    $skmpnenMap[$key] = $this->str($row->urskmpnen);
                }
            }
        }

        if (!isset($files['d_item'])) {
            throw new RuntimeException('File d_item*.xml tidak ditemukan di dalam arsip ADK.');
        }

        $itemXml = @simplexml_load_file($files['d_item']);
        if (!$itemXml || !isset($itemXml->c_item)) {
            throw new RuntimeException('Gagal membaca data item belanja dari d_item*.xml.');
        }

        $year = 0;
        $satkerCode = '642321';
        $items = [];
        $totals = [
            '51'     => 0.0,
            '52'     => 0.0,
            '53'     => 0.0,
            'other'  => 0.0,
            'all'    => 0.0,
            'blokir' => 0.0,
        ];

        $currentBlock = '';
        $currentGroup = '';

        foreach ($itemXml->c_item as $row) {
            if ($year === 0) {
                $year = (int)$this->str($row->thang);
            }
            if ($this->str($row->kdsatker) !== '') {
                $satkerCode = $this->str($row->kdsatker);
            }

            $kdprogram = $this->str($row->kdprogram);
            $kdgiat    = $this->str($row->kdgiat);
            $kdoutput  = $this->str($row->kdoutput);
            $kdsoutput = $this->str($row->kdsoutput);
            $kdkmpnen  = $this->str($row->kdkmpnen);
            $kdskmpnen = $this->str($row->kdskmpnen);
            $kdakun    = $this->str($row->kdakun);
            $noitem    = $this->str($row->noitem);
            $nmitem    = $this->str($row->nmitem);

            $blockKey = "$kdprogram|$kdgiat|$kdoutput|$kdsoutput|$kdkmpnen|$kdskmpnen|$kdakun";
            if ($blockKey !== $currentBlock) {
                $currentBlock = $blockKey;
                $currentGroup = '';
            }

            $soKey = "$kdprogram|$kdgiat|$kdoutput|$kdsoutput";
            $kmKey = "$soKey|$kdkmpnen";
            $skKey = "$kmKey|$kdskmpnen";

            $jenis    = substr($kdakun, 0, 2);
            $volkeg   = (float)$this->str($row->volkeg);
            $satkeg   = $this->str($row->satkeg);
            $hargasat = (float)$this->str($row->hargasat);
            $jumlah   = (float)$this->str($row->jumlah);
            $blokir   = (float)$this->str($row->rphblokir);

            // Baris sub-judul/kelompok item di SAKTI memiliki volume=0, satuan='', harga=0, jumlah=0
            if ($jumlah == 0.0 && $volkeg == 0.0 && $hargasat == 0.0 && $satkeg === '') {
                $currentGroup = $nmitem;
                continue;
            }

            if ($jenis === '51') {
                $totals['51'] += $jumlah;
            } elseif ($jenis === '52') {
                $totals['52'] += $jumlah;
            } elseif ($jenis === '53') {
                $totals['53'] += $jumlah;
            } else {
                $totals['other'] += $jumlah;
            }
            $totals['all'] += $jumlah;
            $totals['blokir'] += $blokir;

            $itemKey = implode('|', [$kdprogram, $kdgiat, $kdoutput, $kdsoutput, $kdkmpnen, $kdskmpnen, $kdakun, $noitem, mb_strtolower($nmitem, 'UTF-8')]);

            $items[] = [
                'year'          => $year,
                'kdprogram'     => $kdprogram,
                'kdgiat'        => $kdgiat,
                'kdoutput'      => $kdoutput,
                'kdsoutput'     => $kdsoutput,
                'ursoutput'     => $soutputMap[$soKey] ?? '',
                'kdkmpnen'      => $kdkmpnen,
                'urkmpnen'      => $kmpnenMap[$kmKey] ?? '',
                'kdskmpnen'     => $kdskmpnen,
                'urskmpnen'     => $skmpnenMap[$skKey] ?? '',
                'kdakun'        => $kdakun,
                'jenis_belanja' => $jenis,
                'noitem'        => $noitem,
                'nmitem'        => $nmitem,
                'volkeg'        => $volkeg,
                'satkeg'        => $satkeg,
                'hargasat'      => $hargasat,
                'jumlah'        => $jumlah,
                'rphblokir'     => $blokir,
                'item_group'    => $currentGroup,
                'item_key'      => $itemKey,
            ];
        }

        if ($year === 0 || empty($items)) {
            throw new RuntimeException('Tidak ada baris item RKAKL yang valid di dalam arsip ADK.');
        }

        return [
            'year'        => $year,
            'satker_code' => $satkerCode,
            'totals'      => $totals,
            'items'       => $items,
        ];
    }

    /** @return array<string, string> */
    private function collectXmlFiles(string $dir): array
    {
        $map = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $name = strtolower($file->getFilename());
            if (!str_ends_with($name, '.xml')) {
                continue;
            }
            foreach (['d_soutput', 'd_kmpnen', 'd_skmpnen', 'd_item'] as $prefix) {
                if (str_starts_with($name, $prefix)) {
                    $map[$prefix] = $file->getPathname();
                }
            }
        }
        return $map;
    }

    private function str($node): string
    {
        return trim((string)$node);
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $file) {
            if ($file->isDir()) {
                @rmdir($file->getPathname());
            } else {
                @unlink($file->getPathname());
            }
        }
        @rmdir($dir);
    }
}
