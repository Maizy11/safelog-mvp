<?php
$__cur = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$__missingCount = (isset($pdo) && function_exists('get_missing_entry_alerts')) ? count(get_missing_entry_alerts($pdo)) : 0;
$__canTrail = function_exists('can') && can(['ROLE001', 'ROLE003', 'ROLE004', 'ROLE005', 'ROLE006']);
$__nav = [
  [null, [
    ['dashboard/index.php', 'bi-grid-1x2', tr('dashboard'), $__missingCount],
  ]],
  [tr('nav_daily_work'), [
    ['production/ccp_logs.php', 'bi-thermometer-half', tr('nav_log_ccp_reading'), 0],
    ['materials/index.php',    'bi-box-arrow-in-down', tr('nav_receive_materials'), 0],
    ['production/batches.php', 'bi-diagram-3',         tr('nav_batches'), 0],
    ['suppliers/index.php',    'bi-truck',             tr('suppliers'), 0],
  ]],
  [tr('nav_quality_audit'), array_values(array_filter([
    ['templates/index.php',    'bi-card-checklist',    tr('nav_templates'), 0],
    ['traceability/index.php', 'bi-search',            tr('nav_traceability'), 0],
    ['audits/index.php',       'bi-clipboard-check',   tr('audit'), 0],
    ['ncr/index.php',          'bi-exclamation-diamond', tr('ncr'), 0],
    ['reports/index.php',      'bi-file-earmark-text', tr('reports'), 0],
    $__canTrail ? ['audit_trail/index.php', 'bi-shield-lock', tr('nav_audit_trail'), 0] : null,
  ]))],
  [tr('nav_setup'), [
    ['products/index.php',     'bi-box-seam',          tr('products'), 0],
    ['users/index.php',        'bi-people',            tr('users'), 0],
  ]],
];
?>
<div class="mobile-bar">
  <button id="mobileMenuBtn" class="mobile-menu-btn" type="button" aria-label="<?= htmlspecialchars(tr('menu')) ?>"><i class="bi bi-list"></i></button>
  <img src="<?= BASE_URL ?>/assets/images/logo-128.png" alt="" class="mobile-logo-img">
  <span class="mobile-logo">SafeLog</span>
</div>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<aside id="sidebar" class="sidebar">
  <div class="sidebar-header">
    <img src="<?= BASE_URL ?>/assets/images/logo-128.png" alt="SafeLog" class="brand-img">
    <div class="brand-text"><strong>SafeLog</strong><small><?= htmlspecialchars(tr('fssc_records')) ?></small></div>
    <button id="toggleSidebar" class="toggle-btn" type="button" aria-label="<?= htmlspecialchars(tr('collapse_menu')) ?>"><i class="bi bi-layout-sidebar-inset"></i></button>
  </div>
  <nav class="sidebar-menu">
    <?php foreach ($__nav as [$__label, $__items]): ?>
      <?php if ($__label): ?><div class="nav-label"><?= htmlspecialchars($__label) ?></div><?php endif; ?>
      <?php foreach ($__items as [$__path, $__icon, $__text, $__badge]): ?>
        <a href="<?= BASE_URL ?>/<?= $__path ?>" class="<?= substr($__cur, -strlen($__path)) === $__path ? 'active' : '' ?>" title="<?= htmlspecialchars($__text) ?>">
          <i class="bi <?= $__icon ?>"></i><span><?= htmlspecialchars($__text) ?></span><?php if ($__badge > 0): ?><em class="nav-alert-badge"><?= (int)$__badge ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="sl-net-bar">
      <span id="slNetBadge" class="sl-net-pill online"><span class="sl-net-dot"></span><span><?= htmlspecialchars(tr('offline_status_online')) ?></span></span>
      <span id="slQueueCount" class="sl-queue-pill" style="display:none"></span>
      <button type="button" id="slSyncBtn" class="sl-sync-btn" style="display:none"><?= htmlspecialchars(tr('offline_sync_now')) ?></button>
    </div>
    <div class="user-box">
      <div class="avatar"><?php preg_match('/./u', (string)($_SESSION['full_name'] ?? '?'), $__m); echo htmlspecialchars(strtoupper($__m[0] ?? '?')); ?></div>
      <div class="user-meta"><div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></div>
        <select id="sidebarLanguage" class="lang-select" aria-label="<?= htmlspecialchars(tr('language')) ?>" onchange="if(this.value) window.location.href=this.value">
          <option value="<?= htmlspecialchars(lang_url('en')) ?>" <?= $currentLang==='en'?'selected':'' ?>>English</option>
          <option value="<?= htmlspecialchars(lang_url('ms')) ?>" <?= $currentLang==='ms'?'selected':'' ?>>Bahasa Melayu</option>
          <option value="<?= htmlspecialchars(lang_url('zh')) ?>" <?= $currentLang==='zh'?'selected':'' ?>>中文</option>
        </select></div>
    </div>
    <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-link"><i class="bi bi-box-arrow-right"></i><span><?= htmlspecialchars(tr('logout')) ?></span></a>
  </div>
</aside>
