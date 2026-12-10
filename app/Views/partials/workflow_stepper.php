<?php
/**
 * Budget Workflow Stepper
 * @var int $activeStep 1..4
 * @var int|string|null $yearVal
 */
$activeStep = $activeStep ?? 1;
$yearVal = $yearVal ?? (session()->get('selected_year') ?? date('Y'));
$yq = '?year=' . urlencode((string)$yearVal);

$steps = [
    1 => ['label' => '1. Pagu DIPA & RPD', 'url' => base_url('admin/pagu' . $yq), 'icon' => 'bi-bank'],
    2 => ['label' => '2. Rencana Penarikan (RPA)', 'url' => base_url('admin/rpa' . $yq), 'icon' => 'bi-table'],
    3 => ['label' => '3. Realisasi & LRA', 'url' => base_url('admin/realisasi' . $yq), 'icon' => 'bi-graph-up-arrow'],
    4 => ['label' => '4. Kinerja IKPA', 'url' => base_url('admin/ikpa' . $yq), 'icon' => 'bi-speedometer2'],
];
?>
<div class="d-flex align-items-center flex-wrap gap-2 p-2 px-3 mb-3 rounded-3" style="background: var(--apple-card); border: 1px solid var(--apple-border-light); font-size: 12.5px;">
  <span class="text-muted fw-semibold me-1 d-none d-md-inline" style="font-size: 11.5px;">Alur T.A. <?= esc($yearVal) ?>:</span>
  <?php foreach ($steps as $num => $st):
    $isCurrent = ($num === (int)$activeStep);
    $isDone = ($num < (int)$activeStep);
  ?>
    <a href="<?= $st['url'] ?>"
       class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill text-decoration-none <?= $isCurrent ? 'fw-bold' : '' ?>"
       style="<?= $isCurrent
          ? 'background: var(--apple-blue); color: #fff;'
          : ($isDone
              ? 'background: var(--apple-green-tint); color: var(--apple-green); border: 1px solid var(--apple-green-border);'
              : 'background: var(--apple-card-subtle); color: var(--apple-secondary); border: 1px solid var(--apple-border-light);') ?>">
      <i class="bi <?= $isDone ? 'bi-check-circle-fill' : $st['icon'] ?>"></i>
      <span><?= esc($st['label']) ?></span>
    </a>
    <?php if ($num < 4): ?>
      <i class="bi bi-chevron-right text-muted d-none d-sm-inline" style="font-size: 10px;"></i>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
