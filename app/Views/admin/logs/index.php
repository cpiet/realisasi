<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
  <div>
    <div class="eyebrow text-primary fw-bold mb-1" style="font-size: 11px; letter-spacing: 0.08em;">
      SISTEM &amp; KEAMANAN • AUDIT TRAIL
    </div>
    <h1 class="page-title mb-1">Log Aktivitas &amp; Akses Pengguna</h1>
    <div class="text-muted small">Rekaman waktu, alamat IP, perangkat, login PIN/password, dan halaman yang diakses pengguna internal maupun publik.</div>
  </div>

  <div class="d-flex align-items-center gap-2 flex-wrap">
    <a href="<?= base_url('admin/logs/export?' . http_build_query($filters)) ?>" class="btn-simran btn-sm bg-white border text-success fw-semibold">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
    </a>
    <form method="post" action="<?= base_url('admin/logs/prune') ?>" onsubmit="return confirm('Hapus log aktivitas yang lebih lama dari 90 hari?')">
      <?= csrf_field() ?>
      <input type="hidden" name="days" value="90">
      <button type="submit" class="btn-simran btn-sm bg-white border text-danger fw-semibold">
        <i class="bi bi-trash3 me-1"></i> Bersihkan &gt; 90 Hari
      </button>
    </form>
  </div>
</div>

<!-- KPI Summary Today -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card-simran p-3 h-100 border-start border-4 border-primary">
      <div class="text-muted fw-bold" style="font-size: 11px;">AKTIVITAS HARI INI</div>
      <div class="fs-4 fw-bold text-dark mt-1"><?= number_format((int)$today_stats['total'], 0, ',', '.') ?></div>
      <div class="small text-muted">Total hit tercatat</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card-simran p-3 h-100 border-start border-4 border-success">
      <div class="text-muted fw-bold" style="font-size: 11px;">LOGIN BERHASIL (HARI INI)</div>
      <div class="fs-4 fw-bold text-success mt-1"><?= number_format((int)$today_stats['logins'], 0, ',', '.') ?></div>
      <div class="small text-muted">Via PIN &amp; Password</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card-simran p-3 h-100 border-start border-4 border-info">
      <div class="text-muted fw-bold" style="font-size: 11px;">IP UNIK HARI INI</div>
      <div class="fs-4 fw-bold text-info mt-1"><?= number_format((int)$today_stats['unique_ips'], 0, ',', '.') ?></div>
      <div class="small text-muted">Alamat IP berbeda</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card-simran p-3 h-100 border-start border-4 border-danger">
      <div class="text-muted fw-bold" style="font-size: 11px;">GAGAL LOGIN / DITOLAK</div>
      <div class="fs-4 fw-bold text-danger mt-1"><?= number_format((int)$today_stats['failed'], 0, ',', '.') ?></div>
      <div class="small text-muted">Hari ini (401 / 403)</div>
    </div>
  </div>
</div>

<!-- Filter Bar -->
<div class="card-simran p-3 mb-3">
  <form method="get" action="<?= base_url('admin/logs') ?>" class="row g-2 align-items-end">
    <div class="col-12 col-md-3">
      <label class="form-label small fw-bold mb-1">Cari User / IP / Halaman</label>
      <input type="text" name="q" class="form-control form-control-sm" value="<?= esc($filters['q']) ?>" placeholder="Misal: stafren, 192.168, rkakl...">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-bold mb-1">Tipe Aktivitas</label>
      <select name="event_type" class="form-select form-select-sm">
        <option value="all" <?= $filters['event_type'] === 'all' ? 'selected' : '' ?>>Semua Tipe</option>
        <option value="login_success" <?= $filters['event_type'] === 'login_success' ? 'selected' : '' ?>>Login Berhasil</option>
        <option value="login_failed" <?= $filters['event_type'] === 'login_failed' ? 'selected' : '' ?>>Login Gagal</option>
        <option value="logout" <?= $filters['event_type'] === 'logout' ? 'selected' : '' ?>>Logout</option>
        <option value="action" <?= $filters['event_type'] === 'action' ? 'selected' : '' ?>>Aksi Perubahan (POST)</option>
        <option value="pageview" <?= $filters['event_type'] === 'pageview' ? 'selected' : '' ?>>Kunjungan Halaman</option>
        <option value="denied" <?= $filters['event_type'] === 'denied' ? 'selected' : '' ?>>Akses Ditolak (403)</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-bold mb-1">Role</label>
      <select name="role" class="form-select form-select-sm">
        <option value="all" <?= $filters['role'] === 'all' ? 'selected' : '' ?>>Semua Role</option>
        <option value="admin" <?= $filters['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
        <option value="operator" <?= $filters['role'] === 'operator' ? 'selected' : '' ?>>Operator</option>
        <option value="pimpinan" <?= $filters['role'] === 'pimpinan' ? 'selected' : '' ?>>Pimpinan</option>
        <option value="guest" <?= $filters['role'] === 'guest' ? 'selected' : '' ?>>Publik / Tamu</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-bold mb-1">Dari Tanggal</label>
      <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($filters['date_from']) ?>">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-bold mb-1">Sampai Tanggal</label>
      <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($filters['date_to']) ?>">
    </div>
    <div class="col-12 col-md-1 d-flex gap-1">
      <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Filter</button>
    </div>
  </form>
</div>

<!-- Table -->
<div class="card-simran p-0 overflow-hidden">
  <div class="table-responsive" style="max-height: 68vh; overflow-y: auto;">
    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12.5px;">
      <thead class="table-light sticky-top">
        <tr>
          <th class="ps-3 py-2">Waktu (WIB)</th>
          <th class="py-2">Pengguna &amp; Role</th>
          <th class="py-2">Alamat IP</th>
          <th class="py-2">Perangkat</th>
          <th class="py-2">Event</th>
          <th class="py-2">Halaman / Aktivitas</th>
          <th class="pe-3 py-2 text-center">HTTP</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-5">Belum ada rekaman log aktivitas sesuai filter.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($logs as $row):
            $ev = (string)$row['event_type'];
            $badgeClass = match ($ev) {
                'login_pin', 'login_password' => 'bg-success-subtle text-success border border-success-subtle',
                'login_failed', 'denied'      => 'bg-danger-subtle text-danger border border-danger-subtle',
                'action'                      => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'logout'                      => 'bg-secondary-subtle text-secondary border',
                default                       => 'bg-primary-subtle text-primary border border-primary-subtle',
            };
            $evLabel = match ($ev) {
                'login_pin'      => 'Login PIN',
                'login_password' => 'Login Password',
                'login_failed'   => 'Login Gagal',
                'logout'         => 'Logout',
                'action'         => 'Ubah Data',
                'denied'         => 'Ditolak',
                default          => 'Lihat Halaman',
            };
            $roleColor = match ($row['role']) {
                'admin'    => 'bg-dark text-white',
                'operator' => 'bg-info-subtle text-info-emphasis',
                'pimpinan' => 'bg-primary-subtle text-primary',
                default    => 'bg-light text-muted border',
            };
          ?>
            <tr>
              <td class="ps-3 py-2 text-nowrap font-monospace">
                <div class="fw-semibold text-dark"><?= esc(date('d M Y', strtotime($row['created_at']))) ?></div>
                <div class="text-muted" style="font-size: 11px;"><?= esc(date('H:i:s', strtotime($row['created_at']))) ?></div>
              </td>
              <td class="py-2">
                <div class="fw-semibold text-dark"><?= esc($row['name'] ?: 'Publik') ?></div>
                <div class="d-flex align-items-center gap-1 mt-0.5">
                  <span class="text-muted" style="font-size: 11px;">@<?= esc($row['username'] ?: 'publik') ?></span>
                  <span class="badge <?= $roleColor ?>" style="font-size: 9.5px;"><?= esc($row['role'] ?: 'guest') ?></span>
                </div>
              </td>
              <td class="py-2 font-monospace text-nowrap">
                <span class="badge bg-light text-dark border fw-normal"><?= esc($row['ip_address']) ?></span>
              </td>
              <td class="py-2 text-muted text-nowrap" style="font-size: 11.5px;" title="<?= esc($row['user_agent'] ?? '') ?>">
                <?= esc(\App\Models\AccessLogModel::parseDeviceLabel($row['user_agent'] ?? '')) ?>
              </td>
              <td class="py-2 text-nowrap">
                <span class="badge <?= $badgeClass ?>"><?= esc($evLabel) ?></span>
              </td>
              <td class="py-2">
                <div class="fw-semibold text-dark"><?= esc($row['description'] ?: '-') ?></div>
                <div class="text-muted font-monospace" style="font-size: 10.5px;">
                  <?= esc($row['method']) ?> /<?= esc($row['uri']) ?><?= !empty($row['query_string']) ? '?' . esc($row['query_string']) : '' ?>
                </div>
              </td>
              <td class="pe-3 py-2 text-center font-monospace">
                <span class="badge <?= (int)$row['status_code'] >= 400 ? 'bg-danger' : 'bg-light text-dark border' ?>">
                  <?= (int)$row['status_code'] ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-3 py-2 bg-light border-top small text-muted">
    Menampilkan maksimal 250 aktivitas terbaru. Gunakan filter atau tombol <strong>Export CSV</strong> untuk audit lebih lanjut.
  </div>
</div>
<?= $this->endSection() ?>
