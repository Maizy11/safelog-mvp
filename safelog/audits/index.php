<?php
require_once __DIR__ . '/../includes/app.php';
$canEdit = can(['ROLE001','ROLE003','ROLE004','ROLE005']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        if (!$canEdit) throw new RuntimeException(tr('no_permission'));
        if (($_POST['action'] ?? '') === 'add') {
            $b = trim($_POST['batch_id'] ?? ''); $type = trim($_POST['audit_type'] ?? ''); $d = $_POST['audit_date'] ?? '';
            if ($b === '' || $type === '' || $d === '') throw new RuntimeException(tr('complete_all_fields'));
            $audId = new_id('AUD');
            $pdo->prepare("INSERT INTO audit (audit_id,production_batch_id,auditor_id,audit_date,audit_status,audit_type) VALUES (?,?,?,?, 'Open', ?)")
                ->execute([$audId, $b, $_SESSION['user_id'], $d, $type]);
            log_audit($pdo, 'audit', 'CREATE', $audId, null, ['batch' => $b, 'type' => $type, 'date' => $d, 'status' => 'Open']);
            flash('success', tr('audit_created'));
        } elseif (($_POST['action'] ?? '') === 'status') {
            $s = $_POST['audit_status'] ?? '';
            $audId = $_POST['audit_id'] ?? '';
            if (!in_array($s, ['Open','In Review','Closed'], true)) throw new RuntimeException(tr('invalid'));
            $prevSt = $pdo->prepare("SELECT audit_status FROM audit WHERE audit_id=?");
            $prevSt->execute([$audId]);
            $oldStatus = $prevSt->fetchColumn() ?: null;
            $pdo->prepare("UPDATE audit SET audit_status=? WHERE audit_id=?")->execute([$s, $audId]);
            log_audit($pdo, 'audit', 'STATUS_CHANGE', $audId, ['audit_status' => $oldStatus], ['audit_status' => $s]);
            flash('success', tr('audit_status_updated'));
        }
    } catch (Throwable $ex) { flash('error', $ex instanceof PDOException ? tr('could_not_save_audit') : $ex->getMessage()); }
    redirect('/audits/index.php');
}
$rows = $pdo->query("SELECT a.*, u.full_name, p.product_name,
   (SELECT COUNT(*) FROM ncr n WHERE n.audit_id=a.audit_id) AS ncrs
   FROM audit a JOIN user u ON u.user_id=a.auditor_id
   JOIN production_batch pb ON pb.production_batch_id=a.production_batch_id JOIN product p ON p.product_id=pb.product_id
   ORDER BY a.audit_date DESC, a.audit_id")->fetchAll(PDO::FETCH_ASSOC);
$batches = $pdo->query("SELECT pb.production_batch_id, p.product_name FROM production_batch pb JOIN product p ON p.product_id=pb.product_id ORDER BY pb.production_batch_id")->fetchAll(PDO::FETCH_ASSOC);
page_start(tr('audits'), tr('audits_intro'),
  $canEdit ? '<button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#f"><i class="bi bi-plus-lg me-1"></i>' . e(tr('new_audit')) . '</button>' : '');
?>
<?php if ($canEdit): ?>
<div class="dashboard-card mb-4 collapse" id="f"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<div class="row g-3">
<div class="col-md-4"><label class="form-label"><?= e(tr('batch')) ?> *</label><select class="form-select" name="batch_id" required><option value=""></option><?php foreach ($batches as $b): ?><option value="<?= e($b['production_batch_id']) ?>"><?= e($b['production_batch_id']) ?> - <?= e($b['product_name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label"><?= e(tr('type')) ?> *</label><select class="form-select" name="audit_type"><option value="Internal"><?= e(tr_label('Internal')) ?></option><option value="External"><?= e(tr_label('External')) ?></option></select></div>
<div class="col-md-3"><label class="form-label"><?= e(tr('date')) ?> *</label><input type="date" class="form-control" name="audit_date" value="<?= date('Y-m-d') ?>" required></div>
<div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100"><?= e(tr('save_btn')) ?></button></div></div></form></div>
<?php endif; ?>
<div class="dashboard-card"><div class="table-responsive"><table class="table table-hover align-middle">
<thead class="table-primary"><tr><th><?= e(tr('id')) ?></th><th><?= e(tr('batch')) ?></th><th><?= e(tr('product')) ?></th><th><?= e(tr('type')) ?></th><th><?= e(tr('auditor')) ?></th><th><?= e(tr('date')) ?></th><th><?= e(tr('ncr')) ?></th><th><?= e(tr('status')) ?></th></tr></thead>
<tbody><?php foreach ($rows as $r): ?><tr><td class="fw-semibold"><?= e($r['audit_id']) ?></td><td><a href="<?= BASE_URL ?>/reports/index.php?batch=<?= urlencode($r['production_batch_id']) ?>"><?= e($r['production_batch_id']) ?></a></td><td><?= e($r['product_name']) ?></td><td><?= e(tr_label($r['audit_type'])) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['audit_date']) ?></td><td><?= (int)$r['ncrs'] ?></td>
<td><?php if ($canEdit): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="audit_id" value="<?= e($r['audit_id']) ?>"><select name="audit_status" class="form-select form-select-sm w-auto" onchange="this.form.submit()"><?php foreach (['Open','In Review','Closed'] as $s): ?><option value="<?= e($s) ?>" <?= $s === $r['audit_status'] ? 'selected' : '' ?>><?= e(tr_label($s)) ?></option><?php endforeach; ?></select></form><?php else: echo status_badge($r['audit_status']); endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php page_end(); ?>
