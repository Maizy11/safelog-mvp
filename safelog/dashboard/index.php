<?php
require_once __DIR__ . '/../includes/app.php';
$n = fn($sql) => (int)$pdo->query($sql)->fetchColumn();
$inProgress = $n("SELECT COUNT(*) FROM production_batch WHERE batch_status='In Progress'");
$logsTotal  = $n("SELECT COUNT(*) FROM ccp_log");
$logsFail   = $n("SELECT COUNT(*) FROM ccp_log WHERE status='Fail'");
$openNcr    = $n("SELECT COUNT(*) FROM ncr WHERE ncr_status <> 'Resolved'");
$certs      = $pdo->query("SELECT company_name, expiry_date, DATEDIFF(expiry_date, CURDATE()) AS days_left FROM supplier WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY) ORDER BY expiry_date")->fetchAll(PDO::FETCH_ASSOC);
$passRate   = $logsTotal ? round(($logsTotal - $logsFail) * 100 / $logsTotal) : 0;
$failed     = $pdo->query("SELECT cl.production_batch_id, cl.measurement_value, cl.recorded_time, cm.critical_limit, cm.ccp_name FROM ccp_log cl JOIN ccp_master cm ON cm.ccp_master_id=cl.ccp_master_id WHERE cl.status='Fail' ORDER BY cl.recorded_time DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
$ncrs       = $pdo->query("SELECT ncr_id, issue_description, severity_level FROM ncr WHERE ncr_status <> 'Resolved' ORDER BY created_date DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
$recent     = $pdo->query("SELECT cl.recorded_time, cl.production_batch_id, cl.measurement_value, cl.status, cm.ccp_name, u.full_name FROM ccp_log cl JOIN ccp_master cm ON cm.ccp_master_id=cl.ccp_master_id JOIN user u ON u.user_id=cl.staff_id ORDER BY cl.recorded_time DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
$missingAlerts = get_missing_entry_alerts($pdo);

$h = (int)date('G');
$hello = $h < 12 ? tr('good_morning') : ($h < 18 ? tr('good_afternoon') : tr('good_evening'));
$first = explode(' ', trim($_SESSION['full_name'] ?? ''))[0];
$attention = count($failed) + count($ncrs) + count($certs) + count($missingAlerts);

page_start(tr('dashboard'));
?>
<h2 class="greeting"><?= e($hello) ?>, <?= e($first) ?>
  <small><?= e(tr_date(time(), 'full')) ?> &middot; <?= $attention ? e(tr('items_need_attention', ['{n}' => $attention])) : e(tr('everything_within_limits')) ?></small></h2>

<div class="quick-actions">
  <a class="btn btn-primary" href="<?= BASE_URL ?>/production/ccp_logs.php"><i class="bi bi-thermometer-half"></i><?= e(tr('nav_log_ccp_reading')) ?></a>
  <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/templates/index.php"><i class="bi bi-card-checklist"></i><?= e(tr('nav_templates')) ?></a>
  <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/materials/index.php"><i class="bi bi-box-arrow-in-down"></i><?= e(tr('receive_materials_short')) ?></a>
  <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/traceability/index.php"><i class="bi bi-search"></i><?= e(tr('trace_a_lot')) ?></a>
  <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/reports/index.php"><i class="bi bi-file-earmark-text"></i><?= e(tr('audit_report')) ?></a>
</div>

<?php if ($missingAlerts): ?>
<div class="missing-alerts-card">
  <div class="panel-title mb-2"><i class="bi bi-bell-fill me-1 text-warning"></i><?= e(tr('missing_alerts_title')) ?> (<?= count($missingAlerts) ?>)</div>
  <?php foreach ($missingAlerts as $al): ?>
    <div class="missing-alert-row">
      <div><span class="dot <?= $al['level'] === 'danger' ? 'red' : ($al['level'] === 'warning' ? 'amber' : 'blue') ?>"></span><?= e($al['text']) ?></div>
      <a class="btn btn-sm btn-outline-primary" href="<?= e($al['url']) ?>"><?= e($al['cta']) ?></a>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><a class="kpi" href="<?= BASE_URL ?>/production/batches.php"><div class="label"><?= e(tr('batches_in_progress')) ?></div><div class="value"><?= $inProgress ?></div><div class="hint"><?= e(tr('open_to_link_lots')) ?></div></a></div>
  <div class="col-6 col-lg-3"><a class="kpi" href="<?= BASE_URL ?>/production/ccp_logs.php"><div class="label"><?= e(tr('ccp_readings')) ?></div><div class="value"><?= $logsTotal ?></div><div class="hint"><?= e(tr('pass_rate')) ?> <?= $passRate ?>%</div></a></div>
  <div class="col-6 col-lg-3"><a class="kpi <?= $logsFail ? 'danger' : 'ok' ?>" href="<?= BASE_URL ?>/production/ccp_logs.php"><div class="label"><?= e(tr('out_of_limit')) ?></div><div class="value"><?= $logsFail ?></div><div class="hint"><?= e($logsFail ? tr('check_corrective_action') : tr('none_recorded')) ?></div></a></div>
  <div class="col-6 col-lg-3"><a class="kpi <?= $openNcr ? 'warn' : 'ok' ?>" href="<?= BASE_URL ?>/ncr/index.php"><div class="label"><?= e(tr('open_ncr')) ?></div><div class="value"><?= $openNcr ?></div><div class="hint"><?= e(tr('non_conformance_reports')) ?></div></a></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8"><div class="dashboard-card h-100">
    <div class="panel-title"><?= e(tr('needs_attention')) ?></div>
    <?php if (!count($failed) && !count($ncrs) && !count($certs)): ?><div class="empty-state"><i class="bi bi-check-circle"></i><?= e(tr('nothing_needs_attention')) ?></div><?php endif; ?>
    <?php foreach ($failed as $f): ?>
      <a class="attention-item" href="<?= BASE_URL ?>/reports/index.php?batch=<?= urlencode($f['production_batch_id']) ?>"><span class="dot red"></span><div><strong><?= e($f['production_batch_id']) ?></strong> &middot; <?= e(tr_label($f['ccp_name'])) ?> <?= e(tr('read_label')) ?> <span class="mono"><?= e($f['measurement_value']) ?></span>, <?= e(tr('limit_label')) ?> <span class="mono"><?= e($f['critical_limit']) ?></span><small><?= e($f['recorded_time']) ?></small></div></a>
    <?php endforeach; ?>
    <?php foreach ($ncrs as $r): ?>
      <a class="attention-item" href="<?= BASE_URL ?>/ncr/index.php"><span class="dot amber"></span><div><strong><?= e($r['ncr_id']) ?></strong> <?= status_badge($r['severity_level']) ?> <?= e($r['issue_description']) ?></div></a>
    <?php endforeach; ?>
    <?php foreach ($certs as $c): $d = (int)$c['days_left']; ?>
      <a class="attention-item" href="<?= BASE_URL ?>/suppliers/index.php"><span class="dot blue"></span><div><strong><?= e($c['company_name']) ?></strong> <?= e($d < 0 ? tr('certificate_expired') : tr('certificate_expires_in_days', ['{n}' => $d])) ?><small><?= e($c['expiry_date']) ?></small></div></a>
    <?php endforeach; ?>
  </div></div>
  <div class="col-lg-4"><div class="dashboard-card h-100">
    <div class="panel-title"><?= e(tr('ccp_pass_rate')) ?></div>
    <div class="ring" style="--p:<?= $logsTotal ? $passRate : 0 ?>"><div><?= $logsTotal ? $passRate . '%' : '–' ?></div></div>
    <div class="ring-legend"><?= e(($logsTotal - $logsFail) . ' ' . tr('pass_lower') . ' · ' . $logsFail . ' ' . tr('fail_lower')) ?></div>
  </div></div>
</div>

<div class="dashboard-card">
  <div class="panel-title"><?= e(tr('latest_ccp_readings')) ?></div>
  <div class="table-responsive"><table class="table table-hover no-sortbar"><thead class="table-primary"><tr><th><?= e(tr('time')) ?></th><th><?= e(tr('batch')) ?></th><th><?= e(tr('ccp_col')) ?></th><th><?= e(tr('value')) ?></th><th><?= e(tr('result')) ?></th><th><?= e(tr('by')) ?></th></tr></thead><tbody>
  <?php foreach ($recent as $r): ?><tr><td><?= e($r['recorded_time']) ?></td><td class="id-cell"><a href="<?= BASE_URL ?>/reports/index.php?batch=<?= urlencode($r['production_batch_id']) ?>"><?= e($r['production_batch_id']) ?></a></td><td><?= e(tr_label($r['ccp_name'])) ?></td><td class="mono"><?= e($r['measurement_value']) ?></td><td><?= status_badge((string)$r['status']) ?></td><td><?= e($r['full_name']) ?></td></tr><?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="6" class="text-muted"><?= e(tr('no_activity')) ?></td></tr><?php endif; ?></tbody></table></div>
</div>
<?php page_end(); ?>
