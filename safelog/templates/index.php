<?php
require_once __DIR__ . '/../includes/app.php';
$canEdit = can(['ROLE001', 'ROLE002', 'ROLE003', 'ROLE004', 'ROLE005']);

$standards = [
    'HALAL' => [
        'title' => tr('tpl_halal'),
        'desc'  => tr('tpl_halal_desc'),
        'items' => [1 => tr('tpl_halal_1'), 2 => tr('tpl_halal_2'), 3 => tr('tpl_halal_3'), 4 => tr('tpl_halal_4')],
    ],
    'MESTI' => [
        'title' => tr('tpl_mesti'),
        'desc'  => tr('tpl_mesti_desc'),
        'items' => [1 => tr('tpl_mesti_1'), 2 => tr('tpl_mesti_2'), 3 => tr('tpl_mesti_3'), 4 => tr('tpl_mesti_4')],
    ],
    'HACCP' => [
        'title' => tr('tpl_haccp'),
        'desc'  => tr('tpl_haccp_desc'),
        'items' => [1 => tr('tpl_haccp_1'), 2 => tr('tpl_haccp_2'), 3 => tr('tpl_haccp_3'), 4 => tr('tpl_haccp_4')],
    ],
];

$activeStd = strtoupper(trim($_GET['std'] ?? ($_POST['standard_code'] ?? 'HALAL')));
if (!isset($standards[$activeStd])) $activeStd = 'HALAL';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        if (!$canEdit) throw new RuntimeException(tr('no_permission'));
        $std = strtoupper(trim($_POST['standard_code'] ?? ''));
        if (!isset($standards[$std])) throw new RuntimeException(tr('invalid'));

        $batchId = trim($_POST['production_batch_id'] ?? '') ?: null;
        $notes = trim($_POST['notes'] ?? '') ?: null;
        $responses = [];
        $passed = 0;
        $total = 0;
        $hasFail = false;

        for ($i = 1; $i <= 4; $i++) {
            $val = (string)($_POST['item_' . $i] ?? 'Pass');
            if (!in_array($val, ['Pass', 'Fail', 'NA'], true)) $val = 'Pass';
            $responses['item_' . $i] = $val;
            if ($val !== 'NA') $total++;
            if ($val === 'Pass') $passed++;
            if ($val === 'Fail') $hasFail = true;
        }

        $overall = $hasFail ? 'Non-Compliant' : 'Compliant';
        $recId = new_id('CHK');
        $pdo->prepare("INSERT INTO compliance_record (record_id, standard_code, production_batch_id, staff_id, checked_at, checklist_json, passed_count, total_count, overall_status, notes) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?)")
            ->execute([$recId, $std, $batchId, $_SESSION['user_id'], json_encode($responses), $passed, $total, $overall, $notes]);

        log_audit($pdo, 'template', 'CREATE', $recId, null, [
            'standard' => $std,
            'batch' => $batchId,
            'score' => $passed . '/' . $total,
            'status' => $overall,
        ]);

        flash('success', tr('tpl_saved_success') . ' ' . $recId);
    } catch (Throwable $ex) {
        flash('error', $ex instanceof PDOException ? tr('could_not_save') : $ex->getMessage());
    }
    redirect('/templates/index.php?std=' . urlencode($activeStd));
}

$batches = $pdo->query("SELECT pb.production_batch_id, p.product_name FROM production_batch pb JOIN product p ON p.product_id = pb.product_id ORDER BY pb.production_date DESC, pb.production_batch_id")->fetchAll(PDO::FETCH_ASSOC);
$records = [];
try {
    $records = $pdo->query("SELECT cr.*, u.full_name FROM compliance_record cr JOIN user u ON u.user_id = cr.staff_id ORDER BY cr.checked_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {}

$tpl = $standards[$activeStd];
page_start(
    tr('templates_title'),
    tr('templates_intro'),
    '<button type="button" class="btn btn-outline-primary no-print" onclick="window.print()"><i class="bi bi-printer me-1"></i>' . e(tr('tpl_print_blank')) . '</button>'
);
?>
<div class="d-flex flex-wrap gap-2 mb-4 no-print">
  <?php foreach ($standards as $code => $meta): ?>
    <a href="?std=<?= e($code) ?>" class="btn <?= $code === $activeStd ? 'btn-primary' : 'btn-outline-primary' ?>">
      <?= e($meta['title']) ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="dashboard-card mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h4 class="mb-1"><?= e($tpl['title']) ?></h4>
      <p class="text-muted small mb-0"><?= e($tpl['desc']) ?></p>
    </div>
    <span class="badge text-bg-primary"><?= e($activeStd) ?></span>
  </div>

  <?php if ($canEdit): ?>
  <form method="post" data-offline-sync="template">
    <?= csrf_field() ?>
    <input type="hidden" name="standard_code" value="<?= e($activeStd) ?>">
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <label class="form-label"><?= e(tr('tpl_batch_optional')) ?></label>
        <select class="form-select" name="production_batch_id">
          <option value=""><?= e(tr('tpl_no_batch')) ?></option>
          <?php foreach ($batches as $b): ?>
            <option value="<?= e($b['production_batch_id']) ?>"><?= e($b['production_batch_id']) ?> &mdash; <?= e($b['product_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= e(tr('recorded_time')) ?></label>
        <input type="text" class="form-control" value="<?= e(tr_date(time(), 'datetime')) ?>" readonly>
      </div>
    </div>

    <div class="panel-title"><?= e(tr('tpl_items_header')) ?></div>
    <div class="tpl-checklist mb-3">
      <?php foreach ($tpl['items'] as $idx => $label): ?>
        <div class="tpl-row">
          <div class="tpl-item-text"><strong><?= $idx ?>.</strong> <?= e($label) ?></div>
          <div class="tpl-radios" role="group">
            <label class="btn btn-sm btn-outline-success"><input type="radio" name="item_<?= $idx ?>" value="Pass" checked> <?= e(tr('tpl_pass')) ?></label>
            <label class="btn btn-sm btn-outline-danger"><input type="radio" name="item_<?= $idx ?>" value="Fail"> <?= e(tr('tpl_fail')) ?></label>
            <label class="btn btn-sm btn-outline-secondary"><input type="radio" name="item_<?= $idx ?>" value="NA"> <?= e(tr('tpl_na')) ?></label>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mb-3">
      <label class="form-label"><?= e(tr('tpl_notes')) ?></label>
      <textarea class="form-control" name="notes" rows="2"></textarea>
    </div>

    <button type="submit" class="btn btn-primary no-print"><i class="bi bi-check2-square me-1"></i><?= e(tr('tpl_save_record')) ?></button>
  </form>
  <?php endif; ?>
</div>

<div class="dashboard-card no-print">
  <h5 class="mb-3"><?= e(tr('tpl_recent_records')) ?></h5>
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead class="table-primary">
        <tr>
          <th><?= e(tr('record_id')) ?></th>
          <th><?= e(tr('template_type')) ?></th>
          <th><?= e(tr('batch')) ?></th>
          <th><?= e(tr('tpl_score')) ?></th>
          <th><?= e(tr('status')) ?></th>
          <th><?= e(tr('recorded_by')) ?></th>
          <th><?= e(tr('date_time')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($records as $r): ?>
          <tr>
            <td class="id-cell"><?= e($r['record_id']) ?></td>
            <td><?= e(tr_label($r['standard_code'])) ?></td>
            <td><?= $r['production_batch_id'] ? '<a href="' . BASE_URL . '/reports/index.php?batch=' . urlencode($r['production_batch_id']) . '">' . e($r['production_batch_id']) . '</a>' : e(tr('tpl_no_batch')) ?></td>
            <td class="mono"><?= (int)$r['passed_count'] ?> / <?= (int)$r['total_count'] ?></td>
            <td><?= status_badge($r['overall_status']) ?></td>
            <td><?= e($r['full_name']) ?></td>
            <td><?= e($r['checked_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$records): ?>
          <tr><td colspan="7" class="text-center text-muted py-4"><?= e(tr('tpl_no_records')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_end(); ?>
