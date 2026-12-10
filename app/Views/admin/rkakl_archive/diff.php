<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <div class="eyebrow">PERBANDINGAN SNAPSHOT RKAKL</div>
    <h1 class="page-title mb-1">Bandingkan Revisi / Antar Tahun</h1>
    <div class="text-muted" style="font-size: 13px;">Deteksi otomatis item yang baru ditambahkan, dihapus, atau mengalami pemotongan/penambahan pagu.</div>
  </div>
  <a href="<?= base_url('admin/rkakl-archive') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
    ← Kembali ke Arsip RKAKL
  </a>
</div>

<div class="card-simran mb-4">
  <form method="get" action="<?= base_url('admin/rkakl-archive/diff') ?>" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label small fw-semibold text-muted mb-1">Snapshot Awal (Pembanding A)</label>
      <select name="snap_a" class="form-select">
        <?php foreach ($snapshots as $s): ?>
          <option value="<?= $s['id'] ?>" <?= (int)$snap_a === (int)$s['id'] ? 'selected' : '' ?>>
            T.A. <?= esc($s['year']) ?> — <?= esc($s['revision_label']) ?> (Rp <?= number_format($s['total_pagu'] / 1e9, 2, ',', '.') ?> M)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label small fw-semibold text-muted mb-1">Snapshot Tujuan (Pembanding B)</label>
      <select name="snap_b" class="form-select">
        <?php foreach ($snapshots as $s): ?>
          <option value="<?= $s['id'] ?>" <?= (int)$snap_b === (int)$s['id'] ? 'selected' : '' ?>>
            T.A. <?= esc($s['year']) ?> — <?= esc($s['revision_label']) ?> (Rp <?= number_format($s['total_pagu'] / 1e9, 2, ',', '.') ?> M)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn btn-primary w-100 fw-semibold">
        <i class="bi bi-arrow-left-right me-1"></i> Bandingkan
      </button>
    </div>
  </form>
</div>

<?php if (!empty($diff) && empty($diff['error'])): ?>
  <?php
    $aTot = (float)$diff['snap_a']['total_pagu'];
    $bTot = (float)$diff['snap_b']['total_pagu'];
    $deltaTot = $bTot - $aTot;
  ?>
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="card-simran p-3">
        <div class="small text-muted fw-semibold">Selisih Total Pagu</div>
        <div class="h5 fw-bold font-monospace mb-0 <?= $deltaTot >= 0 ? 'text-success' : 'text-danger' ?>">
          <?= ($deltaTot >= 0 ? '+' : '') ?>Rp <?= number_format($deltaTot, 0, ',', '.') ?>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card-simran p-3">
        <div class="small text-muted fw-semibold">Item Berubah Nilai/Vol</div>
        <div class="h5 fw-bold font-monospace mb-0 text-warning"><?= count($diff['changed']) ?> item</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card-simran p-3">
        <div class="small text-muted fw-semibold">Item Baru Ditambahkan</div>
        <div class="h5 fw-bold font-monospace mb-0 text-success"><?= count($diff['added']) ?> item</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card-simran p-3">
        <div class="small text-muted fw-semibold">Item Dihapus / Hilang</div>
        <div class="h5 fw-bold font-monospace mb-0 text-danger"><?= count($diff['removed']) ?> item</div>
      </div>
    </div>
  </div>

  <!-- Changed Items -->
  <div class="card-simran mb-4">
    <h3 class="h6 fw-bold mb-3 text-warning"><i class="bi bi-pencil-square me-2"></i>Item dengan Perubahan Pagu / Volume (<?= count($diff['changed']) ?>)</h3>
    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
      <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12.5px;">
        <thead class="table-light sticky-top">
          <tr>
            <th>Giat / Akun</th>
            <th>Uraian Item</th>
            <th class="text-end">Pagu Awal (A)</th>
            <th class="text-end">Pagu Baru (B)</th>
            <th class="text-end">Selisih</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($diff['changed'])): ?>
            <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada item yang berubah nilainya.</td></tr>
          <?php else: foreach ($diff['changed'] as $ch): ?>
            <tr>
              <td class="font-monospace"><?= esc($ch['kdgiat']) ?> · <?= esc($ch['kdakun']) ?></td>
              <td>
                <div class="fw-semibold"><?= esc($ch['nmitem']) ?></div>
                <div class="text-muted" style="font-size: 11px;">Vol: <?= $ch['vol_a'] ?> → <?= $ch['vol_b'] ?> <?= esc($ch['satkeg']) ?></div>
              </td>
              <td class="text-end font-monospace"><?= number_format($ch['jumlah_a'], 0, ',', '.') ?></td>
              <td class="text-end font-monospace"><?= number_format($ch['jumlah_b'], 0, ',', '.') ?></td>
              <td class="text-end font-monospace fw-bold <?= $ch['delta'] >= 0 ? 'text-success' : 'text-danger' ?>">
                <?= ($ch['delta'] >= 0 ? '+' : '') . number_format($ch['delta'], 0, ',', '.') ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card-simran h-100">
        <h3 class="h6 fw-bold mb-3 text-success"><i class="bi bi-plus-circle me-2"></i>Item Baru di B (<?= count($diff['added']) ?>)</h3>
        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
          <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
            <thead class="table-light"><tr><th>Akun</th><th>Uraian Item</th><th class="text-end">Jumlah</th></tr></thead>
            <tbody>
              <?php if (empty($diff['added'])): ?>
                <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada item baru.</td></tr>
              <?php else: foreach ($diff['added'] as $ad): ?>
                <tr>
                  <td class="font-monospace"><?= esc($ad['kdakun']) ?></td>
                  <td><?= esc($ad['nmitem']) ?></td>
                  <td class="text-end font-monospace text-success fw-semibold">+<?= number_format($ad['jumlah'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card-simran h-100">
        <h3 class="h6 fw-bold mb-3 text-danger"><i class="bi bi-dash-circle me-2"></i>Item Dihapus dari A (<?= count($diff['removed']) ?>)</h3>
        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
          <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
            <thead class="table-light"><tr><th>Akun</th><th>Uraian Item</th><th class="text-end">Jumlah</th></tr></thead>
            <tbody>
              <?php if (empty($diff['removed'])): ?>
                <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada item yang dihapus.</td></tr>
              <?php else: foreach ($diff['removed'] as $rm): ?>
                <tr>
                  <td class="font-monospace"><?= esc($rm['kdakun']) ?></td>
                  <td><?= esc($rm['nmitem']) ?></td>
                  <td class="text-end font-monospace text-danger fw-semibold">-<?= number_format($rm['jumlah'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php elseif (!empty($diff['error'])): ?>
  <div class="alert alert-warning"><?= esc($diff['error']) ?></div>
<?php else: ?>
  <div class="card-simran text-center py-5 text-muted">
    Minimal diperlukan 2 snapshot arsip RKAKL untuk membandingkan revisi atau antar tahun.
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
