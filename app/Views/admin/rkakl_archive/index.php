<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- Header & Action Buttons -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-4" style="border-bottom: 1px solid var(--apple-border-light);">
  <div>
    <div class="eyebrow">ARSIP &amp; ANALITIK RKAKL MULTI-TAHUN</div>
    <h1 class="page-title mb-1">Database Arsip ADK SAKTI &amp; Komparasi Lintas Tahun</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">
      Unggah arsip resmi <code>.s24</code> / <code>.s25</code> / <code>.s26</code> / <code>.s27</code> (atau <code>.zip</code>) dari SAKTI untuk menelusuri tren Belanja 51/52/53, mencari item &amp; harga satuan lintas tahun, serta memantau histori revisi/pemotongan.
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= base_url('admin/rkakl-archive/diff') ?>" class="btn btn-outline-primary rounded-pill px-3 btn-sm">
      <i class="bi bi-arrow-left-right me-1"></i> Bandingkan Revisi / Tahun
    </a>
    <button type="button" class="btn btn-primary rounded-pill px-4 btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadAdkModal">
      <i class="bi bi-cloud-arrow-up-fill me-1"></i> Upload ADK RKAKL
    </button>
  </div>
</div>

<!-- 1. EXECUTIVE CROSS-YEAR COMPARISON -->
<div class="card-simran mb-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-line-fill text-primary me-2"></i>Komparasi Eksekutif Lintas Tahun (Versi Aktif Terbaru)</h2>
      <div class="text-muted" style="font-size: 12px;">Klik nominal pada tabel untuk langsung memfilter rincian item belanja tahun &amp; jenis belanja tersebut.</div>
    </div>
  </div>

  <?php if (empty($comparison)): ?>
    <div class="text-center py-5">
      <i class="bi bi-archive text-muted display-5 mb-2 d-block"></i>
      <div class="fw-bold mb-1">Belum ada arsip ADK RKAKL yang tersimpan</div>
      <div class="text-muted small mb-3">Klik tombol <strong>Upload ADK RKAKL</strong> untuk mengunggah file <code>.s26</code> / <code>.s27</code> pertama Anda.</div>
      <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#uploadAdkModal">
        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Upload ADK Sekarang
      </button>
    </div>
  <?php else: ?>
    <div class="row g-3 align-items-center">
      <div class="col-lg-7">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
            <thead class="table-light">
              <tr>
                <th>Tahun</th>
                <th>Versi Aktif</th>
                <th class="text-end">Pegawai (51)</th>
                <th class="text-end">Barang (52)</th>
                <th class="text-end">Modal (53)</th>
                <th class="text-end">Total Pagu</th>
                <th class="text-end">YoY</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($comparison as $c): ?>
                <tr>
                  <td class="fw-bold font-monospace">
                    <a href="<?= base_url('admin/rkakl-archive?year=' . esc($c['year'])) ?>" class="text-decoration-none">
                      T.A. <?= esc($c['year']) ?>
                    </a>
                  </td>
                  <td>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size: 11px;">
                      <?= esc($c['revision_label']) ?>
                    </span>
                    <?php if (!empty($c['pdf_filename'])): ?>
                      <a href="<?= base_url('admin/rkakl-archive/pdf/' . $c['id']) ?>" class="badge bg-danger bg-opacity-10 text-danger border text-decoration-none ms-1" title="Unduh Lampiran PDF RKAKL">
                        <i class="bi bi-file-earmark-pdf-fill"></i> PDF
                      </a>
                    <?php endif; ?>
                  </td>
                  <td class="text-end font-monospace">
                    <a href="<?= base_url('admin/rkakl-archive?year=' . esc($c['year']) . '&jenis=51') ?>" class="text-decoration-none text-reset">
                      <?= number_format($c['total_51'] / 1e9, 2, ',', '.') ?> M
                    </a>
                  </td>
                  <td class="text-end font-monospace">
                    <a href="<?= base_url('admin/rkakl-archive?year=' . esc($c['year']) . '&jenis=52') ?>" class="text-decoration-none text-reset">
                      <?= number_format($c['total_52'] / 1e9, 2, ',', '.') ?> M
                    </a>
                  </td>
                  <td class="text-end font-monospace fw-semibold">
                    <a href="<?= base_url('admin/rkakl-archive?year=' . esc($c['year']) . '&jenis=53') ?>" class="text-decoration-none text-danger">
                      <?= number_format($c['total_53'] / 1e9, 2, ',', '.') ?> M
                    </a>
                  </td>
                  <td class="text-end font-monospace fw-bold text-primary">
                    Rp <?= number_format($c['total_pagu'], 0, ',', '.') ?>
                  </td>
                  <td class="text-end font-monospace" style="font-size: 11.5px;">
                    <?php if ($c['diff_pct'] === null): ?>
                      <span class="text-muted">—</span>
                    <?php elseif ($c['diff_pct'] >= 0): ?>
                      <span class="text-success">+<?= number_format($c['diff_pct'], 1, ',', '.') ?>%</span>
                    <?php else: ?>
                      <span class="text-danger"><?= number_format($c['diff_pct'], 1, ',', '.') ?>%</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="col-lg-5">
        <div style="height: 220px;">
          <canvas id="rkaklCompareChart"></canvas>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- 2. SMART MULTI-YEAR SEARCH & FILTER -->
<div class="card-simran mb-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-search text-info me-2"></i>Pencarian Pintar &amp; Filter Item Lintas Tahun</h2>
      <div class="text-muted" style="font-size: 12px;">
        Cari item (misal: <code>ATK</code>), bandingkan 2 kata sekaligus dengan koma (misal: <code>kamera, studio</code>), atau cek tahun pengadaan.
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= base_url('admin/rkakl-archive/export-excel?' . http_build_query($filters)) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3">
        <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
      </a>
    </div>
  </div>

  <form method="get" action="<?= base_url('admin/rkakl-archive') ?>" class="row g-2 align-items-end mb-3">
    <div class="col-lg-4 col-md-6">
      <label class="form-label small fw-semibold text-muted mb-1">Kata Kunci Item / Kegiatan (Multi-kata pisah koma)</label>
      <input type="text" name="q" class="form-control" placeholder="Contoh: ATK, kertas atau kamera, podcast" value="<?= esc($filters['q']) ?>">
    </div>
    <div class="col-lg-2 col-md-3 col-6">
      <label class="form-label small fw-semibold text-muted mb-1">Tahun</label>
      <select name="year" class="form-select">
        <option value="all" <?= $filters['year'] === 'all' ? 'selected' : '' ?>>Semua Tahun</option>
        <?php foreach ($filter_options['years'] as $y): ?>
          <option value="<?= esc($y) ?>" <?= (string)$filters['year'] === (string)$y ? 'selected' : '' ?>>T.A. <?= esc($y) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-lg-2 col-md-3 col-6">
      <label class="form-label small fw-semibold text-muted mb-1">Jenis Belanja</label>
      <select name="jenis" class="form-select">
        <option value="all" <?= $filters['jenis'] === 'all' ? 'selected' : '' ?>>Semua (51/52/53)</option>
        <option value="51" <?= $filters['jenis'] === '51' ? 'selected' : '' ?>>51 - Pegawai</option>
        <option value="52" <?= $filters['jenis'] === '52' ? 'selected' : '' ?>>52 - Barang</option>
        <option value="53" <?= $filters['jenis'] === '53' ? 'selected' : '' ?>>53 - Modal</option>
      </select>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
      <label class="form-label small fw-semibold text-muted mb-1">Kode Akun</label>
      <select name="kdakun" class="form-select">
        <option value="all">Semua Akun</option>
        <?php foreach ($filter_options['accounts'] as $ak): ?>
          <option value="<?= esc($ak) ?>" <?= $filters['kdakun'] === $ak ? 'selected' : '' ?>><?= esc($ak) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-lg-2 col-md-8 col-6 d-flex gap-2">
      <button type="submit" class="btn btn-primary w-100 fw-semibold">
        <i class="bi bi-funnel-fill me-1"></i> Terapkan
      </button>
      <?php if ($has_active_filter): ?>
        <a href="<?= base_url('admin/rkakl-archive') ?>" class="btn btn-outline-secondary" title="Reset Filter">
          <i class="bi bi-x-lg"></i>
        </a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Live Summary of Filtered Items -->
  <?php if (!empty($comparison)): ?>
    <div class="p-3 rounded-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background: var(--apple-blue-tint); border: 1px solid var(--apple-blue-border);">
      <div>
        <div class="small text-muted fw-semibold">RINGKASAN HASIL FILTER</div>
        <div class="h5 fw-bold text-primary mb-0 font-monospace">
          Rp <?= number_format($search_result['summary']['total_jumlah'], 0, ',', '.') ?>
          <span class="badge bg-primary ms-2" style="font-size: 11.5px;"><?= number_format($search_result['summary']['total_items']) ?> item</span>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <?php foreach ($search_result['summary']['by_year'] as $by): ?>
          <div class="px-3 py-1 rounded-pill" style="background: var(--apple-card); border: 1px solid var(--apple-border-light); font-size: 12px;">
            <strong class="font-monospace">T.A. <?= esc($by['year']) ?>:</strong>
            <span><?= (int)$by['item_count'] ?> item</span>
            <span class="text-primary fw-bold ms-1 font-monospace">Rp <?= number_format($by['total_jumlah'], 0, ',', '.') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Results Table -->
    <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
      <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
        <thead class="table-light sticky-top">
          <tr>
            <th>Tahun</th>
            <th>Giat / RO / Sub-Komp</th>
            <th>Akun</th>
            <th>Uraian Item Belanja</th>
            <th class="text-end">Volume</th>
            <th class="text-end">Harga Satuan</th>
            <th class="text-end">Jumlah (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($search_result['rows'])): ?>
            <tr>
              <td colspan="7" class="text-center py-4 text-muted">Tidak ditemukan item belanja yang cocok dengan filter tersebut.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($search_result['rows'] as $row): ?>
              <tr>
                <td class="font-monospace fw-bold text-nowrap">
                  <?= esc($row['year']) ?>
                  <div class="text-muted fw-normal" style="font-size: 10.5px;"><?= esc($row['revision_label']) ?></div>
                </td>
                <td style="max-width: 240px;">
                  <div class="fw-semibold text-truncate" title="<?= esc($row['ursoutput']) ?>">
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border font-monospace"><?= esc($row['kdgiat']) ?>.<?= esc($row['kdoutput']) ?>.<?= esc($row['kdsoutput']) ?></span>
                    <?= esc($row['ursoutput']) ?>
                  </div>
                  <div class="text-muted text-truncate" style="font-size: 11px;" title="<?= esc($row['urskmpnen']) ?>">
                    <?= esc($row['kdkmpnen']) ?>/<?= esc($row['kdskmpnen']) ?> · <?= esc($row['urskmpnen']) ?>
                  </div>
                </td>
                <td>
                  <a href="<?= base_url('akun/' . esc($row['kdakun'])) ?>" target="_blank" class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 font-monospace text-decoration-none" title="Cek penjelasan akun di Kamus BAS">
                    <?= esc($row['kdakun']) ?>
                  </a>
                </td>
                <td style="min-width: 220px;">
                  <?php if (!empty($row['item_group'])): ?>
                    <div class="text-primary fw-semibold" style="font-size: 11px;"><?= esc($row['item_group']) ?></div>
                  <?php endif; ?>
                  <div class="fw-semibold"><?= esc($row['nmitem']) ?></div>
                  <?php if ((float)$row['rphblokir'] > 0): ?>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size: 10px;">
                      Blokir: Rp <?= number_format($row['rphblokir'], 0, ',', '.') ?>
                    </span>
                  <?php endif; ?>
                </td>
                <td class="text-end font-monospace text-nowrap">
                  <?= rtrim(rtrim(number_format((float)$row['volkeg'], 2, ',', '.'), '0'), ',') ?> <?= esc($row['satkeg']) ?>
                </td>
                <td class="text-end font-monospace text-nowrap">
                  <?= number_format((float)$row['hargasat'], 0, ',', '.') ?>
                </td>
                <td class="text-end font-monospace fw-bold text-nowrap">
                  <?= number_format((float)$row['jumlah'], 0, ',', '.') ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($search_result['summary']['total_items'] > 300): ?>
      <div class="text-muted small mt-2 text-end">
        Menampilkan 300 item terbesar dari total <?= number_format($search_result['summary']['total_items']) ?> item. Gunakan filter lebih spesifik atau klik <strong>Export Excel</strong> untuk melihat semua baris.
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- 3. REVISION HISTORY & AUDIT LOG -->
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card-simran h-100">
      <h2 class="h6 fw-bold mb-3"><i class="bi bi-clock-history text-warning me-2"></i>Daftar Snapshot &amp; History Revisi ADK</h2>
      <?php if (empty($snapshots)): ?>
        <div class="text-muted small py-3">Belum ada snapshot arsip tersimpan.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
            <thead class="table-light">
              <tr>
                <th>T.A.</th>
                <th>Label Revisi &amp; File</th>
                <th class="text-end">Total Pagu</th>
                <th class="text-center">Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($snapshots as $s): ?>
                <tr>
                  <td class="fw-bold font-monospace"><?= esc($s['year']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= esc($s['revision_label']) ?></div>
                    <div class="text-muted" style="font-size: 10.5px;">
                      <?= esc($s['source_filename']) ?> · <?= (int)$s['item_count'] ?> item · <?= esc($s['created_at']) ?>
                    </div>
                  </td>
                  <td class="text-end font-monospace fw-semibold">Rp <?= number_format($s['total_pagu'], 0, ',', '.') ?></td>
                  <td class="text-center">
                    <?php if ((int)$s['is_latest'] === 1): ?>
                      <span class="badge bg-success">Aktif (Terbaru)</span>
                    <?php else: ?>
                      <span class="badge bg-secondary bg-opacity-25 text-secondary">History</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end text-nowrap">
                    <?php if (!empty($s['pdf_filename'])): ?>
                      <a href="<?= base_url('admin/rkakl-archive/pdf/' . $s['id']) ?>" class="btn btn-outline-danger btn-sm py-0 px-2" title="Unduh PDF">
                        <i class="bi bi-file-pdf"></i>
                      </a>
                    <?php endif; ?>
                    <?php if ((int)$s['is_latest'] === 0): ?>
                      <form method="post" action="<?= base_url('admin/rkakl-archive/set-latest/' . $s['id']) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2" title="Aktifkan sebagai versi terbaru">
                          <i class="bi bi-check2-circle"></i>
                        </button>
                      </form>
                    <?php endif; ?>
                    <form method="post" action="<?= base_url('admin/rkakl-archive/delete/' . $s['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus snapshot arsip ini?');">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Hapus">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card-simran h-100">
      <h2 class="h6 fw-bold mb-3"><i class="bi bi-journal-text text-secondary me-2"></i>Log Perubahan &amp; Overwrite</h2>
      <?php if (empty($logs)): ?>
        <div class="text-muted small py-3">Belum ada aktivitas arsip.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-2" style="max-height: 360px; overflow-y: auto; font-size: 12px;">
          <?php foreach ($logs as $lg): ?>
            <div class="p-2 rounded border" style="background: var(--apple-card-subtle);">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge <?= $lg['action'] === 'overwrite_latest' ? 'bg-warning text-dark' : ($lg['action'] === 'delete' ? 'bg-danger' : 'bg-primary') ?>">
                  <?= esc($lg['action']) ?> · T.A. <?= esc($lg['year']) ?>
                </span>
                <span class="text-muted" style="font-size: 10.5px;"><?= esc($lg['created_at']) ?></span>
              </div>
              <div class="fw-semibold"><?= esc($lg['revision_label']) ?></div>
              <div class="text-muted" style="font-size: 11px;">
                Oleh: <strong><?= esc($lg['actor']) ?></strong>
                <?php if ((float)$lg['prev_total'] > 0): ?>
                  · Sebelum: Rp <?= number_format($lg['prev_total'], 0, ',', '.') ?> → Baru: Rp <?= number_format($lg['new_total'], 0, ',', '.') ?>
                <?php endif; ?>
              </div>
              <?php if (!empty($lg['notes'])): ?>
                <div class="text-muted fst-italic" style="font-size: 11px;"><?= esc($lg['notes']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- UPLOAD ADK / PDF MODAL -->
<div class="modal fade" id="uploadAdkModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content card-simran p-0 border-0" style="border-radius: 16px; overflow: hidden;">
      <div class="modal-header border-bottom px-4 py-3">
        <h5 class="modal-title h6 fw-bold mb-0"><i class="bi bi-cloud-arrow-up-fill text-primary me-2"></i>Upload Arsip RKAKL (ADK / PDF)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="px-4 pt-3">
        <ul class="nav nav-pills nav-fill gap-2" role="tablist" style="font-size: 12.5px;">
          <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-pill py-1" data-bs-toggle="pill" data-bs-target="#pane-upload-auto" type="button" role="tab">
              ADK / PDF Teks Otomatis
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill py-1" data-bs-toggle="pill" data-bs-target="#pane-upload-manual" type="button" role="tab">
              Input Ringkas (PDF Scan)
            </button>
          </li>
        </ul>
      </div>
      <div class="tab-content">
        <div class="tab-pane fade show active" id="pane-upload-auto" role="tabpanel">
          <form method="post" action="<?= base_url('admin/rkakl-archive/upload') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal-body p-4 d-flex flex-column gap-3">
              <div>
                <label class="form-label fw-semibold small">1. File ADK SAKTI (.s20–.s27 / .zip) atau PDF RKAKL Lama (.pdf) <span class="text-danger">*</span></label>
                <input type="file" name="adk_file" id="adkFileInput" class="form-control" required>
                <div class="form-text">Mendukung ADK SAKTI (2020–2027+) maupun PDF teks RKAKL (2019 ke bawah). Tahun &amp; pagu terdeteksi otomatis.</div>
              </div>

              <!-- Auto-Inspect Preview Box -->
              <div id="adkInspectBox" class="p-3 rounded-3 border" style="display: none; background: var(--apple-blue-tint); border-color: var(--apple-blue-border) !important; font-size: 12.5px;">
              </div>

              <div>
                <label class="form-label fw-semibold small">2. Mode Penyimpanan (Jika Tahun Sudah Ada)</label>
                <select name="upload_mode" class="form-select">
                  <option value="new_revision" selected>Simpan sebagai Revisi Baru (Pertahankan History Lama)</option>
                  <option value="overwrite_latest">Overwrite Versi Aktif Terbaru (Timpa Data Aktif)</option>
                </select>
              </div>

              <div>
                <label class="form-label fw-semibold small">3. Label Versi / Revisi</label>
                <input type="text" name="revision_label" class="form-control" placeholder="Contoh: Alokasi Awal (AA) / Revisi 1 Pemotongan">
              </div>

              <div>
                <label class="form-label fw-semibold small">4. Lampiran PDF RKAKL (Opsional, jika upload ADK)</label>
                <input type="file" name="pdf_file" class="form-control" accept=".pdf">
              </div>

              <div>
                <label class="form-label fw-semibold small">5. Catatan Perubahan (Opsional)</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: Pemotongan anggaran belanja barang 15% sesuai surat Menkeu"></textarea>
              </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
              <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4">
                <i class="bi bi-check-lg me-1"></i> Proses &amp; Arsipkan
              </button>
            </div>
          </form>
        </div>

        <div class="tab-pane fade" id="pane-upload-manual" role="tabpanel">
          <form method="post" action="<?= base_url('admin/rkakl-archive/upload-manual') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal-body p-4 d-flex flex-column gap-3">
              <div class="row g-2">
                <div class="col-4">
                  <label class="form-label fw-semibold small">Tahun <span class="text-danger">*</span></label>
                  <input type="number" name="year" class="form-control" min="2005" max="2035" placeholder="2018" required>
                </div>
                <div class="col-8">
                  <label class="form-label fw-semibold small">Label Versi</label>
                  <input type="text" name="revision_label" class="form-control" placeholder="DIPA Awal 2018">
                </div>
              </div>
              <div>
                <label class="form-label fw-semibold small">Total Belanja Pegawai (51)</label>
                <input type="text" name="total_51" class="form-control font-monospace" placeholder="0" required>
              </div>
              <div>
                <label class="form-label fw-semibold small">Total Belanja Barang (52)</label>
                <input type="text" name="total_52" class="form-control font-monospace" placeholder="0" required>
              </div>
              <div>
                <label class="form-label fw-semibold small">Total Belanja Modal (53)</label>
                <input type="text" name="total_53" class="form-control font-monospace" placeholder="0" required>
              </div>
              <div>
                <label class="form-label fw-semibold small">Lampiran PDF Scan (Opsional)</label>
                <input type="file" name="pdf_file" class="form-control" accept=".pdf">
              </div>
              <div>
                <label class="form-label fw-semibold small">Catatan</label>
                <input type="text" name="notes" class="form-control" placeholder="Arsip scan RKAKL lama">
              </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
              <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4">
                <i class="bi bi-check-lg me-1"></i> Simpan Ringkasan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (!empty($comparison)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  // Auto-inspect ADK file on selection
  const adkInput = document.getElementById('adkFileInput');
  const inspectBox = document.getElementById('adkInspectBox');
  if (adkInput && inspectBox) {
    adkInput.addEventListener('change', function () {
      const file = this.files && this.files[0];
      if (!file) {
        inspectBox.style.display = 'none';
        return;
      }

      inspectBox.style.display = 'block';
      inspectBox.innerHTML = '<div class="d-flex align-items-center gap-2 text-primary"><span class="spinner-border spinner-border-sm"></span> <span>Mendeteksi tahun anggaran dan isi file ADK...</span></div>';

      const form = adkInput.closest('form');
      const csrfInput = form ? form.querySelector('input[name="<?= csrf_token() ?>"]') : null;

      const fd = new FormData();
      fd.append('adk_file', file);
      if (csrfInput) {
        fd.append(csrfInput.name, csrfInput.value);
      }

      fetch('<?= base_url('admin/rkakl-archive/inspect') ?>', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(r => r.json())
        .then(res => {
          if (res.csrf && csrfInput) {
            csrfInput.value = res.csrf;
          }
          if (!res.success) {
            inspectBox.innerHTML = '<div class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> ' + (res.message || 'Gagal membaca ADK.') + '</div>';
            return;
          }

          const fmt = (n) => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
          let existHtml = '<span class="badge bg-success ms-1">Tahun Baru (Belum ada arsip)</span>';
          if (res.existing_latest) {
            existHtml = '<span class="badge bg-warning text-dark ms-1">Sudah ada versi aktif: ' + res.existing_latest.revision_label + ' (' + fmt(res.existing_latest.total_pagu) + ')</span>';
          }

          inspectBox.innerHTML = `
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">
              <span class="badge bg-primary font-monospace" style="font-size: 13px;">Terdeteksi: T.A. ${res.year}</span>
              <span class="text-muted small font-monospace">Satker ${res.satker_code} · ${res.item_count.toLocaleString('id-ID')} item</span>
            </div>
            <div class="mb-2">${existHtml}</div>
            <div class="row g-1 text-muted" style="font-size: 11.5px;">
              <div class="col-6">Pegawai (51): <strong class="text-reset font-monospace">${fmt(res.totals['51'])}</strong></div>
              <div class="col-6">Barang (52): <strong class="text-reset font-monospace">${fmt(res.totals['52'])}</strong></div>
              <div class="col-6">Modal (53): <strong class="text-reset font-monospace">${fmt(res.totals['53'])}</strong></div>
              <div class="col-6">Total Pagu: <strong class="text-primary font-monospace">${fmt(res.totals['all'])}</strong></div>
            </div>
          `;
        })
        .catch(() => {
          inspectBox.innerHTML = '<div class="text-muted">Gagal melakukan pratinjau otomatis, Anda tetap dapat langsung klik Proses &amp; Arsipkan.</div>';
        });
    });
  }

  const ctx = document.getElementById('rkaklCompareChart');
  if (!ctx || typeof Chart === 'undefined') return;

  const dataRows = <?= json_encode(array_values($comparison)) ?>;
  const labels = dataRows.map(r => 'T.A. ' + r.year);
  const d51 = dataRows.map(r => (parseFloat(r.total_51) || 0) / 1e9);
  const d52 = dataRows.map(r => (parseFloat(r.total_52) || 0) / 1e9);
  const d53 = dataRows.map(r => (parseFloat(r.total_53) || 0) / 1e9);

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [
        { label: 'Pegawai (51)', data: d51, backgroundColor: '#1d9e75', borderRadius: 4 },
        { label: 'Barang (52)', data: d52, backgroundColor: '#e0951f', borderRadius: 4 },
        { label: 'Modal (53)', data: d53, backgroundColor: '#d8514f', borderRadius: 4 }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
        tooltip: {
          callbacks: {
            label: (c) => c.dataset.label + ': Rp ' + c.parsed.y.toFixed(2) + ' M'
          }
        }
      },
      scales: {
        x: { stacked: true, grid: { display: false } },
        y: { stacked: true, ticks: { callback: (v) => v + ' M' } }
      }
    }
  });
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
