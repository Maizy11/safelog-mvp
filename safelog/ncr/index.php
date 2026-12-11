<?php
require_once __DIR__ . '/../includes/app.php';
$canEdit = can(['ROLE001','ROLE003','ROLE004','ROLE005']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        if (!$canEdit) throw new RuntimeException(tr('no_permission'));
        $a = $_POST['action'] ?? '';
        if ($a === 'add') {
            $aud = trim($_POST['audit_id'] ?? ''); $desc = trim($_POST['issue_description'] ?? ''); $sev = $_POST['severity_level'] ?? '';
            if ($aud === '' || $desc === '' || !in_array($sev, ['Minor','Major','Critical'], true)) throw new RuntimeException(tr('complete_all_fields'));
            $ncrId = new_id('NCR');
            $pdo->prepare("INSERT INTO ncr (ncr_id,audit_id,issue_description,severity_level,ncr_status,created_date) VALUES (?,?,?,?, 'Open', CURDATE())")->execute([$ncrId, $aud, $desc, $sev]);
            log_audit($pdo, 'ncr', 'CREATE', $ncrId, null, ['audit_id' => $aud, 'severity' => $sev, 'status' => 'Open']);
            flash('success', tr('ncr_raised'));
        } elseif ($a === 'status') {
            $s = $_POST['ncr_status'] ?? '';
            $ncrId = $_POST['ncr_id'] ?? '';
            if (!in_array($s, ['Open','In Progress','Resolved'], true)) throw new RuntimeException(tr('invalid'));
            $prevSt = $pdo->prepare("SELECT ncr_status FROM ncr WHERE ncr_id=?");
            $prevSt->execute([$ncrId]);
            $oldStatus = $prevSt->fetchColumn() ?: null;
            $pdo->prepare("UPDATE ncr SET ncr_status=? WHERE ncr_id=?")->execute([$s, $ncrId]);
            log_audit($pdo, 'ncr', 'STATUS_CHANGE', $ncrId, ['ncr_status' => $oldStatus], ['ncr_status' => $s]);
            flash('success', tr('ncr_status_updated'));
        } elseif ($a === 'action') {
            $n = trim($_POST['ncr_id'] ?? ''); $d = trim($_POST['action_description'] ?? '');
            if ($n === '' || $d === '') throw new RuntimeException(tr('describe_corrective_action'));
            $actId = new_id('ACT');
            $pdo->prepare("INSERT INTO corrective_action (action_id,ncr_id,action_description,resolution_status) VALUES (?,?,?, 'Pending')")->execute([$actId, $n, $d]);
            log_audit($pdo, 'ncr', 'CREATE', $n, null, ['corrective_action_id' => $actId, 'description' => $d]);
            flash('success', tr('corrective_action_added'));
        }
    } catch (Throwable $ex) { flash('error', $ex instanceof PDOException ? tr('could_not_save') : $ex->getMessage()); }
    redirect('/ncr/index.php');
}
$rows = $pdo->query("SELECT n.*, a.production_batch_id FROM ncr n JOIN audit a ON a.audit_id=n.audit_id ORDER BY n.created_date DESC, n.ncr_id")->fetchAll(PDO::FETCH_ASSOC);
$acts = [];
foreach ($pdo->query("SELECT * FROM corrective_action ORDER BY action_id")->fetchAll(PDO::FETCH_ASSOC) as $x) $acts[$x['ncr_id']][] = $x;
$audits = $pdo->query("SELECT audit_id, production_batch_id FROM audit ORDER BY audit_id")->fetchAll(PDO::FETCH_ASSOC);
page_start(tr('ncr_page_title'), tr('ncr_page_intro'),
  $canEdit ? '<button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#f"><i class="bi bi-plus-lg me-1"></i>' . e(tr('raise_ncr')) . '</button>' : '');
?>
<?php if ($canEdit): ?>
<div class="dashboard-card mb-4 collapse" id="f"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<div class="row g-3">
<div class="col-md-3"><label class="form-label"><?= e(tr('audit')) ?> *</label><select class="form-select" name="audit_id" required><option value=""></option><?php foreach ($audits as $a): ?><option value="<?= e($a['audit_id']) ?>"><?= e($a['audit_id']) ?> (<?= e($a['production_batch_id']) ?>)</option><?php endforeach; ?></select></div>
<div class="col-md-2"><label class="form-label"><?= e(tr('severity')) ?> *</label><select class="form-select" name="severity_level"><option value="Minor"><?= e(tr_label('Minor')) ?></option><option value="Major"><?= e(tr_label('Major')) ?></option><option value="Critical"><?= e(tr_label('Critical')) ?></option></select></div>
<div class="col-md-5"><label class="form-label"><?= e(tr('issue_description')) ?> *</label><input class="form-control" name="issue_description" required></div>
<div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100"><?= e(tr('save_btn')) ?></button></div></div></form></div>
<?php endif; ?>
<div class="dashboard-card"><div class="table-responsive"><table class="table align-middle">
<thead class="table-primary"><tr><th><?= e(tr('id')) ?></th><th><?= e(tr('audit')) ?></th><th><?= e(tr('issue')) ?></th><th><?= e(tr('severity')) ?></th><th><?= e(tr('date')) ?></th><th><?= e(tr('status')) ?></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="fw-semibold"><?= e($r['ncr_id']) ?></td><td><?= e($r['audit_id']) ?><br><small class="text-muted"><?= e($r['production_batch_id']) ?></small></td>
<td><?= e($r['issue_description']) ?>
<?php foreach ($acts[$r['ncr_id']] ?? [] as $x): ?><div class="small text-muted mt-1"><i class="bi bi-arrow-return-right"></i> <?= e($x['action_description']) ?> (<?= e(tr_label($x['resolution_status'])) ?>)</div><?php endforeach; ?>
<?php if ($canEdit): ?><form method="post" class="d-flex gap-1 mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="action"><input type="hidden" name="ncr_id" value="<?= e($r['ncr_id']) ?>"><input class="form-control form-control-sm" name="action_description" placeholder="<?= e(tr('add_corrective_action_placeholder')) ?>"><button class="btn btn-sm btn-outline-primary">+</button></form><?php endif; ?></td>
<td><?= status_badge($r['severity_level']) ?></td><td><?= e($r['created_date']) ?></td>
<td><?php if ($canEdit): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="ncr_id" value="<?= e($r['ncr_id']) ?>"><select name="ncr_status" class="form-select form-select-sm w-auto" onchange="this.form.submit()"><?php foreach (['Open','In Progress','Resolved'] as $s): ?><option value="<?= e($s) ?>" <?= $s === $r['ncr_status'] ? 'selected' : '' ?>><?= e(tr_label($s)) ?></option><?php endforeach; ?></select></form><?php else: echo status_badge($r['ncr_status']); endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php page_end(); ?>
