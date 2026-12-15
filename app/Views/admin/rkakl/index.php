<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
  $canUploadRkakl = \App\Models\UserModel::currentUserCan('rkakl_upload');
  $canArchive = \App\Models\UserModel::currentUserCan('rkakl_archive');
  $fmtRp = static fn(float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
  $fmtNum = static fn(float $v): string => floor($v) == $v
      ? number_format($v, 0, ',', '.')
      : rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
?>

<style>
  .sakti-tree-table {
    font-size: 12.5px;
    border-collapse: separate;
    border-spacing: 0;
  }
  .sakti-tree-table thead th {
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    border-bottom: 2px solid #e2e8f0;
    position: sticky;
    top: 0;
    z-index: 5;
  }
  .sakti-row {
    transition: background-color 0.12s ease;
  }
  .sakti-row.is-branch {
    cursor: pointer;
  }
  .sakti-row.is-branch:hover {
    background-color: #f1f5f9 !important;
  }
  .sakti-row.level-1 { background: #eff6ff; font-weight: 700; color: #1e3a8a; }
  .sakti-row.level-2 { background: #f8fafc; font-weight: 700; color: #0f172a; }
  .sakti-row.level-3 { background: #ffffff; font-weight: 600; color: #1e293b; }
  .sakti-row.level-4 { background: #ffffff; font-weight: 600; color: #334155; }
  .sakti-row.level-5 { background: #ffffff; font-weight: 600; color: #475569; }
  .sakti-row.level-6 { background: #fefce8; font-weight: 600; color: #713f12; }
  .sakti-row.level-7 { background: #ffffff; color: #334155; }
  .sakti-row.level-7:hover { background: #f8fafc; }

  .sakti-badge {
    display: inline-block;
    min-width: 44px;
    text-align: center;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 5px;
    letter-spacing: 0.02em;
  }
  .badge-prog { background: #dbeafe; color: #1d4ed8; }
  .badge-giat { background: #e0e7ff; color: #3730a3; }
  .badge-ro   { background: #dcfce7; color: #15803d; }
  .badge-kmp  { background: #f1f5f9; color: #334155; }
  .badge-skmp { background: #f3e8ff; color: #6b21a8; }
  .badge-akun { background: #fef08a; color: #854d0e; }
  .badge-item { background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; }

  .sakti-chevron {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    border-radius: 4px;
    color: #64748b;
    transition: transform 0.15s ease;
  }
  .sakti-row.is-expanded > td .sakti-chevron {
    transform: rotate(90deg);
    color: #0d6efd;
  }
  @media (max-width: 576px) {
    .sakti-tree-table { font-size: 11.5px; }
    .sakti-tree-table th:first-child { min-width: 270px !important; }
  }
</style>

<!-- Header -->
<div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-4">
  <div>
    <div class="eyebrow text-primary fw-bold mb-1" style="font-size: 11px; letter-spacing: 0.08em;">
      PERENCANAAN • RINCIAN KERTAS KERJA (RKAKL SAKTI)
    </div>
    <h1 class="page-title mb-1">Rincian RKAKL T.A. <?= esc($selectedYear) ?></h1>
    <?php if ($active_snapshot): ?>
      <div class="d-flex align-items-center gap-2 flex-wrap small text-muted">
        <span class="badge <?= !empty($active_snapshot['is_latest']) ? 'bg-success' : 'bg-warning text-dark' ?>">
          <?= !empty($active_snapshot['is_latest']) ? 'Versi Aktif Terbaru' : 'Arsip Revisi Sebelumnya' ?>
        </span>
        <span class="fw-semibold text-dark"><?= esc($active_snapshot['revision_label']) ?></span>
        <span>•</span>
        <span><i class="bi bi-file-earmark-zip me-1"></i><?= esc($active_snapshot['source_filename']) ?></span>
        <span>•</span>
        <span><?= number_format((int)$active_snapshot['item_count'], 0, ',', '.') ?> item</span>
        <span>•</span>
        <span>Diunggah <?= esc(date('d M Y H:i', strtotime($active_snapshot['created_at']))) ?></span>
      </div>
    <?php else: ?>
      <div class="text-muted small">Belum ada arsip ADK SAKTI untuk T.A. <?= esc($selectedYear) ?>.</div>
    <?php endif; ?>
  </div>

  <div class="d-flex align-items-center gap-2 flex-wrap">
    <!-- Tahun Anggaran -->
    <div class="d-flex align-items-center gap-1">
      <span class="text-muted small">T.A.:</span>
      <select class="form-select-simran" style="width: auto; font-weight: 600;" onchange="location.href='<?= base_url('admin/rkakl') ?>?year=' + this.value">
        <?php foreach ($allYears as $y): ?>
          <option value="<?= esc($y['year']) ?>" <?= ((int)$y['year'] === (int)$selectedYear) ? 'selected' : '' ?>>
            <?= esc($y['year']) ?> <?= !empty($y['is_active']) ? '★' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Switcher Revisi / Sebelum Revisi -->
    <?php if (!empty($snapshots_for_year)): ?>
      <div class="d-flex align-items-center gap-1">
        <span class="text-muted small">Versi:</span>
        <select class="form-select-simran" style="width: auto; max-width: 240px;" onchange="location.href='<?= base_url('admin/rkakl?year=' . $selectedYear) ?>&snapshot_id=' + this.value">
          <?php foreach ($snapshots_for_year as $snap): ?>
            <option value="<?= (int)$snap['id'] ?>" <?= ($active_snapshot && (int)$snap['id'] === (int)$active_snapshot['id']) ? 'selected' : '' ?>>
              <?= esc($snap['revision_label']) ?> <?= !empty($snap['is_latest']) ? '(Aktif)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>

    <!-- Bandingkan Revisi jika >= 2 versi -->
    <?php if ($canArchive && count($snapshots_for_year) >= 2): ?>
      <a href="<?= base_url('admin/rkakl-archive/diff?snap_a=' . (int)$snapshots_for_year[1]['id'] . '&snap_b=' . (int)$snapshots_for_year[0]['id']) ?>" class="btn-simran btn-sm bg-white border text-primary fw-semibold" title="Bandingkan perubahan sebelum & sesudah revisi">
        <i class="bi bi-arrow-left-right me-1"></i> Bandingkan Revisi
      </a>
    <?php endif; ?>

    <?php if ($canArchive): ?>
      <a href="<?= base_url('admin/rkakl-archive') ?>" class="btn-simran btn-sm bg-white border text-secondary fw-semibold" title="Lihat seluruh arsip lintas tahun">
        <i class="bi bi-archive me-1"></i> Arsip Lintas Tahun
      </a>
    <?php endif; ?>

    <?php if ($canUploadRkakl): ?>
      <button type="button" class="btn-simran btn-simran-primary d-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadRkaklModal">
        <i class="bi bi-cloud-arrow-up-fill"></i>
        <span>Upload / Revisi RKAKL</span>
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if (!$active_snapshot): ?>
  <div class="card-simran text-center py-5">
    <i class="bi bi-diagram-3 fs-1 text-secondary opacity-50 d-block mb-2"></i>
    <h2 class="h6 fw-bold text-dark mb-1">Belum Ada Kertas Kerja RKAKL T.A. <?= esc($selectedYear) ?></h2>
    <p class="small text-muted mb-3">
      Unggah file ADK SAKTI (<code>.s<?= substr((string)$selectedYear, -2) ?></code> / <code>.zip</code>) untuk menampilkan rincian hierarki Program hingga Item Belanja secara otomatis.
    </p>
    <?php if ($canUploadRkakl): ?>
      <button type="button" class="btn-simran btn-simran-primary" data-bs-toggle="modal" data-bs-target="#uploadRkaklModal">
        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Upload ADK RKAKL T.A. <?= esc($selectedYear) ?>
      </button>
    <?php endif; ?>
  </div>
<?php else: ?>

  <!-- Summary KPI Cards -->
  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
      <div class="card-simran p-3 h-100 border-start border-4 border-primary">
        <div class="text-muted fw-bold" style="font-size: 11px;">TOTAL PAGU RKAKL</div>
        <div class="fs-5 fw-bold text-dark mt-1"><?= $fmtRp((float)$active_snapshot['total_pagu']) ?></div>
        <?php if ((float)($active_snapshot['total_blokir'] ?? 0) > 0): ?>
          <div class="small text-danger fw-semibold mt-1"><i class="bi bi-lock-fill me-1"></i>Blokir: <?= $fmtRp((float)$active_snapshot['total_blokir']) ?></div>
        <?php else: ?>
          <div class="small text-muted mt-1"><?= number_format((int)$active_snapshot['item_count'], 0, ',', '.') ?> item rincian</div>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card-simran p-3 h-100">
        <div class="text-muted fw-bold" style="font-size: 11px;">BELANJA PEGAWAI (51)</div>
        <div class="fs-5 fw-bold text-primary mt-1"><?= $fmtRp((float)$active_snapshot['total_51']) ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card-simran p-3 h-100">
        <div class="text-muted fw-bold" style="font-size: 11px;">BELANJA BARANG (52)</div>
        <div class="fs-5 fw-bold text-success mt-1"><?= $fmtRp((float)$active_snapshot['total_52']) ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card-simran p-3 h-100">
        <div class="text-muted fw-bold" style="font-size: 11px;">BELANJA MODAL (53)</div>
        <div class="fs-5 fw-bold text-warning mt-1"><?= $fmtRp((float)$active_snapshot['total_53']) ?></div>
      </div>
    </div>
  </div>

  <!-- Toolbar: Expand Controls, Jenis Belanja, Search -->
  <div class="card-simran p-3 mb-3">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="btn-group btn-group-sm" role="group" aria-label="Kontrol Level Tree">
          <button type="button" class="btn btn-outline-secondary" onclick="saktiExpandTo(1)">Tutup Semua</button>
          <button type="button" class="btn btn-outline-secondary" onclick="saktiExpandTo(4)">s.d. Komponen</button>
          <button type="button" class="btn btn-outline-primary" onclick="saktiExpandTo(6)">s.d. Akun</button>
          <button type="button" class="btn btn-outline-dark" onclick="saktiExpandTo(7)">Buka Semua Item</button>
        </div>

        <div class="btn-group btn-group-sm" role="group" aria-label="Filter Jenis Belanja">
          <?php
            $snapParam = '&snapshot_id=' . (int)$active_snapshot['id'];
            $jenisOpts = ['all' => 'Semua', '51' => '51 Pegawai', '52' => '52 Barang', '53' => '53 Modal'];
          ?>
          <?php foreach ($jenisOpts as $jKey => $jLabel): ?>
            <a href="<?= base_url('admin/rkakl?year=' . $selectedYear . $snapParam . '&jenis=' . $jKey) ?>"
               class="btn <?= $jenis === $jKey ? 'btn-primary' : 'btn-outline-secondary' ?>">
              <?= esc($jLabel) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="input-group input-group-sm" style="max-width: 340px;">
        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
        <input type="text" id="saktiSearch" class="form-control" placeholder="Cari kode akun, kegiatan, atau item..." oninput="filterSaktiTree(this.value)">
        <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('saktiSearch').value=''; filterSaktiTree('');" title="Reset cari">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- SAKTI Tree Table -->
  <div class="card-simran p-0 overflow-hidden">
    <div class="table-responsive" style="max-height: 72vh; overflow-y: auto;">
      <table class="table table-sm mb-0 sakti-tree-table" id="saktiTreeTable">
        <thead>
          <tr>
            <th class="ps-3 py-2" style="min-width: 440px;">Kode &amp; Uraian Kertas Kerja (Program → Kegiatan → RO → Komponen → Akun → Item)</th>
            <th class="text-end py-2" style="width: 85px;">Volume</th>
            <th class="text-center py-2" style="width: 85px;">Satuan</th>
            <th class="text-end py-2" style="width: 125px;">Harga Satuan</th>
            <th class="text-end py-2" style="width: 150px;">Jumlah Pagu</th>
            <th class="text-end pe-3 py-2" style="width: 120px;">Blokir</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($tree)): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-5">Tidak ada rincian item untuk filter yang dipilih.</td>
            </tr>
          <?php else: ?>
            <?php
              $nodeSeq = 0;
              foreach ($tree as $prog):
                $pId = 'n' . (++$nodeSeq);
            ?>
              <!-- Level 1: Program -->
              <tr class="sakti-row is-branch level-1" data-node="<?= $pId ?>" data-parent="" data-level="1" data-text="<?= esc(strtolower($prog['code'] . ' ' . $prog['name'])) ?>">
                <td class="ps-3 py-2">
                  <span class="sakti-chevron me-1"><i class="bi bi-chevron-right"></i></span>
                  <span class="sakti-badge badge-prog me-2"><?= esc($prog['code']) ?></span>
                  <span><?= esc($prog['name']) ?></span>
                </td>
                <td></td><td></td><td></td>
                <td class="text-end py-2"><?= $fmtRp((float)$prog['total_pagu']) ?></td>
                <td class="text-end pe-3 py-2 text-danger"><?= $prog['total_blokir'] > 0 ? $fmtRp((float)$prog['total_blokir']) : '-' ?></td>
              </tr>

              <?php foreach ($prog['children'] as $giat):
                $gId = 'n' . (++$nodeSeq);
              ?>
                <!-- Level 2: Kegiatan -->
                <tr class="sakti-row is-branch level-2" data-node="<?= $gId ?>" data-parent="<?= $pId ?>" data-level="2" data-text="<?= esc(strtolower($giat['code'] . ' ' . $giat['name'])) ?>">
                  <td class="py-2" style="padding-left: 28px;">
                    <span class="sakti-chevron me-1"><i class="bi bi-chevron-right"></i></span>
                    <span class="sakti-badge badge-giat me-2"><?= esc($giat['code']) ?></span>
                    <span><?= esc($giat['name']) ?></span>
                  </td>
                  <td></td><td></td><td></td>
                  <td class="text-end py-2"><?= $fmtRp((float)$giat['total_pagu']) ?></td>
                  <td class="text-end pe-3 py-2 text-danger"><?= $giat['total_blokir'] > 0 ? $fmtRp((float)$giat['total_blokir']) : '-' ?></td>
                </tr>

                <?php foreach ($giat['children'] as $ro):
                  $roId = 'n' . (++$nodeSeq);
                ?>
                  <!-- Level 3: KRO / RO -->
                  <tr class="sakti-row is-branch level-3" data-node="<?= $roId ?>" data-parent="<?= $gId ?>" data-level="3" data-text="<?= esc(strtolower($ro['code'] . ' ' . $ro['name'])) ?>">
                    <td class="py-2" style="padding-left: 48px;">
                      <span class="sakti-chevron me-1"><i class="bi bi-chevron-right"></i></span>
                      <span class="sakti-badge badge-ro me-2"><?= esc($ro['code']) ?></span>
                      <span><?= esc($ro['name']) ?></span>
                    </td>
                    <td></td><td></td><td></td>
                    <td class="text-end py-2"><?= $fmtRp((float)$ro['total_pagu']) ?></td>
                    <td class="text-end pe-3 py-2 text-danger"><?= $ro['total_blokir'] > 0 ? $fmtRp((float)$ro['total_blokir']) : '-' ?></td>
                  </tr>

                  <?php foreach ($ro['children'] as $kmp):
                    $kId = 'n' . (++$nodeSeq);
                  ?>
                    <!-- Level 4: Komponen -->
                    <tr class="sakti-row is-branch level-4" data-node="<?= $kId ?>" data-parent="<?= $roId ?>" data-level="4" data-text="<?= esc(strtolower($kmp['code'] . ' ' . $kmp['name'])) ?>">
                      <td class="py-1" style="padding-left: 68px;">
                        <span class="sakti-chevron me-1"><i class="bi bi-chevron-right"></i></span>
                        <span class="sakti-badge badge-kmp me-2"><?= esc($kmp['code']) ?></span>
                        <span><?= esc($kmp['name']) ?></span>
                      </td>
                      <td></td><td></td><td></td>
                      <td class="text-end py-1"><?= $fmtRp((float)$kmp['total_pagu']) ?></td>
                      <td class="text-end pe-3 py-1 text-danger"><?= $kmp['total_blokir'] > 0 ? $fmtRp((float)$kmp['total_blokir']) : '-' ?></td>
                    </tr>

                    <?php foreach ($kmp['children'] as $skmp):
                      $sId = 'n' . (++$nodeSeq);
                    ?>
                      <!-- Level 5: Sub-Komponen -->
                      <tr class="sakti-row is-branch level-5" data-node="<?= $sId ?>" data-parent="<?= $kId ?>" data-level="5" data-text="<?= esc(strtolower($skmp['code'] . ' ' . $skmp['name'])) ?>">
                        <td class="py-1" style="padding-left: 88px;">
                          <span class="sakti-chevron me-1"><i class="bi bi-chevron-right"></i></span>
                          <span class="sakti-badge badge-skmp me-2"><?= esc($skmp['code']) ?></span>
                          <span><?= esc($skmp['name']) ?></span>
                        </td>
                        <td></td><td></td><td></td>
                        <td class="text-end py-1"><?= $fmtRp((float)$skmp['total_pagu']) ?></td>
                        <td class="text-end pe-3 py-1 text-danger"><?= $skmp['total_blokir'] > 0 ? $fmtRp((float)$skmp['total_blokir']) : '-' ?></td>
                      </tr>

                      <?php foreach ($skmp['children'] as $akun):
                        $aId = 'n' . (++$nodeSeq);
                      ?>
                        <!-- Level 6: Akun -->
                        <tr class="sakti-row is-branch level-6" data-node="<?= $aId ?>" data-parent="<?= $sId ?>" data-level="6" data-text="<?= esc(strtolower($akun['code'] . ' ' . $akun['name'])) ?>">
                          <td class="py-1" style="padding-left: 108px;">
                            <span class="sakti-chevron me-1"><i class="bi bi-chevron-right"></i></span>
                            <span class="sakti-badge badge-akun me-2"><?= esc($akun['code']) ?></span>
                            <span><?= esc($akun['name']) ?></span>
                            <span class="badge bg-white text-secondary border ms-1" style="font-size: 10px;"><?= count($akun['items']) ?> item</span>
                          </td>
                          <td></td><td></td><td></td>
                          <td class="text-end py-1"><?= $fmtRp((float)$akun['total_pagu']) ?></td>
                          <td class="text-end pe-3 py-1 text-danger"><?= $akun['total_blokir'] > 0 ? $fmtRp((float)$akun['total_blokir']) : '-' ?></td>
                        </tr>

                        <?php foreach ($akun['items'] as $it):
                          $itId = 'n' . (++$nodeSeq);
                        ?>
                          <!-- Level 7: Item Detail -->
                          <tr class="sakti-row level-7" data-node="<?= $itId ?>" data-parent="<?= $aId ?>" data-level="7" data-text="<?= esc(strtolower($akun['code'] . ' ' . $it['noitem'] . ' ' . $it['nmitem'])) ?>">
                            <td class="py-1" style="padding-left: 132px;">
                              <span class="sakti-badge badge-item me-2">#<?= esc($it['noitem'] ?: '-') ?></span>
                              <span><?= esc($it['nmitem']) ?></span>
                            </td>
                            <td class="text-end py-1 font-monospace"><?= $fmtNum((float)$it['volkeg']) ?></td>
                            <td class="text-center py-1 text-muted"><?= esc($it['satkeg']) ?></td>
                            <td class="text-end py-1 font-monospace"><?= number_format((float)$it['hargasat'], 0, ',', '.') ?></td>
                            <td class="text-end py-1 fw-semibold font-monospace"><?= number_format((float)$it['jumlah'], 0, ',', '.') ?></td>
                            <td class="text-end pe-3 py-1 text-danger font-monospace"><?= $it['rphblokir'] > 0 ? number_format((float)$it['rphblokir'], 0, ',', '.') : '-' ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endforeach; ?>
                    <?php endforeach; ?>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              <?php endforeach; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<!-- Modal Upload / Revisi RKAKL (Otomatis Terarsip) -->
<?php if ($canUploadRkakl): ?>
<div class="modal fade" id="uploadRkaklModal" tabindex="-1" aria-labelledby="uploadRkaklModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom">
        <h5 class="modal-title h6 fw-bold" id="uploadRkaklModalLabel">
          <i class="bi bi-cloud-arrow-up-fill text-primary me-2"></i>Upload / Revisi RKAKL (ADK SAKTI)
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" action="<?= base_url('admin/rkakl/upload') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-body">
          <div class="alert alert-info py-2 small mb-3">
            <i class="bi bi-archive-fill me-1"></i>
            Setiap unggahan RKAKL otomatis masuk ke <strong>Arsip &amp; Komparasi RKAKL</strong> sehingga versi sebelum revisi tetap tersimpan aman dan bisa dibandingkan kapan saja.
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">File ADK SAKTI (.s24/.s25/.s26/.s27/.zip/.pdf) <span class="text-danger">*</span></label>
            <input type="file" name="adk_file" class="form-control form-control-sm" accept=".s20,.s21,.s22,.s23,.s24,.s25,.s26,.s27,.s28,.s29,.s30,.zip,.rar,.pdf" required>
            <div class="form-text" style="font-size: 11px;">Tahun anggaran dideteksi otomatis dari isi file ADK SAKTI.</div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Mode Penyimpanan Revisi</label>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="upload_mode" id="modeNewRev" value="new_revision" checked>
              <label class="form-check-label small" for="modeNewRev">
                <strong>Simpan sebagai Revisi Baru</strong> — jadikan versi aktif &amp; arsipkan versi sebelum revisi
              </label>
            </div>
            <div class="form-check mt-1">
              <input class="form-check-input" type="radio" name="upload_mode" id="modeOverwrite" value="overwrite_latest">
              <label class="form-check-label small" for="modeOverwrite">
                Timpa versi aktif terakhir (untuk koreksi upload yang salah)
              </label>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Label Versi / Revisi</label>
            <input type="text" name="revision_label" class="form-control form-control-sm" placeholder="Contoh: Revisi 1 - Efisiensi Anggaran">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Lampiran PDF RKAKL (Opsional)</label>
            <input type="file" name="pdf_file" class="form-control form-control-sm" accept=".pdf">
          </div>

          <div class="mb-0">
            <label class="form-label small fw-bold">Catatan Perubahan (Opsional)</label>
            <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Misal: Pemotongan perjalanan dinas sesuai surat efisiensi..."></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-sm btn-primary fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Proses &amp; Arsipkan RKAKL
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  const table = document.getElementById('saktiTreeTable');
  if (!table) return;

  const rows = Array.from(table.querySelectorAll('tbody tr.sakti-row'));
  const nodeMap = new Map();
  const childrenMap = new Map();

  rows.forEach((tr) => {
    const id = tr.dataset.node;
    const parent = tr.dataset.parent || '';
    const level = parseInt(tr.dataset.level || '7', 10);
    nodeMap.set(id, { tr, id, parent, level, expanded: false });
    if (!childrenMap.has(parent)) childrenMap.set(parent, []);
    childrenMap.get(parent).push(id);
  });

  function renderVisibility() {
    rows.forEach((tr) => {
      const n = nodeMap.get(tr.dataset.node);
      if (!n.parent) {
        tr.style.display = '';
        return;
      }
      let curParent = n.parent;
      let visible = true;
      while (curParent) {
        const pNode = nodeMap.get(curParent);
        if (!pNode || !pNode.expanded) {
          visible = false;
          break;
        }
        curParent = pNode.parent;
      }
      tr.style.display = visible ? '' : 'none';
    });
  }

  function setExpanded(node, state) {
    node.expanded = state;
    node.tr.classList.toggle('is-expanded', state);
  }

  // Click handler on branch rows
  rows.forEach((tr) => {
    if (!tr.classList.contains('is-branch')) return;
    tr.addEventListener('click', () => {
      const node = nodeMap.get(tr.dataset.node);
      setExpanded(node, !node.expanded);
      renderVisibility();
    });
  });

  window.saktiExpandTo = function (maxLevel) {
    nodeMap.forEach((node) => {
      if (!node.tr.classList.contains('is-branch')) return;
      setExpanded(node, node.level < maxLevel);
    });
    renderVisibility();
  };

  window.filterSaktiTree = function (rawQuery) {
    const q = (rawQuery || '').trim().toLowerCase();
    if (!q) {
      window.saktiExpandTo(4);
      return;
    }

    const matchedIds = new Set();
    nodeMap.forEach((node) => {
      if ((node.tr.dataset.text || '').includes(q)) {
        matchedIds.add(node.id);
        let p = node.parent;
        while (p) {
          matchedIds.add(p);
          const pNode = nodeMap.get(p);
          p = pNode ? pNode.parent : '';
        }
      }
    });

    rows.forEach((tr) => {
      const node = nodeMap.get(tr.dataset.node);
      const show = matchedIds.has(node.id);
      tr.style.display = show ? '' : 'none';
      if (node.tr.classList.contains('is-branch')) {
        setExpanded(node, show);
      }
    });
  };

  // Default: expand down to Komponen (level 4) so RO & Komponen are immediately visible
  window.saktiExpandTo(4);
})();
</script>
<?= $this->endSection() ?>
