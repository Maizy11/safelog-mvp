<?php
// Immutable Audit Trail - strictly read-only chronological log.
require_once __DIR__ . '/../includes/app.php';
if (!can(['ROLE001', 'ROLE003', 'ROLE004', 'ROLE005', 'ROLE006'])) {
    redirect('/dashboard/index.php');
}

$mod = trim($_GET['module'] ?? '');
$q = trim($_GET['q'] ?? '');
$modules = ['ccp_log', 'batch', 'material', 'supplier', 'audit', 'ncr', 'product', 'user', 'template'];

$rows = [];
try {
    $sql = "SELECT * FROM audit_trail WHERE 1=1";
    $params = [];
    if ($mod !== '' && in_array($mod, $modules, true)) {
        $sql .= " AND module = ?";
        $params[] = $mod;
    }
    if ($q !== '') {
        $sql .= " AND (user_name LIKE ? OR record_id LIKE ? OR old_value LIKE ? OR new_value LIKE ?)";
        $like = '%' . $q . '%';
        $params = array_merge($params, [$like, $like, $like, $like]);
    }
    $sql .= " ORDER BY event_time DESC LIMIT 200";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {}

function trail_action_badge($act) {
    $map = [
        'CREATE' => 'success',
        'UPDATE' => 'primary',
        'STATUS_CHANGE' => 'warning',
        'DELETE' => 'danger',
        'UNLOCK' => 'info',
        'OFFLINE_SYNC' => 'info',
    ];
    $c = $map[$act] ?? 'secondary';
    $txt = in_array($c, ['warning', 'info'], true) ? ' text-dark' : '';
    return '<span class="badge bg-' . $c . $txt . '">' . e(tr_label($act)) . '</span>';
}

page_start(tr('audit_trail_title'), tr('audit_trail_intro'));
?>
<div class="alert alert-info mb-4"><i class="bi bi-shield-lock me-2"></i><?= e(tr('audit_trail_immutable_notice')) ?></div>

<div class="dashboard-card mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label"><?= e(tr('trail_module')) ?></label>
      <select name="module" class="form-select">
        <option value=""><?= e(tr('trail_all_modules')) ?></option>
        <?php foreach ($modules as $m): ?>
          <option value="<?= e($m) ?>" <?= $m === $mod ? 'selected' : '' ?>><?= e(tr_label($m)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label"><?= e(tr('search_btn')) ?></label>
      <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e(tr('trail_search_placeholder')) ?>">
    </div>
    <div class="col-md-2">
      <button class="btn btn-primary w-100"><?= e(tr('trail_filter_btn')) ?></button>
    </div>
  </form>
</div>

<div class="dashboard-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead class="table-primary">
        <tr>
          <th><?= e(tr('trail_time')) ?></th>
          <th><?= e(tr('trail_user')) ?></th>
          <th><?= e(tr('trail_module')) ?></th>
          <th><?= e(tr('trail_action')) ?></th>
          <th><?= e(tr('trail_record')) ?></th>
          <th><?= e(tr('trail_changes')) ?></th>
          <th><?= e(tr('trail_ip')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="mono text-nowrap"><?= e($r['event_time']) ?></td>
            <td><strong><?= e($r['user_name']) ?></strong><br><small class="text-muted"><?= e(tr_label($r['user_role'])) ?></small></td>
            <td><?= e(tr_label($r['module'])) ?></td>
            <td><?= trail_action_badge($r['action']) ?></td>
            <td class="id-cell"><?= e($r['record_id']) ?></td>
            <td class="small">
              <?php if (!empty($r['old_value'])): ?>
                <div class="trail-old"><span class="text-muted">&minus;</span> <?= e($r['old_value']) ?></div>
              <?php endif; ?>
              <?php if (!empty($r['new_value'])): ?>
                <div class="trail-new"><span class="text-success">+</span> <?= e($r['new_value']) ?></div>
              <?php endif; ?>
            </td>
            <td class="mono small text-muted"><?= e($r['ip_address']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="7" class="text-center text-muted py-4"><?= e(tr('trail_no_records')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_end(); ?>
