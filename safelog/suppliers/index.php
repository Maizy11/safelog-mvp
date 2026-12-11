<?php
require_once __DIR__ . '/../includes/app.php';
$canEdit = can(['ROLE001','ROLE002','ROLE003']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        if (!$canEdit) throw new RuntimeException(tr('no_permission'));
        $name = trim($_POST['supplier_name'] ?? '');
        $company = trim($_POST['company_name'] ?? '');
        $cert = trim($_POST['cert_ref'] ?? '');
        $expiry = $_POST['expiry_date'] ?? '';
        if ($name === '' || $company === '' || $cert === '' || $expiry === '') throw new RuntimeException(tr('complete_all_fields'));
        $status = (strtotime($expiry) < strtotime('today')) ? 'Expired' : 'Active';
        $supId = new_id('SUP');
        $pdo->prepare("INSERT INTO supplier (supplier_id,supplier_name,company_name,certification_reference_number,certification_status,expiry_date) VALUES (?,?,?,?,?,?)")
            ->execute([$supId, $name, $company, $cert, $status, $expiry]);
        log_audit($pdo, 'supplier', 'CREATE', $supId, null, ['company' => $company, 'cert_ref' => $cert, 'status' => $status]);
        flash('success', tr('supplier_added'));
    } catch (Throwable $ex) { flash('error', $ex instanceof PDOException ? tr('could_not_save_supplier') : $ex->getMessage()); }
    redirect('/suppliers/index.php');
}
$rows = $pdo->query("SELECT * FROM supplier ORDER BY company_name")->fetchAll(PDO::FETCH_ASSOC);
page_start(tr('suppliers'), tr('suppliers_intro'),
    $canEdit ? '<button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#f"><i class="bi bi-plus-lg me-1"></i>' . e(tr('add_supplier')) . '</button>' : '');
?>
<?php if ($canEdit): ?>
<div class="dashboard-card mb-4 collapse" id="f"><form method="post"><?= csrf_field() ?>
<div class="row g-3">
 <div class="col-md-3"><label class="form-label"><?= e(tr('contact_name')) ?> *</label><input class="form-control" name="supplier_name" maxlength="100" required></div>
 <div class="col-md-3"><label class="form-label"><?= e(tr('company')) ?> *</label><input class="form-control" name="company_name" maxlength="100" required></div>
 <div class="col-md-3"><label class="form-label"><?= e(tr('certificate_ref_no')) ?> *</label><input class="form-control" name="cert_ref" maxlength="100" required></div>
 <div class="col-md-3"><label class="form-label"><?= e(tr('certificate_expiry')) ?> *</label><input type="date" class="form-control" name="expiry_date" required></div>
</div><button class="btn btn-primary mt-3"><?= e(tr('save_btn')) ?></button></form></div>
<?php endif; ?>
<div class="dashboard-card"><div class="table-responsive"><table class="table table-hover align-middle">
<thead class="table-primary"><tr><th><?= e(tr('id')) ?></th><th><?= e(tr('company')) ?></th><th><?= e(tr('contact')) ?></th><th><?= e(tr('certificate')) ?></th><th><?= e(tr('expiry')) ?></th><th><?= e(tr('status')) ?></th></tr></thead>
<tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['supplier_id']) ?></td><td class="fw-semibold"><?= e($r['company_name']) ?></td><td><?= e($r['supplier_name']) ?></td><td><?= e($r['certification_reference_number']) ?></td><td><?= e($r['expiry_date']) ?></td><td><?= status_badge($r['certification_status']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php page_end(); ?>
