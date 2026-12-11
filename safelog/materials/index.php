<?php
require_once __DIR__ . '/../includes/app.php';
$canEdit = can(['ROLE001','ROLE002','ROLE003']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        if (!$canEdit) throw new RuntimeException(tr('no_permission'));
        $sup = trim($_POST['supplier_id'] ?? '');
        $lot = strtoupper(trim($_POST['lot_number'] ?? ''));
        $name = trim($_POST['material_name'] ?? '');
        $date = $_POST['delivery_date'] ?? '';
        $qty = $_POST['received_quantity'] ?? '';
        if ($sup === '' || $lot === '' || $name === '' || $date === '' || !is_numeric($qty) || $qty <= 0)
            throw new RuntimeException(tr('complete_all_fields_correctly'));
        $dup = $pdo->prepare("SELECT COUNT(*) FROM raw_material WHERE lot_number=?"); $dup->execute([$lot]);
        if ($dup->fetchColumn()) throw new RuntimeException(tr('lot_exists'));
        $matId = new_id('MAT');
        $pdo->prepare("INSERT INTO raw_material (material_id,supplier_id,lot_number,material_name,delivery_date,received_quantity) VALUES (?,?,?,?,?,?)")
            ->execute([$matId, $sup, $lot, $name, $date, $qty]);
        log_audit($pdo, 'material', 'CREATE', $matId, null, ['lot_number' => $lot, 'material' => $name, 'qty' => $qty]);
        flash('success', tr('lot_received'));
    } catch (PDOException $ex) {
        // The database blocks lots from suppliers whose certificate is not valid.
        flash('error', tr('material_save_blocked'));
    } catch (Throwable $ex) { flash('error', $ex->getMessage()); }
    redirect('/materials/index.php');
}
$suppliers = $pdo->query("SELECT supplier_id, company_name, certification_status FROM supplier ORDER BY company_name")->fetchAll(PDO::FETCH_ASSOC);
$q = trim($_GET['q'] ?? '');
$sql = "SELECT rm.*, s.company_name FROM raw_material rm JOIN supplier s ON s.supplier_id=rm.supplier_id";
$params = [];
if ($q !== '') { $sql .= " WHERE rm.lot_number LIKE ? OR rm.material_name LIKE ?"; $params = ["%$q%", "%$q%"]; }
$sql .= " ORDER BY rm.delivery_date DESC, rm.lot_number";
$st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll(PDO::FETCH_ASSOC);
page_start(tr('raw_materials'), tr('materials_intro'),
    $canEdit ? '<button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#f"><i class="bi bi-plus-lg me-1"></i>' . e(tr('receive_lot')) . '</button>' : '');
?>
<?php if ($canEdit): ?>
<div class="dashboard-card mb-4 collapse" id="f"><form method="post"><?= csrf_field() ?>
<div class="row g-3">
 <div class="col-md-3"><label class="form-label"><?= e(tr('supplier')) ?> *</label><select class="form-select" name="supplier_id" required><option value=""></option><?php foreach ($suppliers as $s): ?><option value="<?= e($s['supplier_id']) ?>"><?= e($s['company_name']) ?> (<?= e(tr_label($s['certification_status'])) ?>)</option><?php endforeach; ?></select></div>
 <div class="col-md-3"><label class="form-label"><?= e(tr('lot_number')) ?> *</label><input class="form-control" name="lot_number" maxlength="50" placeholder="LOT-2026-0701" required></div>
 <div class="col-md-3"><label class="form-label"><?= e(tr('material_name')) ?> *</label><input class="form-control" name="material_name" maxlength="100" required></div>
 <div class="col-md-2"><label class="form-label"><?= e(tr('delivery_date')) ?> *</label><input type="date" class="form-control" name="delivery_date" value="<?= date('Y-m-d') ?>" required></div>
 <div class="col-md-1"><label class="form-label"><?= e(tr('qty')) ?> *</label><input type="number" step="0.01" min="0.01" class="form-control" name="received_quantity" required></div>
</div><button class="btn btn-primary mt-3"><?= e(tr('save_btn')) ?></button></form></div>
<?php endif; ?>
<div class="dashboard-card">
<form class="row g-2 mb-3" method="get"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e(tr('search_lot_material')) ?>"></div><div class="col-auto"><button class="btn btn-outline-primary"><?= e(tr('search_btn')) ?></button></div></form>
<div class="table-responsive"><table class="table table-hover align-middle">
<thead class="table-primary"><tr><th><?= e(tr('lot_number')) ?></th><th><?= e(tr('material')) ?></th><th><?= e(tr('supplier')) ?></th><th><?= e(tr('delivered')) ?></th><th><?= e(tr('quantity')) ?></th><th></th></tr></thead>
<tbody><?php foreach ($rows as $r): ?><tr><td class="fw-semibold"><?= e($r['lot_number']) ?></td><td><?= e($r['material_name']) ?></td><td><?= e($r['company_name']) ?></td><td><?= e($r['delivery_date']) ?></td><td><?= e($r['received_quantity']) ?></td>
<td><a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/traceability/index.php?q=<?= urlencode($r['lot_number']) ?>"><?= e(tr('trace')) ?></a></td></tr><?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(tr('no_lots_found')) ?></td></tr><?php endif; ?></tbody></table></div></div>
<?php page_end(); ?>
