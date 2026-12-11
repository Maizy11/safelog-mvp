<?php
require_once __DIR__ . '/../includes/app.php';
$canEdit = can(['ROLE001','ROLE002','ROLE003']);
$canClose = can(['ROLE001','ROLE003']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        if (!$canEdit) throw new RuntimeException(tr('no_permission'));
        $action = $_POST['action'] ?? '';
        if ($action === 'link_material') {
            $b = trim($_POST['batch_id'] ?? ''); $m = trim($_POST['material_id'] ?? ''); $q = $_POST['quantity'] ?? '';
            if ($b === '' || $m === '' || !is_numeric($q) || $q <= 0) throw new RuntimeException(tr('choose_batch_lot_qty'));
            $bmId = new_id('BM');
            $pdo->prepare("INSERT INTO batch_material (batch_material_id,production_batch_id,material_id,quantity_used,usage_notes) VALUES (?,?,?,?,?)")
                ->execute([$bmId, $b, $m, $q, trim($_POST['notes'] ?? '') ?: null]);
            log_audit($pdo, 'batch', 'CREATE', $b, null, ['linked_material' => $m, 'quantity' => $q]);
            flash('success', tr('lot_linked_to_batch'));
        } elseif ($action === 'set_status') {
            if (!$canClose) throw new RuntimeException(tr('only_qa_admin_batch_status'));
            $st = $_POST['batch_status'] ?? '';
            $bid = $_POST['batch_id'] ?? '';
            if (!in_array($st, ['In Progress','Completed','On Hold','Rejected'], true)) throw new RuntimeException(tr('invalid_status'));
            $prevSt = $pdo->prepare("SELECT batch_status FROM production_batch WHERE production_batch_id=?");
            $prevSt->execute([$bid]);
            $oldStatus = $prevSt->fetchColumn() ?: null;
            $pdo->prepare("UPDATE production_batch SET batch_status=? WHERE production_batch_id=?")->execute([$st, $bid]);
            log_audit($pdo, 'batch', 'STATUS_CHANGE', $bid, ['batch_status' => $oldStatus], ['batch_status' => $st]);
            flash('success', tr('batch_status_updated'));
        }
    } catch (Throwable $ex) { flash('error', $ex instanceof PDOException ? tr('could_not_save_details') : $ex->getMessage()); }
    redirect('/production/batches.php');
}
$batches = $pdo->query("SELECT pb.*, p.product_name, u.full_name,
   (SELECT COUNT(*) FROM batch_material bm WHERE bm.production_batch_id=pb.production_batch_id) AS lots,
   (SELECT COUNT(*) FROM ccp_log cl WHERE cl.production_batch_id=pb.production_batch_id AND cl.status='Fail') AS fails
   FROM production_batch pb JOIN product p ON p.product_id=pb.product_id JOIN user u ON u.user_id=pb.staff_id
   ORDER BY pb.production_date DESC, pb.production_batch_id")->fetchAll(PDO::FETCH_ASSOC);
$mats = $pdo->query("SELECT material_id, lot_number, material_name FROM raw_material ORDER BY lot_number")->fetchAll(PDO::FETCH_ASSOC);
$open = $pdo->query("SELECT pb.production_batch_id, p.product_name FROM production_batch pb JOIN product p ON p.product_id=pb.product_id WHERE pb.batch_status IN ('In Progress','On Hold') ORDER BY pb.production_batch_id")->fetchAll(PDO::FETCH_ASSOC);
page_start(tr('production_batches'), tr('batches_intro'),
  '<a class="btn btn-outline-primary" href="' . BASE_URL . '/production/ccp_logs.php"><i class="bi bi-plus-lg me-1"></i>' . e(tr('create_batch_log_ccp')) . '</a>');
?>
<?php if ($canEdit): ?>
<div class="dashboard-card mb-4"><h5 class="mb-3"><?= e(tr('link_lot_to_batch')) ?></h5>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="link_material">
<div class="row g-3">
 <div class="col-md-3"><label class="form-label"><?= e(tr('batch')) ?> *</label><select class="form-select" name="batch_id" required><option value=""></option><?php foreach ($open as $b): ?><option value="<?= e($b['production_batch_id']) ?>"><?= e($b['production_batch_id']) ?> - <?= e($b['product_name']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><label class="form-label"><?= e(tr('raw_material_lot')) ?> *</label><select class="form-select" name="material_id" required><option value=""></option><?php foreach ($mats as $m): ?><option value="<?= e($m['material_id']) ?>"><?= e($m['lot_number']) ?> - <?= e($m['material_name']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-2"><label class="form-label"><?= e(tr('quantity_used')) ?> *</label><input type="number" step="0.001" min="0.001" class="form-control" name="quantity" required></div>
 <div class="col-md-3"><label class="form-label"><?= e(tr('notes')) ?></label><input class="form-control" name="notes"></div>
 <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100"><?= e(tr('link_btn')) ?></button></div>
</div></form></div>
<?php endif; ?>
<div class="dashboard-card"><div class="table-responsive"><table class="table table-hover align-middle">
<thead class="table-primary"><tr><th><?= e(tr('batch')) ?></th><th><?= e(tr('product')) ?></th><th><?= e(tr('date')) ?></th><th><?= e(tr('staff')) ?></th><th><?= e(tr('lots')) ?></th><th><?= e(tr('ccp_fails')) ?></th><th><?= e(tr('status')) ?></th><th></th></tr></thead>
<tbody><?php foreach ($batches as $b): ?><tr>
<td class="fw-semibold"><?= e($b['production_batch_id']) ?></td><td><?= e($b['product_name']) ?></td><td><?= e($b['production_date']) ?></td><td><?= e($b['full_name']) ?></td><td><?= (int)$b['lots'] ?></td>
<td><?= (int)$b['fails'] > 0 ? '<span class="badge bg-danger">' . (int)$b['fails'] . '</span>' : '0' ?></td><td><?= status_badge($b['batch_status']) ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/reports/index.php?batch=<?= urlencode($b['production_batch_id']) ?>"><?= e(tr('report_btn')) ?></a>
<?php if ($canClose): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="set_status"><input type="hidden" name="batch_id" value="<?= e($b['production_batch_id']) ?>">
<select name="batch_status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()"><?php foreach (['In Progress','Completed','On Hold','Rejected'] as $s): ?><option value="<?= e($s) ?>" <?= $s === $b['batch_status'] ? 'selected' : '' ?>><?= e(tr_label($s)) ?></option><?php endforeach; ?></select></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php page_end(); ?>
