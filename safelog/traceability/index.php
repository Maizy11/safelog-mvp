<?php
require_once __DIR__ . '/../includes/app.php';
$q = strtoupper(trim($_GET['q'] ?? ''));
$lotRows = $batchRows = $batchInfo = $batchMats = $batchLogs = null;
if ($q !== '') {
    // FORWARD trace: which batches/products used this raw material lot?
    $st = $pdo->prepare("SELECT rm.lot_number, rm.material_name, s.company_name, pb.production_batch_id, pb.production_date, pb.batch_status, p.product_name, bm.quantity_used
        FROM raw_material rm JOIN supplier s ON s.supplier_id=rm.supplier_id
        JOIN batch_material bm ON bm.material_id=rm.material_id
        JOIN production_batch pb ON pb.production_batch_id=bm.production_batch_id
        JOIN product p ON p.product_id=pb.product_id
        WHERE rm.lot_number LIKE ? ORDER BY pb.production_date");
    $st->execute(["%$q%"]); $lotRows = $st->fetchAll(PDO::FETCH_ASSOC);
    // BACKWARD trace: which lots went into this batch?
    $st = $pdo->prepare("SELECT pb.*, p.product_name FROM production_batch pb JOIN product p ON p.product_id=pb.product_id WHERE pb.production_batch_id = ?");
    $st->execute([$q]); $batchInfo = $st->fetch(PDO::FETCH_ASSOC);
    if ($batchInfo) {
        $st = $pdo->prepare("SELECT rm.lot_number, rm.material_name, rm.delivery_date, s.company_name, bm.quantity_used FROM batch_material bm JOIN raw_material rm ON rm.material_id=bm.material_id JOIN supplier s ON s.supplier_id=rm.supplier_id WHERE bm.production_batch_id=?");
        $st->execute([$q]); $batchMats = $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
page_start(tr('traceability'), tr('traceability_intro'));
?>
<div class="dashboard-card mb-4"><form class="row g-2" method="get">
<div class="col-md-6"><input class="form-control form-control-lg" name="q" value="<?= e($q) ?>" placeholder="<?= e(tr('trace_placeholder')) ?>" autofocus></div>
<div class="col-auto"><button class="btn btn-primary btn-lg"><i class="bi bi-search me-1"></i><?= e(tr('trace')) ?></button></div></form></div>
<?php if ($q !== ''): ?>
<div class="dashboard-card mb-4"><h5><?= e(tr('lot_found_in_batches')) ?></h5>
<?php if ($lotRows): ?><div class="table-responsive"><table class="table table-hover"><thead class="table-primary"><tr><th><?= e(tr('lot_col')) ?></th><th><?= e(tr('material')) ?></th><th><?= e(tr('supplier')) ?></th><th><?= e(tr('batch')) ?></th><th><?= e(tr('product')) ?></th><th><?= e(tr('date')) ?></th><th><?= e(tr('quantity_used')) ?></th><th><?= e(tr('status')) ?></th></tr></thead><tbody>
<?php foreach ($lotRows as $r): ?><tr><td class="fw-semibold"><?= e($r['lot_number']) ?></td><td><?= e($r['material_name']) ?></td><td><?= e($r['company_name']) ?></td><td><a href="?q=<?= urlencode($r['production_batch_id']) ?>"><?= e($r['production_batch_id']) ?></a></td><td><?= e($r['product_name']) ?></td><td><?= e($r['production_date']) ?></td><td><?= e($r['quantity_used']) ?></td><td><?= status_badge($r['batch_status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: ?><p class="text-muted mb-0"><?= e(tr('no_batch_uses_lot')) ?></p><?php endif; ?></div>
<?php if ($batchInfo): ?>
<div class="dashboard-card"><h5><?= e(tr('batch')) ?> <?= e($batchInfo['production_batch_id']) ?> - <?= e($batchInfo['product_name']) ?> <?= status_badge($batchInfo['batch_status']) ?></h5>
<p class="text-muted"><?= e(tr('produced_on')) ?> <?= e($batchInfo['production_date']) ?></p>
<div class="table-responsive"><table class="table"><thead class="table-primary"><tr><th><?= e(tr('lot_col')) ?></th><th><?= e(tr('material')) ?></th><th><?= e(tr('supplier')) ?></th><th><?= e(tr('delivered')) ?></th><th><?= e(tr('quantity_used')) ?></th></tr></thead><tbody>
<?php foreach ($batchMats as $r): ?><tr><td class="fw-semibold"><a href="?q=<?= urlencode($r['lot_number']) ?>"><?= e($r['lot_number']) ?></a></td><td><?= e($r['material_name']) ?></td><td><?= e($r['company_name']) ?></td><td><?= e($r['delivery_date']) ?></td><td><?= e($r['quantity_used']) ?></td></tr><?php endforeach; if (!$batchMats): ?><tr><td colspan="5" class="text-muted"><?= e(tr('no_raw_material_linked')) ?></td></tr><?php endif; ?></tbody></table></div>
<a class="btn btn-outline-primary" href="<?= BASE_URL ?>/reports/index.php?batch=<?= urlencode($batchInfo['production_batch_id']) ?>"><i class="bi bi-printer me-1"></i><?= e(tr('open_audit_report')) ?></a></div>
<?php endif; endif; ?>
<?php page_end(); ?>
