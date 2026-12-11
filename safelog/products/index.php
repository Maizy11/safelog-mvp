<?php
require_once __DIR__ . '/../includes/app.php';
$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = tr('invalid_session');
    } else {
        $id = strtoupper(trim($_POST['product_id'] ?? ''));
        $name = trim($_POST['product_name'] ?? '');
        $type = trim($_POST['product_type'] ?? '');
        $desc = trim($_POST['product_description'] ?? '');
        $shelf = trim($_POST['shelf_life_days'] ?? '');
        if ($id === '' || $name === '' || $type === '' || ($shelf !== '' && (!ctype_digit($shelf) || (int)$shelf < 1))) {
            $error = tr('required');
        } else {
            try {
                $check = $pdo->prepare("SELECT COUNT(*) FROM product WHERE product_id = ?");
                $check->execute([$id]);
                if ($check->fetchColumn()) {
                    $error = tr('duplicate');
                } else {
                    $insert = $pdo->prepare("INSERT INTO product (product_id, product_name, product_type, product_description, shelf_life_days) VALUES (?, ?, ?, ?, ?)");
                    $insert->execute([$id, $name, $type, $desc !== '' ? $desc : null, $shelf !== '' ? (int)$shelf : 365]);
                    log_audit($pdo, 'product', 'CREATE', $id, null, ['name' => $name, 'type' => $type]);
                    $notice = tr('added');
                }
            } catch (PDOException $ex) {
                $error = tr('product_save_error');
            }
        }
    }
}
$search = trim($_GET['q'] ?? '');
$sql = "SELECT product_id, product_name, product_type, product_description, shelf_life_days FROM product";
$params = [];
if ($search !== '') {
    $sql .= " WHERE product_id LIKE ? OR product_name LIKE ? OR product_type LIKE ?";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY product_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content"><div class="page-content">
  <div class="topbar mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div><h2 class="fw-bold mb-1"><?= e(tr('product_management')) ?></h2><p class="text-muted mb-0"><?= e(tr('product_intro')) ?></p></div>
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#addProductForm"><i class="bi bi-plus-lg me-1"></i><?= e(tr('add_product')) ?></button>
  </div>
  <?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <div class="dashboard-card mb-4 collapse" id="addProductForm">
    <h5 class="mb-3"><?= e(tr('add_product')) ?></h5>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label"><?= e(tr('product_id')) ?> *</label><input class="form-control" name="product_id" maxlength="20" required></div>
        <div class="col-md-4"><label class="form-label"><?= e(tr('product_name')) ?> *</label><input class="form-control" name="product_name" maxlength="100" required></div>
        <div class="col-md-4"><label class="form-label"><?= e(tr('product_type')) ?> *</label><input class="form-control" name="product_type" maxlength="50" required placeholder="<?= e(tr('product_type_placeholder')) ?>"></div>
        <div class="col-md-4"><label class="form-label"><?= e(tr('shelf_life')) ?></label><input class="form-control" type="number" name="shelf_life_days" min="1" placeholder="365"></div>
        <div class="col-md-8"><label class="form-label"><?= e(tr('description')) ?></label><textarea class="form-control" name="product_description" rows="2"></textarea></div>
      </div>
      <div class="mt-3 d-flex gap-2"><button class="btn btn-primary" type="submit"><?= e(tr('save')) ?></button><button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#addProductForm"><?= e(tr('cancel')) ?></button></div>
    </form>
  </div>
  <div class="dashboard-card">
    <form method="get" class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="<?= e(tr('search')) ?>"></div><div class="col-auto"><button class="btn btn-outline-primary"><?= e(tr('search_btn')) ?></button></div></form>
    <div class="table-responsive"><table class="table table-hover align-middle">
      <thead class="table-primary"><tr><th><?= e(tr('product_id')) ?></th><th><?= e(tr('product_name')) ?></th><th><?= e(tr('product_type')) ?></th><th><?= e(tr('description')) ?></th><th><?= e(tr('shelf_life')) ?></th></tr></thead>
      <tbody><?php if (!$products): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(tr('no_products')) ?></td></tr><?php else: foreach ($products as $p): ?><tr><td><?= e($p['product_id']) ?></td><td class="fw-semibold"><?= e($p['product_name']) ?></td><td><?= e($p['product_type']) ?></td><td><?= e($p['product_description']) ?></td><td><?= e($p['shelf_life_days']) ?></td></tr><?php endforeach; endif; ?></tbody>
    </table></div>
  </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
