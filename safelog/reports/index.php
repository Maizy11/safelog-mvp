<?php
require_once __DIR__ . '/../includes/app.php';
$batchId = trim($_GET['batch'] ?? '');
$all = $pdo->query("SELECT pb.production_batch_id, p.product_name, pb.production_date FROM production_batch pb JOIN product p ON p.product_id=pb.product_id ORDER BY pb.production_date DESC, pb.production_batch_id")->fetchAll(PDO::FETCH_ASSOC);
$b = null;
if ($batchId !== '') {
    $st = $pdo->prepare("SELECT pb.*, p.product_name, p.product_type, u.full_name FROM production_batch pb JOIN product p ON p.product_id=pb.product_id JOIN user u ON u.user_id=pb.staff_id WHERE pb.production_batch_id=?");
    $st->execute([$batchId]); $b = $st->fetch(PDO::FETCH_ASSOC);
    if ($b) {
        $st = $pdo->prepare("SELECT rm.lot_number, rm.material_name, rm.delivery_date, s.company_name, s.certification_reference_number, s.expiry_date, bm.quantity_used FROM batch_material bm JOIN raw_material rm ON rm.material_id=bm.material_id JOIN supplier s ON s.supplier_id=rm.supplier_id WHERE bm.production_batch_id=? ORDER BY rm.lot_number");
        $st->execute([$batchId]); $mats = $st->fetchAll(PDO::FETCH_ASSOC);
        $st = $pdo->prepare("SELECT cl.*, cm.ccp_name, cm.critical_limit, u.full_name FROM ccp_log cl JOIN ccp_master cm ON cm.ccp_master_id=cl.ccp_master_id JOIN user u ON u.user_id=cl.staff_id WHERE cl.production_batch_id=? ORDER BY cl.recorded_time");
        $st->execute([$batchId]); $logs = $st->fetchAll(PDO::FETCH_ASSOC);
        $st = $pdo->prepare("SELECT a.audit_id, a.audit_type, a.audit_date, a.audit_status, n.ncr_id, n.issue_description, n.severity_level, n.ncr_status FROM audit a LEFT JOIN ncr n ON n.audit_id=a.audit_id WHERE a.production_batch_id=? ORDER BY a.audit_date");
        $st->execute([$batchId]); $audits = $st->fetchAll(PDO::FETCH_ASSOC);

        $total = count($logs);
        $fails = count(array_filter($logs, fn($l) => $l['status'] === 'Fail'));
        $passes = $total - $fails;
        $badCerts = count(array_filter($mats, fn($m) => $m['expiry_date'] < $b['production_date']));
        $openNcr = count(array_filter($audits, fn($a) => $a['ncr_id'] && $a['ncr_status'] !== 'Resolved'));

        if ($fails > 0 || $badCerts > 0) {
            $vClass = 'bad'; $vText = tr('verdict_non_compliant');
            $why = [];
            if ($fails) $why[] = tr('verdict_why_fails', ['{fails}' => $fails, '{total}' => $total]);
            if ($badCerts) $why[] = tr('verdict_why_bad_certs', ['{badCerts}' => $badCerts]);
            $vWhy = implode(' ', $why);
        } elseif ($total === 0 || !$mats) {
            $vClass = 'pending'; $vText = tr('verdict_incomplete');
            $vWhy = $total === 0 ? tr('verdict_why_no_ccp') : tr('verdict_why_no_mats');
        } elseif ($openNcr > 0) {
            $vClass = 'pending'; $vText = tr('verdict_open_findings');
            $vWhy = tr('verdict_why_open_ncr', ['{openNcr}' => $openNcr]);
        } else {
            $vClass = 'ok'; $vText = tr('verdict_compliant');
            $vWhy = tr('verdict_why_compliant', ['{total}' => $total]);
        }
        $reportNo = 'BCR-' . $b['production_batch_id'] . '-' . date('Ymd');
    }
}
$act = $b ? '<button class="btn btn-primary no-print" onclick="window.print()"><i class="bi bi-printer me-1"></i>' . e(tr('print_save_pdf')) . '</button>' : '';
page_start(tr('compliance_report'), tr('reports_intro'), $act);
?>
<div class="dashboard-card mb-4 no-print"><form class="row g-2 align-items-end" method="get">
  <div class="col-md-7"><label class="form-label"><?= e(tr('production_batch')) ?></label>
  <select class="form-select" name="batch" onchange="this.form.submit()"><option value=""><?= e(tr('select_a_batch')) ?></option>
  <?php foreach ($all as $a): ?><option value="<?= e($a['production_batch_id']) ?>" <?= $a['production_batch_id'] === $batchId ? 'selected' : '' ?>><?= e($a['production_batch_id']) ?> &mdash; <?= e($a['product_name']) ?> (<?= e($a['production_date']) ?>)</option><?php endforeach; ?></select></div>
</form></div>
<?php if ($batchId !== '' && !$b): ?><div class="alert alert-warning"><?= e(tr('batch_not_found')) ?></div><?php endif; ?>
<?php if (!$b && $batchId === ''): ?><div class="dashboard-card empty-state no-print"><i class="bi bi-file-earmark-text" style="color:var(--blue)"></i><?= e(tr('select_batch_to_generate')) ?></div><?php endif; ?>

<?php if ($b): ?>
<article class="report-sheet">
  <header class="rpt-head">
    <div class="rpt-brand"><img src="<?= BASE_URL ?>/assets/images/logo-128.png" alt="SafeLog">
      <div><strong>SAFELOG</strong><span><?= e(tr('digital_fssc_system')) ?></span></div></div>
    <table class="rpt-meta">
      <tr><td><?= e(tr('report_no')) ?></td><td><?= e($reportNo) ?></td></tr>
      <tr><td><?= e(tr('date_issued')) ?></td><td><?= e(tr_date(time(), 'datetime')) ?></td></tr>
      <tr><td><?= e(tr('prepared_by')) ?></td><td><?= e($_SESSION['full_name']) ?></td></tr>
      <tr><td><?= e(tr('classification')) ?></td><td><?= e(tr('confidential')) ?></td></tr>
    </table>
  </header>

  <div class="rpt-title"><h3><?= e(tr('batch_compliance_report')) ?></h3>
    <p><?= e(tr('report_subtitle')) ?></p></div>

  <div class="verdict <?= $vClass ?>"><div class="stamp"><?= e($vText) ?></div><div class="why"><?= e($vWhy) ?></div></div>

  <section class="rpt-section"><h4>1. <?= e(tr('rpt_sec1')) ?></h4>
    <dl class="rpt-grid mb-0">
      <div><dt><?= e(tr('batch_id')) ?></dt><dd class="mono"><?= e($b['production_batch_id']) ?></dd></div>
      <div><dt><?= e(tr('product')) ?></dt><dd><?= e($b['product_name']) ?></dd></div>
      <div><dt><?= e(tr('production_date')) ?></dt><dd><?= e($b['production_date']) ?></dd></div>
      <div><dt><?= e(tr('product_type')) ?></dt><dd><?= e($b['product_type']) ?></dd></div>
      <div><dt><?= e(tr('batch_status')) ?></dt><dd><?= e(tr_label($b['batch_status'])) ?></dd></div>
      <div><dt><?= e(tr('recorded_by')) ?></dt><dd><?= e($b['full_name']) ?></dd></div>
    </dl></section>

  <section class="rpt-section"><h4>2. <?= e(tr('rpt_sec2')) ?></h4>
    <table class="rpt-table"><thead><tr><th>#</th><th><?= e(tr('lot_no')) ?></th><th><?= e(tr('material')) ?></th><th><?= e(tr('supplier')) ?></th><th><?= e(tr('certificate_ref')) ?></th><th><?= e(tr('valid_on_prod_date')) ?></th><th class="num"><?= e(tr('quantity_used')) ?></th></tr></thead><tbody>
    <?php foreach ($mats as $i => $m): $ok = $m['expiry_date'] >= $b['production_date']; ?>
      <tr><td><?= $i + 1 ?></td><td class="mono"><?= e($m['lot_number']) ?></td><td><?= e($m['material_name']) ?></td><td><?= e($m['company_name']) ?></td><td class="mono"><?= e($m['certification_reference_number']) ?><br><small><?= e(tr('exp_short')) ?> <?= e($m['expiry_date']) ?></small></td><td><span class="res <?= $ok ? 'pass' : 'fail' ?>"><?= $ok ? e(tr('yes')) : e(tr('no')) ?></span></td><td class="num"><?= e($m['quantity_used']) ?></td></tr>
    <?php endforeach; if (!$mats): ?><tr><td colspan="7"><?= e(tr('no_lots_linked')) ?></td></tr><?php endif; ?></tbody></table></section>

  <section class="rpt-section"><h4>3. <?= e(tr('rpt_sec3')) ?></h4>
    <table class="rpt-table"><thead><tr><th>#</th><th><?= e(tr('date_time')) ?></th><th><?= e(tr('checkpoint')) ?></th><th class="num"><?= e(tr('critical_limit')) ?></th><th class="num"><?= e(tr('measured')) ?></th><th><?= e(tr('result')) ?></th><th><?= e(tr('recorded_by')) ?></th></tr></thead><tbody>
    <?php foreach ($logs as $i => $l): ?>
      <tr><td><?= $i + 1 ?></td><td class="mono"><?= e($l['recorded_time']) ?></td><td><?= e(tr_label($l['ccp_name'])) ?></td><td class="num">&ge; <?= e($l['critical_limit']) ?></td><td class="num"><?= e($l['measurement_value']) ?></td><td><span class="res <?= $l['status'] === 'Pass' ? 'pass' : 'fail' ?>"><?= $l['status'] === 'Pass' ? e(tr('pass_upper')) : e(tr('fail_upper')) ?></span></td><td><?= e($l['full_name']) ?></td></tr>
    <?php endforeach; if (!$logs): ?><tr><td colspan="7"><?= e(tr('no_ccp_recorded')) ?></td></tr><?php endif; ?></tbody></table>
    <p class="rpt-note"><?= e(tr('rpt_ccp_summary', ['{total}' => $total, '{passes}' => $passes, '{fails}' => $fails])) ?></p></section>

  <section class="rpt-section"><h4>4. <?= e(tr('rpt_sec4')) ?></h4>
    <table class="rpt-table"><thead><tr><th><?= e(tr('audit')) ?></th><th><?= e(tr('type')) ?></th><th><?= e(tr('date')) ?></th><th><?= e(tr('ncr')) ?></th><th><?= e(tr('severity')) ?></th><th><?= e(tr('status')) ?></th></tr></thead><tbody>
    <?php foreach ($audits as $a): ?>
      <tr><td class="mono"><?= e($a['audit_id']) ?></td><td><?= e(tr_label($a['audit_type'])) ?></td><td><?= e($a['audit_date']) ?></td><td><?= $a['ncr_id'] ? e($a['ncr_id'] . ' - ' . $a['issue_description']) : '&mdash;' ?></td><td><?= $a['severity_level'] ? e(tr_label($a['severity_level'])) : '&mdash;' ?></td><td><?= e(tr_label($a['ncr_status'] ?: $a['audit_status'])) ?></td></tr>
    <?php endforeach; if (!$audits): ?><tr><td colspan="6"><?= e(tr('no_audits_recorded')) ?></td></tr><?php endif; ?></tbody></table></section>

  <section class="rpt-section"><h4>5. <?= e(tr('rpt_sec5')) ?></h4>
    <p class="mb-2"><?= e(tr('rpt_conclusion_prefix')) ?> <strong><?= e($vText) ?></strong>. <?= e($vWhy) ?></p>
    <div class="remarks"><?= e(tr('additional_remarks')) ?></div></section>

  <section class="rpt-section"><h4>6. <?= e(tr('rpt_sec6')) ?></h4>
    <div class="sign-grid">
      <div class="sign-box"><div class="role"><?= e(tr('prepared_by')) ?></div><div class="line"></div><div class="who"><?= e($_SESSION['full_name']) ?></div><div class="dt"><?= e(tr('date_label')) ?> <?= e(tr_date(time(), 'short')) ?></div></div>
      <div class="sign-box"><div class="role"><?= e(tr('reviewed_by_qa')) ?></div><div class="line"></div><div class="who"><?= e(tr('name_label')) ?> ____________________</div><div class="dt"><?= e(tr('date_label')) ?> ____________</div></div>
      <div class="sign-box"><div class="role"><?= e(tr('approved_by_mgmt')) ?></div><div class="line"></div><div class="who"><?= e(tr('name_label')) ?> ____________________</div><div class="dt"><?= e(tr('date_label')) ?> ____________</div></div>
    </div></section>

  <footer class="rpt-foot"><span>SafeLog &middot; <?= e($reportNo) ?></span><span><?= e(tr('rpt_footer_note')) ?></span></footer>
</article>
<?php endif; ?>
<?php page_end(); ?>
