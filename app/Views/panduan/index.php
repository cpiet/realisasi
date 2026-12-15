<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
  .manual-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #0284c7 100%);
    color: #fff;
    border-radius: 18px;
    padding: 28px 32px;
    position: relative;
    overflow: hidden;
  }
  .manual-hero::after {
    content: "";
    position: absolute;
    right: -60px;
    top: -60px;
    width: 240px;
    height: 240px;
    border-radius: 50%;
    background: rgba(255,255,255,0.07);
    pointer-events: none;
  }
  .manual-toc {
    position: sticky;
    top: 88px;
    max-height: calc(100vh - 110px);
    overflow-y: auto;
  }
  .manual-toc-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: 10px;
    color: #475569;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.15s ease;
    border-left: 3px solid transparent;
  }
  .manual-toc-link:hover {
    background: #f1f5f9;
    color: #0f172a;
  }
  .manual-toc-link.active {
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 700;
    border-left-color: #2563eb;
  }
  .manual-chapter {
    scroll-margin-top: 90px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    padding: 24px 28px;
    margin-bottom: 24px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
  }
  .chapter-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 800;
    font-size: 13px;
  }
  /* Miniature UI Preview Window (Screenshot Mockup) */
  .ui-preview-frame {
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    overflow: hidden;
    background: #f8fafc;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
  }
  .ui-preview-bar {
    background: #e2e8f0;
    padding: 7px 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 11px;
    color: #475569;
  }
  .ui-dots {
    display: inline-flex;
    gap: 5px;
    align-items: center;
  }
  .ui-dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
  .ui-dot-r { background: #ef4444; }
  .ui-dot-y { background: #f59e0b; }
  .ui-dot-g { background: #10b981; }
  .ui-preview-body {
    padding: 14px;
    font-size: 11.5px;
    background: #f8fafc;
  }
  .step-badge {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #2563eb;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .manual-cat-btn.active {
    background: #0f172a !important;
    color: #fff !important;
    border-color: #0f172a !important;
  }
  @media print {
    .no-print, header, nav, .manual-toc-col { display: none !important; }
    .manual-content-col { width: 100% !important; max-width: 100% !important; flex: 0 0 100% !important; }
    .manual-chapter { break-inside: avoid; box-shadow: none; }
  }
</style>

<!-- Hero & Search -->
<div class="manual-hero mb-4 shadow-sm">
  <div class="row align-items-center g-3">
    <div class="col-lg-7">
      <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background: rgba(255,255,255,0.14); font-size: 11px; font-weight: 700; letter-spacing: 0.05em;">
        <i class="bi bi-book-half"></i> BUKU PANDUAN PENGGUNA • SIMRAN DIVHUMAS POLRI
      </div>
      <h1 class="h3 fw-bold mb-2">Manual Book &amp; Panduan Operasional</h1>
      <p class="mb-0 opacity-75 small" style="max-width: 600px;">
        Panduan lengkap alur kerja anggaran mulai dari Pagu DIPA, Kertas Kerja RKAKL (ADK SAKTI), Rencana Penarikan Anggaran (RPA), Input Realisasi SP2D, IKPA, hingga pengaturan Hak Akses Modul per pengguna.
      </p>
    </div>
    <div class="col-lg-5 no-print">
      <div class="bg-white p-2 rounded-3 shadow-sm">
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-white border-0"><i class="bi bi-search text-primary"></i></span>
          <input type="text" id="manualSearch" class="form-control border-0 shadow-none" placeholder="Cari topik panduan (mis. RKAKL, revisi, PIN, RPA, blokir, LRA)..." oninput="filterManualBook()">
          <button class="btn btn-light border-0 text-muted" type="button" onclick="resetManualFilter()" title="Reset pencarian">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
      </div>
      <div class="d-flex justify-content-between align-items-center mt-2">
        <span id="manualSearchCount" class="small opacity-75" style="font-size: 11.5px;">Menampilkan 10 bab panduan</span>
        <button type="button" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold" onclick="window.print()" style="font-size: 11.5px;">
          <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Category Filter Pills -->
<div class="d-flex flex-wrap gap-2 mb-4 no-print" id="manualCatBar">
  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 manual-cat-btn active" data-cat="all" onclick="setManualCat('all', this)">Semua Bab</button>
  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 manual-cat-btn" data-cat="dasar" onclick="setManualCat('dasar', this)">Memulai &amp; Dashboard</button>
  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 manual-cat-btn" data-cat="perencanaan" onclick="setManualCat('perencanaan', this)">Pagu, RPA &amp; RKAKL</button>
  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 manual-cat-btn" data-cat="realisasi" onclick="setManualCat('realisasi', this)">Kegiatan, SP2D, LRA &amp; IKPA</button>
  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 manual-cat-btn" data-cat="referensi" onclick="setManualCat('referensi', this)">SBM &amp; Kamus Akun</button>
  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 manual-cat-btn" data-cat="admin" onclick="setManualCat('admin', this)">Pengguna &amp; Hak Akses</button>
</div>

<div class="row g-4">
  <!-- Sticky TOC Sidebar -->
  <div class="col-lg-3 manual-toc-col no-print">
    <div class="card-simran p-3 manual-toc">
      <div class="fw-bold text-uppercase text-muted mb-2 px-2" style="font-size: 11px; letter-spacing: 0.05em;">Daftar Isi Manual</div>
      <nav class="d-flex flex-column gap-1" id="manualTocNav">
        <a class="manual-toc-link active" href="#bab-1" data-chapter="bab-1"><span class="fw-bold">01</span> Alur Kerja SIMRAN</a>
        <a class="manual-toc-link" href="#bab-2" data-chapter="bab-2"><span class="fw-bold">02</span> Login, PIN 6-Digit &amp; T.A.</a>
        <a class="manual-toc-link" href="#bab-3" data-chapter="bab-3"><span class="fw-bold">03</span> Dashboard Pimpinan</a>
        <a class="manual-toc-link" href="#bab-4" data-chapter="bab-4"><span class="fw-bold">04</span> Pagu DIPA &amp; Target RPD</a>
        <a class="manual-toc-link" href="#bab-5" data-chapter="bab-5"><span class="fw-bold">05</span> Rencana Penarikan (RPA)</a>
        <a class="manual-toc-link" href="#bab-6" data-chapter="bab-6"><span class="fw-bold">06</span> Rincian RKAKL (Tree SAKTI)</a>
        <a class="manual-toc-link" href="#bab-7" data-chapter="bab-7"><span class="fw-bold">07</span> Arsip &amp; Komparasi RKAKL</a>
        <a class="manual-toc-link" href="#bab-8" data-chapter="bab-8"><span class="fw-bold">08</span> Realisasi SP2D, LRA &amp; IKPA</a>
        <a class="manual-toc-link" href="#bab-9" data-chapter="bab-9"><span class="fw-bold">09</span> Standar Biaya SBM &amp; Akun</a>
        <a class="manual-toc-link" href="#bab-10" data-chapter="bab-10"><span class="fw-bold">10</span> Pengguna &amp; Hak Akses Modul</a>
      </nav>
    </div>
  </div>

  <!-- Chapters Content -->
  <div class="col-lg-9 manual-content-col">
    <div id="manualEmptyState" class="card-simran text-center py-5 d-none">
      <i class="bi bi-search fs-1 text-muted opacity-50 d-block mb-2"></i>
      <div class="fw-bold text-dark">Topik panduan tidak ditemukan</div>
      <div class="small text-muted mb-3">Coba kata kunci lain seperti <code>RKAKL</code>, <code>RPA</code>, <code>PIN</code>, atau <code>LRA</code>.</div>
      <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="resetManualFilter()">Tampilkan Semua Bab</button>
    </div>

    <!-- BAB 1 -->
    <article class="manual-chapter" id="bab-1" data-cat="dasar" data-keywords="alur kerja simran workflow pagu dipa rkakl rpa realisasi ikpa">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">01</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Pengenalan SIMRAN &amp; Alur Kerja Utama</h2>
            <div class="small text-muted">Gambaran menyeluruh dari perencanaan hingga evaluasi kinerja anggaran</div>
          </div>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Semua Pengguna</span>
      </div>

      <p class="small text-secondary mb-3">
        <strong>SIMRAN</strong> (Sistem Monitoring Realisasi Anggaran) dirancang mengikuti siklus anggaran Satker Polri secara berurutan agar data perencanaan dan realisasi selalu selaras (<em>aligned</em>).
      </p>

      <!-- Visual Flow Preview -->
      <div class="ui-preview-frame mb-3">
        <div class="ui-preview-bar">
          <span class="ui-dots"><span class="ui-dot ui-dot-r"></span><span class="ui-dot ui-dot-y"></span><span class="ui-dot ui-dot-g"></span><span class="ms-2 fw-semibold">Alur Siklus Anggaran SIMRAN</span></span>
          <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none preview-zoom-btn" onclick="openPreviewZoom(this)">
            <i class="bi bi-arrows-fullscreen"></i> Perbesar
          </button>
        </div>
        <div class="ui-preview-body">
          <div class="row g-2 text-center align-items-center">
            <div class="col-6 col-md">
              <div class="p-2 bg-white rounded border border-primary-subtle">
                <div class="fw-bold text-primary">1. Pagu DIPA</div>
                <div class="text-muted" style="font-size: 10px;">Set Plafon 51, 52, 53 &amp; Target TW</div>
              </div>
            </div>
            <div class="col-6 col-md">
              <div class="p-2 bg-white rounded border border-success-subtle">
                <div class="fw-bold text-success">2. RKAKL SAKTI</div>
                <div class="text-muted" style="font-size: 10px;">Upload ADK .s27 (Otomatis Terarsip)</div>
              </div>
            </div>
            <div class="col-6 col-md">
              <div class="p-2 bg-white rounded border border-warning-subtle">
                <div class="fw-bold text-warning">3. Rencana (RPA)</div>
                <div class="text-muted" style="font-size: 10px;">Matriks Penarikan 12 Bulan</div>
              </div>
            </div>
            <div class="col-6 col-md">
              <div class="p-2 bg-white rounded border border-info-subtle">
                <div class="fw-bold text-info">4. Realisasi SP2D</div>
                <div class="text-muted" style="font-size: 10px;">Input Cepat / Import LRA Excel</div>
              </div>
            </div>
            <div class="col-12 col-md">
              <div class="p-2 bg-white rounded border border-danger-subtle">
                <div class="fw-bold text-danger">5. IKPA &amp; Dashboard</div>
                <div class="text-muted" style="font-size: 10px;">Monitoring Pimpinan &amp; Deviasi</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="alert alert-light border small mb-0">
        <i class="bi bi-lightbulb-fill text-warning me-1"></i>
        <strong>Tips:</strong> Setiap pergantian Tahun Anggaran (misal menuju T.A. 2027), cukup pilih tahun di pojok kanan atas header, lalu mulai dari langkah <strong>1. Pagu DIPA</strong> dan <strong>2. Upload ADK RKAKL</strong>.
      </div>
    </article>

    <!-- BAB 2 -->
    <article class="manual-chapter" id="bab-2" data-cat="dasar" data-keywords="login masuk pin 6 digit password tahun anggaran switcher">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">02</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Login Cepat (Password / PIN 6-Digit) &amp; Tahun Anggaran</h2>
            <div class="small text-muted">Cara masuk ke sistem dan berpindah antar Tahun Anggaran</div>
          </div>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Admin, Operator &amp; Pimpinan</span>
      </div>

      <div class="row g-3 align-items-center">
        <div class="col-md-6">
          <div class="d-flex flex-column gap-2 small">
            <div class="d-flex gap-2"><span class="step-badge">1</span><div>Buka halaman <a href="<?= base_url('login') ?>" class="fw-semibold">/login</a> dari browser.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">2</span><div><strong>Login dengan PIN:</strong> Ketik langsung 6 digit PIN yang diberikan Administrator di kolom PIN tanpa perlu mengetik username/password.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">3</span><div><strong>Login dengan Password:</strong> Masukkan <em>username</em> dan <em>password</em> akun Anda lalu klik Masuk.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">4</span><div>Setelah masuk, gunakan dropdown <strong>Tahun Anggaran (T.A.)</strong> di bar atas untuk berpindah data tahun (mis. T.A. 2026 atau T.A. 2027).</div></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="ui-preview-frame">
            <div class="ui-preview-bar">
              <span class="ui-dots"><span class="ui-dot ui-dot-r"></span><span class="ui-dot ui-dot-y"></span><span class="ui-dot ui-dot-g"></span><span class="ms-2">Preview: Login &amp; Switcher Tahun</span></span>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none preview-zoom-btn" onclick="openPreviewZoom(this)"><i class="bi bi-arrows-fullscreen"></i> Perbesar</button>
            </div>
            <div class="ui-preview-body">
              <div class="bg-white border rounded p-3 mx-auto" style="max-width: 260px;">
                <div class="fw-bold text-center mb-2 text-primary">Masuk ke SIMRAN</div>
                <div class="border rounded p-2 mb-2 text-center bg-light">
                  <div class="text-muted" style="font-size: 10px;">PIN AKSES CEPAT (6 DIGIT)</div>
                  <div class="fw-bold font-monospace fs-6 tracking-widest">• • • • • •</div>
                </div>
                <div class="text-center text-muted mb-2" style="font-size: 10px;">— atau gunakan username &amp; password —</div>
                <div class="btn btn-primary btn-sm w-100 disabled">Masuk Sistem</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </article>

    <!-- BAB 3 -->
    <article class="manual-chapter" id="bab-3" data-cat="dasar" data-keywords="dashboard monitoring pimpinan kpi pagu realisasi sisa deviasi rpa">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">03</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Dashboard Monitoring Pimpinan</h2>
            <div class="small text-muted">Ringkasan eksekutif realisasi, sisa anggaran, target RPD, dan puncak penarikan RPA</div>
          </div>
        </div>
        <a href="<?= base_url('/') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Buka Dashboard →</a>
      </div>

      <div class="ui-preview-frame mb-3">
        <div class="ui-preview-bar">
          <span class="ui-dots"><span class="ui-dot ui-dot-r"></span><span class="ui-dot ui-dot-y"></span><span class="ui-dot ui-dot-g"></span><span class="ms-2">Preview: Dashboard Eksekutif</span></span>
          <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none preview-zoom-btn" onclick="openPreviewZoom(this)"><i class="bi bi-arrows-fullscreen"></i> Perbesar</button>
        </div>
        <div class="ui-preview-body">
          <div class="row g-2 mb-2">
            <div class="col-4 col-md"><div class="bg-white border rounded p-2"><div class="text-muted" style="font-size: 9px;">TOTAL PAGU</div><div class="fw-bold text-primary">131,9 M</div></div></div>
            <div class="col-4 col-md"><div class="bg-white border rounded p-2"><div class="text-muted" style="font-size: 9px;">REALISASI</div><div class="fw-bold text-success">0,0 M (0%)</div></div></div>
            <div class="col-4 col-md"><div class="bg-white border rounded p-2"><div class="text-muted" style="font-size: 9px;">SISA ANGGARAN</div><div class="fw-bold text-warning">131,9 M</div></div></div>
            <div class="col-6 col-md"><div class="bg-white border rounded p-2"><div class="text-muted" style="font-size: 9px;">TARGET RPD</div><div class="fw-bold text-info">Triwulan I</div></div></div>
            <div class="col-6 col-md"><div class="bg-white border rounded p-2"><div class="text-muted" style="font-size: 9px;">DEVIASI</div><div class="fw-bold text-dark">Sesuai Jadwal</div></div></div>
          </div>
          <div class="bg-white border rounded p-2 d-flex justify-content-between align-items-center">
            <div><span class="badge bg-warning text-dark me-1">RPA</span> <strong>Sorotan Rencana Penarikan 12 Bulan</strong> — Puncak penarikan diambil otomatis dari data RPA resmi.</div>
            <span class="badge bg-primary">Buka Lembar Kerja RPA →</span>
          </div>
        </div>
      </div>

      <p class="small text-secondary mb-0">
        Jika realisasi tahun berjalan masih Rp 0 (misal awal T.A. 2027), banner panduan di atas KPI otomatis menampilkan pintasan berurutan: <strong>1. Cek Pagu → 2. Kelola RPA → 3. Import LRA</strong> sesuai hak akses pengguna.
      </p>
    </article>

    <!-- BAB 4 -->
    <article class="manual-chapter" id="bab-4" data-cat="perencanaan" data-keywords="pagu dipa 51 pegawai 52 barang 53 modal target triwulan rpd nol 0">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">04</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Pagu DIPA &amp; Target Penyerapan Triwulan (RPD)</h2>
            <div class="small text-muted">Mengatur plafon resmi belanja 51, 52, 53 dan target persentase TW I–IV</div>
          </div>
        </div>
        <span class="badge bg-info-subtle text-info border border-info-subtle">Hak Akses: Pagu DIPA</span>
      </div>

      <div class="row g-3 align-items-center">
        <div class="col-md-6">
          <div class="d-flex flex-column gap-2 small">
            <div class="d-flex gap-2"><span class="step-badge">1</span><div>Buka menu <strong>Perencanaan → Pagu DIPA &amp; Target RPD</strong> (<code>/admin/pagu</code>).</div></div>
            <div class="d-flex gap-2"><span class="step-badge">2</span><div>Masukkan nominal rupiah penuh pada kolom <strong>Belanja Pegawai (51)</strong>, <strong>Barang (52)</strong>, dan <strong>Modal (53)</strong>.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">3</span><div>Jika tahun tersebut tidak ada Belanja Modal, cukup isi angka <code>0</code> lalu klik <strong>Simpan Perubahan Pagu DIPA</strong>.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">4</span><div>Atur target persentase kumulatif TW I s.d. TW IV di kartu sebelah kanan untuk perhitungan status deviasi dashboard.</div></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="ui-preview-frame">
            <div class="ui-preview-bar">
              <span class="ui-dots"><span class="ui-dot ui-dot-r"></span><span class="ui-dot ui-dot-y"></span><span class="ui-dot ui-dot-g"></span><span class="ms-2">Preview: /admin/pagu</span></span>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none preview-zoom-btn" onclick="openPreviewZoom(this)"><i class="bi bi-arrows-fullscreen"></i> Perbesar</button>
            </div>
            <div class="ui-preview-body">
              <div class="bg-white border rounded p-2 mb-2">
                <div class="fw-bold text-primary mb-1">Input Pagu DIPA per Jenis Belanja</div>
                <div class="d-flex justify-content-between border-bottom py-1"><span>Akun 51 (Pegawai)</span><span class="font-monospace fw-bold">22.051.321.000</span></div>
                <div class="d-flex justify-content-between border-bottom py-1"><span>Akun 52 (Barang)</span><span class="font-monospace fw-bold">109.855.898.000</span></div>
                <div class="d-flex justify-content-between py-1"><span>Akun 53 (Modal)</span><span class="font-monospace fw-bold text-muted">0 (Nol diizinkan)</span></div>
              </div>
              <div class="text-end"><span class="badge bg-primary">Simpan Perubahan Pagu DIPA</span></div>
            </div>
          </div>
        </div>
      </div>
    </article>

    <!-- BAB 5 -->
    <article class="manual-chapter" id="bab-5" data-cat="perencanaan" data-keywords="rpa rencana penarikan anggaran triwulan i ii iii iv 12 bulan import pdf excel">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">05</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Rencana Penarikan Anggaran (RPA)</h2>
            <div class="small text-muted">Lembar kerja penarikan bulanan dari Triwulan I hingga 12 bulan penuh</div>
          </div>
        </div>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Hak Akses: Lihat RPA / Import RPA</span>
      </div>

      <div class="ui-preview-frame mb-3">
        <div class="ui-preview-bar">
          <span class="ui-dots"><span class="ui-dot ui-dot-r"></span><span class="ui-dot ui-dot-y"></span><span class="ui-dot ui-dot-g"></span><span class="ms-2">Preview: /admin/rpa (Spreadsheet 12 Bulan &amp; Filter Triwulan)</span></span>
          <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none preview-zoom-btn" onclick="openPreviewZoom(this)"><i class="bi bi-arrows-fullscreen"></i> Perbesar</button>
        </div>
        <div class="ui-preview-body">
          <div class="d-flex gap-1 mb-2 flex-wrap">
            <span class="badge bg-primary">Semua (12 Bulan)</span>
            <span class="badge bg-white text-dark border">TW I (Jan–Mar)</span>
            <span class="badge bg-white text-dark border">TW II (Apr–Jun)</span>
            <span class="badge bg-white text-dark border">TW III (Jul–Sep)</span>
            <span class="badge bg-white text-dark border">TW IV (Okt–Des)</span>
            <span class="ms-auto badge bg-primary-subtle text-primary">Import PDF / Excel (Khusus izin Import)</span>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white mb-0" style="font-size: 10.5px;">
              <thead class="table-light">
                <tr><th>Kode</th><th>Kegiatan / Akun</th><th class="text-end">Pagu</th><th class="text-end">Jan</th><th class="text-end">Feb</th><th class="text-end">Mar</th></tr>
              </thead>
              <tbody>
                <tr class="table-primary fw-bold"><td>3073</td><td>Dukungan Pelayanan Internal</td><td class="text-end">118,5 M</td><td class="text-end">8,2 M</td><td class="text-end">9,1 M</td><td class="text-end">10,4 M</td></tr>
                <tr><td>521211</td><td>Belanja Bahan</td><td class="text-end">4,2 M</td><td class="text-end">250 Jt</td><td class="text-end">310 Jt</td><td class="text-end">400 Jt</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="small text-secondary">
        Operator dengan izin <strong>RPA — Lihat Lembar Kerja</strong> saja dapat membuka halaman ini, menyaring Triwulan I–IV atau 12 bulan, dan mencari kode akun secara aman tanpa tombol <em>Import / Ubah Dokumen</em>.
      </div>
    </article>

    <!-- BAB 6 -->
    <article class="manual-chapter" id="bab-6" data-cat="perencanaan" data-keywords="rkakl sakti tree drill down program kegiatan ro komponen sub komponen akun item blokir upload revisi efisiensi">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">06</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Rincian Kertas Kerja (RKAKL — Tree SAKTI)</h2>
            <div class="small text-muted">Penelusuran hierarki detail SAKTI &amp; upload revisi otomatis terarsip</div>
          </div>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle">Hak Akses: RKAKL Lihat / Upload</span>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-5">
          <div class="d-flex flex-column gap-2 small">
            <div class="d-flex gap-2"><span class="step-badge">1</span><div>Buka menu <strong>Perencanaan → Rincian Kertas Kerja (RKAKL)</strong> (<code>/admin/rkakl</code>).</div></div>
            <div class="d-flex gap-2"><span class="step-badge">2</span><div>Klik baris <strong>Program → Kegiatan → RO → Komponen → Sub-Komponen → Akun</strong> untuk membuka rincian item di bawahnya, atau gunakan tombol <strong>s.d. Akun / Buka Semua Item</strong>.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">3</span><div>Saat ada revisi efisiensi di tengah tahun, klik <strong>Upload / Revisi RKAKL</strong> lalu pilih mode <strong>Simpan sebagai Revisi Baru</strong>.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">4</span><div>Versi sebelum revisi otomatis tetap tersimpan di <strong>Arsip RKAKL</strong> dan dapat dipilih kembali lewat dropdown <strong>Versi</strong> atau dibandingkan lewat tombol <strong>Bandingkan Revisi</strong>.</div></div>
          </div>
        </div>
        <div class="col-md-7">
          <div class="ui-preview-frame">
            <div class="ui-preview-bar">
              <span class="ui-dots"><span class="ui-dot ui-dot-r"></span><span class="ui-dot ui-dot-y"></span><span class="ui-dot ui-dot-g"></span><span class="ms-2">Preview: /admin/rkakl (SAKTI Drill-Down Tree)</span></span>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none preview-zoom-btn" onclick="openPreviewZoom(this)"><i class="bi bi-arrows-fullscreen"></i> Perbesar</button>
            </div>
            <div class="ui-preview-body">
              <div class="d-flex justify-content-between mb-2">
                <span class="badge bg-success">Versi Aktif Terbaru • d01_06001_00_642321_1.s27</span>
                <span class="badge bg-primary">+ Upload / Revisi RKAKL</span>
              </div>
              <div class="bg-white border rounded p-2 font-monospace" style="font-size: 10.5px;">
                <div class="p-1 bg-primary-subtle rounded mb-1">▾ <span class="badge bg-primary">PROG</span> 060.01.WA — Program Dukungan Manajemen <span class="float-end fw-bold">131.907.219.000</span></div>
                <div class="ps-3 p-1 bg-light rounded mb-1">▾ <span class="badge bg-indigo text-dark border">GIAT</span> 3073 — Layanan Dukungan Manajemen <span class="float-end fw-bold">118.500.000.000</span></div>
                <div class="ps-4 p-1 mb-1">▾ <span class="badge bg-success-subtle text-success">RO</span> EBA.994 — Layanan Perkantoran</div>
                <div class="ps-5 p-1 bg-warning-subtle rounded mb-1">▾ <span class="badge bg-warning text-dark">AKUN</span> 521811 — Belanja Barang Persediaan</div>
                <div class="ps-5 ms-3 text-muted">#1 Kertas Concord (12 Set × 20.000) <span class="float-end">240.000</span></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </article>

    <!-- BAB 7 -->
    <article class="manual-chapter" id="bab-7" data-cat="perencanaan" data-keywords="arsip komparasi lintas tahun adk sakti diff revisi pencarian multi kata excel">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">07</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Arsip &amp; Komparasi RKAKL Lintas Tahun</h2>
            <div class="small text-muted">Menjawab pertanyaan eksekutif lintas tahun (2019–2027) &amp; diff antar revisi</div>
          </div>
        </div>
        <span class="badge bg-info-subtle text-info border border-info-subtle">Hak Akses: Arsip &amp; Komparasi RKAKL</span>
      </div>

      <p class="small text-secondary mb-2">
        Modul ini menyimpan seluruh arsip ADK SAKTI (<code>.s20</code> s.d. <code>.s27</code> maupun PDF tahun 2019 ke bawah) ke dalam database SQLite terpisah (<code>writable/database/rkakl_archive.sqlite</code>).
      </p>
      <ul class="small text-secondary mb-0">
        <li><strong>Komparasi Eksekutif Lintas Tahun:</strong> Lihat tren Belanja Pegawai (51), Barang (52), Modal (53), dan Total Pagu dari tahun ke tahun.</li>
        <li><strong>Pencarian Pintar Multi-Kata:</strong> Ketik beberapa kata kunci dipisah koma (mis. <code>atk, kertas, toner</code>) untuk menemukan riwayat pengadaan item tersebut di tahun berapa saja.</li>
        <li><strong>Diff Revisi:</strong> Bandingkan dua snapshot revisi untuk melihat item yang ditambah, dihapus, atau berubah nominal/volumenya.</li>
      </ul>
    </article>

    <!-- BAB 8 -->
    <article class="manual-chapter" id="bab-8" data-cat="realisasi" data-keywords="kegiatan uraian realisasi sp2d import lra excel ikpa kemenkeu">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">08</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Kegiatan, Input Realisasi SP2D, Import LRA &amp; IKPA</h2>
            <div class="small text-muted">Pencatatan realisasi bulanan hingga pemantauan skor kinerja IKPA Kemenkeu</div>
          </div>
        </div>
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Hak Akses: Kegiatan / Realisasi / LRA / IKPA</span>
      </div>

      <div class="row g-2 small">
        <div class="col-md-6">
          <div class="p-3 border rounded bg-light h-100">
            <div class="fw-bold text-dark mb-1"><i class="bi bi-pencil-square text-info me-1"></i> Input Cepat Realisasi SP2D (<code>/admin/realisasi</code>)</div>
            <div class="text-secondary">Matriks bulanan per akun yang tersimpan otomatis saat sel diubah. Cocok untuk pembaruan SP2D harian/mingguan.</div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 border rounded bg-light h-100">
            <div class="fw-bold text-dark mb-1"><i class="bi bi-file-earmark-excel text-success me-1"></i> Import File LRA Excel (<code>/admin/import</code>)</div>
            <div class="text-secondary">Unggah LRA Satker (Excel) dengan tahap <em>Preview Validasi</em> terlebih dahulu sebelum <em>Commit</em> ke database.</div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 border rounded bg-light h-100">
            <div class="fw-bold text-dark mb-1"><i class="bi bi-card-checklist text-primary me-1"></i> Kegiatan &amp; Uraian (<code>/kegiatan</code>)</div>
            <div class="text-secondary">Melihat daftar kegiatan, 110 rincian operasional, serta progres serapan per akun.</div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 border rounded bg-light h-100">
            <div class="fw-bold text-dark mb-1"><i class="bi bi-speedometer2 text-danger me-1"></i> Kinerja IKPA (<code>/admin/ikpa</code>)</div>
            <div class="text-secondary">Scorecard 7 indikator IKPA Kemenkeu dan pencatatan dispensasi SPM (manual maupun import PDF).</div>
          </div>
        </div>
      </div>
    </article>

    <!-- BAB 9 -->
    <article class="manual-chapter" id="bab-9" data-cat="referensi" data-keywords="sbm standar biaya masukan kamus kode akun belanja 46 akun bas">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">09</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Referensi: Standar Biaya (SBM) &amp; Kamus Kode Akun BAS</h2>
            <div class="small text-muted">Cek batas tarif PMK SBM dan penjelasan 46 akun belanja Divhumas Polri</div>
          </div>
        </div>
        <span class="badge bg-secondary-subtle text-secondary border">Publik &amp; Semua Role</span>
      </div>

      <div class="row g-2 small">
        <div class="col-md-6">
          <div class="p-3 border rounded h-100">
            <div class="fw-bold text-primary mb-1"><i class="bi bi-book me-1"></i> Standar Biaya Masukan (<a href="<?= base_url('sbm') ?>">/sbm</a>)</div>
            <div class="text-secondary">Cari satuan biaya honorarium, perjalanan dinas, rapat, dan sewa sesuai PMK SBM. Admin/operator berizin dapat mengelola regulasi di <code>/admin/sbm</code>.</div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 border rounded h-100">
            <div class="fw-bold text-info mb-1"><i class="bi bi-journal-code me-1"></i> Kamus Kode Akun (<a href="<?= base_url('akun') ?>">/akun</a>)</div>
            <div class="text-secondary">Cukup ketik 6 digit kode akun (mis. <code>521811</code> atau <code>524111</code>) untuk melihat definisi, contoh penggunaan di Divhumas, dan kesalahan umum.</div>
          </div>
        </div>
      </div>
    </article>

    <!-- BAB 10 -->
    <article class="manual-chapter" id="bab-10" data-cat="admin" data-keywords="kelola pengguna users pin 6 digit hak akses modul dinamis rbac operator">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="chapter-num">10</span>
          <div>
            <h2 class="h5 fw-bold mb-0">Kelola Pengguna, PIN 6-Digit &amp; Hak Akses Modul Dinamis</h2>
            <div class="small text-muted">Mengatur siapa saja yang boleh melihat atau mengubah masing-masing modul</div>
          </div>
        </div>
        <span class="badge bg-dark text-white">Khusus Administrator</span>
      </div>

      <div class="row g-3 align-items-center">
        <div class="col-md-6">
          <div class="d-flex flex-column gap-2 small">
            <div class="d-flex gap-2"><span class="step-badge">1</span><div>Buka <strong>Sistem → Kelola Pengguna &amp; PIN</strong> (<code>/admin/users</code>).</div></div>
            <div class="d-flex gap-2"><span class="step-badge">2</span><div>Pada kartu pengguna (mis. <code>stafren</code> atau <code>kaurmin</code>), centang modul yang diizinkan pada panel <strong>Hak Akses Modul</strong>.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">3</span><div>Contoh: Untuk operator khusus lihat <strong>RPA</strong> &amp; <strong>RKAKL</strong>, cukup centang <em>RPA — Lihat Lembar Kerja</em> dan <em>RKAKL — Lihat Rincian Kertas Kerja</em> tanpa mencentang hak impor/upload.</div></div>
            <div class="d-flex gap-2"><span class="step-badge">4</span><div>Klik <strong>Simpan Hak Akses</strong>. Menu navigasi dan proteksi halaman langsung menyesuaikan secara otomatis.</div></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="ui-preview-frame">
            <div class="ui-preview-bar">
              <span class="ui-dots"><span class="ui-dot ui-dot-r"></span><span class="ui-dot ui-dot-y"></span><span class="ui-dot ui-dot-g"></span><span class="ms-2">Preview: Panel Hak Akses Modul (/admin/users)</span></span>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none preview-zoom-btn" onclick="openPreviewZoom(this)"><i class="bi bi-arrows-fullscreen"></i> Perbesar</button>
            </div>
            <div class="ui-preview-body">
              <div class="bg-white border rounded p-2">
                <div class="d-flex justify-content-between mb-2">
                  <span class="fw-bold"><i class="bi bi-shield-lock text-primary me-1"></i>Hak Akses Modul (@stafren)</span>
                  <span class="badge bg-light text-dark border">2 / 11 Modul Aktif</span>
                </div>
                <div class="row g-1" style="font-size: 10.5px;">
                  <div class="col-6">☑ RPA — Lihat Lembar Kerja</div>
                  <div class="col-6 text-muted">☐ RPA — Import / Revisi</div>
                  <div class="col-6">☑ RKAKL — Lihat Rincian</div>
                  <div class="col-6 text-muted">☐ RKAKL — Upload ADK</div>
                </div>
                <div class="text-end mt-2"><span class="badge bg-primary">Simpan Hak Akses</span></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </article>
  </div>
</div>

<!-- Modal Lightbox Preview -->
<div class="modal fade" id="previewZoomModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom py-2">
        <h5 class="modal-title h6 fw-bold" id="previewZoomTitle">Preview Antarmuka</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body bg-light p-3" id="previewZoomBody"></div>
    </div>
  </div>
</div>

<script>
(function () {
  let activeCat = 'all';

  window.setManualCat = function (cat, btn) {
    activeCat = cat;
    document.querySelectorAll('.manual-cat-btn').forEach((b) => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    window.filterManualBook();
  };

  window.resetManualFilter = function () {
    const input = document.getElementById('manualSearch');
    if (input) input.value = '';
    const allBtn = document.querySelector('.manual-cat-btn[data-cat="all"]');
    window.setManualCat('all', allBtn);
  };

  window.filterManualBook = function () {
    const q = (document.getElementById('manualSearch')?.value || '').trim().toLowerCase();
    const chapters = Array.from(document.querySelectorAll('.manual-chapter'));
    let visibleCount = 0;

    chapters.forEach((el) => {
      const cat = el.dataset.cat || '';
      const text = (el.innerText + ' ' + (el.dataset.keywords || '')).toLowerCase();
      const catOk = activeCat === 'all' || cat === activeCat;
      const qOk = !q || text.includes(q);
      const show = catOk && qOk;

      el.style.display = show ? '' : 'none';
      const tocLink = document.querySelector(`.manual-toc-link[data-chapter="${el.id}"]`);
      if (tocLink) tocLink.style.display = show ? '' : 'none';
      if (show) visibleCount++;
    });

    const countEl = document.getElementById('manualSearchCount');
    if (countEl) countEl.textContent = `Menampilkan ${visibleCount} dari ${chapters.length} bab panduan`;

    const emptyEl = document.getElementById('manualEmptyState');
    if (emptyEl) emptyEl.classList.toggle('d-none', visibleCount > 0);
  };

  window.openPreviewZoom = function (btn) {
    const frame = btn.closest('.ui-preview-frame');
    if (!frame) return;
    const title = frame.querySelector('.ui-preview-bar')?.innerText?.replace('Perbesar', '').trim() || 'Preview';
    const body = frame.querySelector('.ui-preview-body')?.innerHTML || '';
    document.getElementById('previewZoomTitle').textContent = title;
    document.getElementById('previewZoomBody').innerHTML = body;
    const modal = new bootstrap.Modal(document.getElementById('previewZoomModal'));
    modal.show();
  };

  // Scroll spy for TOC
  const tocLinks = Array.from(document.querySelectorAll('.manual-toc-link'));
  window.addEventListener('scroll', () => {
    let currentId = 'bab-1';
    document.querySelectorAll('.manual-chapter').forEach((ch) => {
      if (ch.style.display === 'none') return;
      const rect = ch.getBoundingClientRect();
      if (rect.top <= 140) currentId = ch.id;
    });
    tocLinks.forEach((a) => {
      a.classList.toggle('active', a.dataset.chapter === currentId);
    });
  }, { passive: true });
})();
</script>
<?= $this->endSection() ?>
