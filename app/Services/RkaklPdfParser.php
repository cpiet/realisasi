<?php

namespace App\Services;

use RuntimeException;
use Smalot\PdfParser\Parser;

/**
 * RkaklPdfParser
 *
 * Parses text-based RKAKL PDF files (e.g., T.A. 2019 and earlier before SAKTI ADK)
 * into the same structured format as RkaklAdkParser.
 */
class RkaklPdfParser
{
    /**
     * @return array{
     *   year: int,
     *   satker_code: string,
     *   header_total: float,
     *   totals: array{51: float, 52: float, 53: float, other: float, all: float, blokir: float},
     *   items: list<array<string, mixed>>
     * }
     */
    public function parsePdf(string $pdfPath): array
    {
        if (!is_file($pdfPath)) {
            throw new RuntimeException('File PDF RKAKL tidak ditemukan.');
        }

        if (function_exists('ini_set')) {
            @ini_set('memory_limit', '512M');
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($pdfPath);
        $pages = $pdf->getPages();

        if (empty($pages)) {
            throw new RuntimeException('File PDF tidak memiliki halaman yang dapat dibaca.');
        }

        $year = 0;
        $satkerCode = '642321';
        $headerTotal = 0.0;

        $curProg = '01';
        $curGiat = '';
        $curOutput = '';
        $curSoutput = '';
        $curUrsoutput = '';
        $curKmpnen = '';
        $curUrkmpnen = '';
        $curSkmpnen = '';
        $curUrskmpnen = '';
        $curAkun = '';
        $curGroup = '';

        $items = [];
        $totals = [
            '51'     => 0.0,
            '52'     => 0.0,
            '53'     => 0.0,
            'other'  => 0.0,
            'all'    => 0.0,
            'blokir' => 0.0,
        ];

        $pending = null;
        $itemSeq = 0;

        $flushPending = static function () use (&$pending, &$items, &$totals, &$itemSeq) {
            if ($pending === null) {
                return;
            }
            $itemSeq++;
            $jumlah = (float)$pending['jumlah'];
            $blokir = (float)($pending['rphblokir'] ?? 0);
            $jenis = substr($pending['kdakun'], 0, 2);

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

            $nm = trim($pending['nmitem']);
            $pending['noitem'] = (string)$itemSeq;
            $pending['nmitem'] = $nm;
            $pending['item_key'] = implode('|', [
                $pending['kdprogram'],
                $pending['kdgiat'],
                $pending['kdoutput'],
                $pending['kdsoutput'],
                $pending['kdkmpnen'],
                $pending['kdskmpnen'],
                $pending['kdakun'],
                $pending['noitem'],
                mb_strtolower($nm, 'UTF-8'),
            ]);

            $items[] = $pending;
            $pending = null;
        };

        foreach ($pages as $page) {
            $text = $page->getText();
            $lines = preg_split('/\r\n|\r|\n/', $text);

            foreach ($lines as $line) {
                $trim = trim($line);
                if ($trim === '') {
                    continue;
                }

                // Extract header metadata
                if ($year === 0 && preg_match('/RINCIAN KERTAS KERJA SATKER T\.A\s+(\d{4})/i', $trim, $m)) {
                    $year = (int)$m[1];
                }
                if (preg_match('/UNIT KERJA\s*:\s*\((\d{6})\)/i', $trim, $m)) {
                    $satkerCode = $m[1];
                }
                if ($headerTotal == 0.0 && preg_match('/ALOKASI\s*:\s*Rp\.?\s*([\d\.]+)/i', $trim, $m)) {
                    $headerTotal = (float)str_replace('.', '', $m[1]);
                }

                // Skip repeating page headers & footers
                if (preg_match('/^(KODE PROGRAM|KOMPONEN\/|^\(1\)|Halaman\s*:|SD\/|CP$|PERHITUNGAN TAHUN|RINCIAN KERTAS KERJA|UNIT KERJA\s*:|ALOKASI\s*:|DIVHUMAS POLRI|KEMEN\/LEMB|UNIT ORG|:\s*\(|KEPOLISIAN NEGARA|KEPALA DIVISI|MOHAMMAD|INSPEKTUR JENDERAL|Catatan\s*:|1\.\s*U\s*=|2\.\s*P\s*=|3\.\s*\*)/i', $trim)) {
                    continue;
                }

                // Check if pending multi-line item receives its continuation / volume line
                if ($pending !== null) {
                    $isNewRecord = preg_match('/^([\d\.]+)\s+-\s+/', $trim)
                        || preg_match('/^\d{3}\.\d{2}\.[A-Z0-9]{2}\s+/', $trim)
                        || preg_match('/^\d{4}\.\d{3}\s+/', $trim)
                        || preg_match('/^\d{4}\s+[A-Za-z].+?\s+[\d\.]+$/', $trim)
                        || preg_match('/^\d{3}\s+[A-Za-z].+?\s+[\d\.]+[A-Z]?$/', $trim)
                        || preg_match('/^(5\d{5})\s+[A-Za-z]/', $trim)
                        || preg_match('/^[A-Z]{1,3}\s+[A-Za-z].+?\s+[\d\.]+$/', $trim)
                        || preg_match('/^>\s*/', $trim)
                        || preg_match('/^[\d\.]+\s+>>\s+/', $trim)
                        || preg_match('/^\(\s*KPPN/i', $trim)
                        || preg_match('/^(RM|PNBP|BLU|PLN)$/i', $trim);

                    if ($isNewRecord) {
                        $flushPending();
                    } elseif (preg_match('/^(.*?)(?:\s+|(?<=[^\d,\.]))([\d\.]+,\d{2})\s+([A-Za-z0-9\/\.\-]+)\s+([\d\.]+)$/', $trim, $m)) {
                        $extraDesc = trim($m[1]);
                        if ($extraDesc !== '') {
                            $pending['nmitem'] .= ' ' . $extraDesc;
                        }
                        $pending['volkeg'] = (float)str_replace(',', '.', str_replace('.', '', $m[2]));
                        $pending['satkeg'] = trim($m[3]);
                        $pending['hargasat'] = (float)str_replace('.', '', $m[4]);
                        $flushPending();
                        continue;
                    } else {
                        $pending['nmitem'] .= ' ' . $trim;
                        continue;
                    }
                }

                // Program: 060.01.01 ...
                if (preg_match('/^\d{3}\.\d{2}\.([A-Z0-9]{2})\s+/', $trim, $m)) {
                    $curProg = $m[1];
                    continue;
                }
                // Output / RO: 3070.001 ...
                if (preg_match('/^(\d{4})\.(\d{3})\s+(.+?)(?:\s+[\d\.]+)?$/', $trim, $m)) {
                    $curGiat = $m[1];
                    $curOutput = $m[2];
                    $curSoutput = $m[2];
                    $curUrsoutput = trim(preg_replace('/\s*\[.*?\]\s*$/', '', $m[3]));
                    continue;
                }
                // Kegiatan: 3070 Penerangan Masyarakat 17.512.297.000
                if (preg_match('/^(\d{4})\s+([A-Za-z].+?)\s+[\d\.]+$/', $trim, $m)) {
                    $curGiat = $m[1];
                    continue;
                }
                // Komponen: 003 Dukungan Operasional ... 17.512.297.000P
                if (preg_match('/^(\d{3})\s+([A-Za-z].+?)\s+[\d\.]+[A-Z]?$/', $trim, $m)) {
                    $curKmpnen = $m[1];
                    $curUrkmpnen = trim($m[2]);
                    continue;
                }
                // Akun: 521115 Belanja Honor ... 54.240.000
                if (preg_match('/^(5\d{5})\s+(.+?)\s+[\d\.]+$/', $trim, $m)) {
                    $curAkun = $m[1];
                    $curGroup = '';
                    continue;
                }
                // Sub-komponen: L Penerbitan ...
                if (preg_match('/^([A-Z]{1,3})\s+([A-Za-z].+?)\s+[\d\.]+$/', $trim, $m) && $curKmpnen !== '') {
                    $curSkmpnen = $m[1];
                    $curUrskmpnen = trim($m[2]);
                    continue;
                }
                // Group header: > ... or >> ...
                if (preg_match('/^>\s*(.+?)(?:\s+[\d\.]+)?$/', $trim, $m)) {
                    $curGroup = trim($m[1]);
                    continue;
                }
                if (preg_match('/^[\d\.]+\s+>>\s+(.+)$/', $trim, $m)) {
                    $curGroup = trim($m[1]);
                    continue;
                }

                // Single-line Item row
                if (preg_match('/^([\d\.]+)\s+-\s+(.+?)(?:\s+|(?<=[^\d,\.]))([\d\.]+,\d{2})\s+([A-Za-z0-9\/\.\-]+)\s+([\d\.]+)$/', $trim, $m)) {
                    $pending = [
                        'year'          => $year,
                        'kdprogram'     => $curProg,
                        'kdgiat'        => $curGiat,
                        'kdoutput'      => $curOutput,
                        'kdsoutput'     => $curSoutput,
                        'ursoutput'     => $curUrsoutput,
                        'kdkmpnen'      => $curKmpnen,
                        'urkmpnen'      => $curUrkmpnen,
                        'kdskmpnen'     => $curSkmpnen,
                        'urskmpnen'     => $curUrskmpnen,
                        'kdakun'        => $curAkun,
                        'jenis_belanja' => substr($curAkun, 0, 2),
                        'nmitem'        => trim($m[2]),
                        'volkeg'        => (float)str_replace(',', '.', str_replace('.', '', $m[3])),
                        'satkeg'        => trim($m[4]),
                        'hargasat'      => (float)str_replace('.', '', $m[5]),
                        'jumlah'        => (float)str_replace('.', '', $m[1]),
                        'rphblokir'     => 0.0,
                        'item_group'    => $curGroup,
                    ];
                    $flushPending();
                } elseif (preg_match('/^([\d\.]+)\s+-\s+(.+)$/', $trim, $m)) {
                    // Start of multi-line item
                    $pending = [
                        'year'          => $year,
                        'kdprogram'     => $curProg,
                        'kdgiat'        => $curGiat,
                        'kdoutput'      => $curOutput,
                        'kdsoutput'     => $curSoutput,
                        'ursoutput'     => $curUrsoutput,
                        'kdkmpnen'      => $curKmpnen,
                        'urkmpnen'      => $curUrkmpnen,
                        'kdskmpnen'     => $curSkmpnen,
                        'urskmpnen'     => $curUrskmpnen,
                        'kdakun'        => $curAkun,
                        'jenis_belanja' => substr($curAkun, 0, 2),
                        'nmitem'        => trim($m[2]),
                        'volkeg'        => 1.0,
                        'satkeg'        => '',
                        'hargasat'      => (float)str_replace('.', '', $m[1]),
                        'jumlah'        => (float)str_replace('.', '', $m[1]),
                        'rphblokir'     => 0.0,
                        'item_group'    => $curGroup,
                    ];
                }
            }
        }

        $flushPending();

        if ($year === 0 || empty($items)) {
            throw new RuntimeException('PDF tidak terbaca sebagai RKAKL berbasis teks (kemungkinan hasil scan gambar).');
        }

        // Update year on all items if year was detected after first few lines
        foreach ($items as &$it) {
            $it['year'] = $year;
        }
        unset($it);

        return [
            'year'         => $year,
            'satker_code'  => $satkerCode,
            'header_total' => $headerTotal,
            'totals'       => $totals,
            'items'        => $items,
        ];
    }
}
