<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/language.php';

// Demo accounts - must exist in the `user` table (test accounts only).
$demoAccounts = [
    ['key' => 'qa',         'role' => tr('role_qa_qc_manager'),    'icon' => 'bi-clipboard2-check',    'email' => 'qa.demo@safelog.test',    'password' => 'Demo@1234'],
    ['key' => 'production', 'role' => tr('role_production_staff'), 'icon' => 'bi-gear-wide-connected', 'email' => 'prod.demo@safelog.test',  'password' => 'Demo@1234'],
    ['key' => 'auditor',    'role' => tr('role_auditor'),          'icon' => 'bi-search',              'email' => 'audit.demo@safelog.test', 'password' => 'Demo@1234'],
];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>SafeLog</title>
<link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=8">
</head>
<body>
<div class="auth">
  <section class="auth-side">
    <div class="auth-brand">
      <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="SafeLog">
      <span><?= htmlspecialchars(tr('login_tagline')) ?></span>
      <p><?= htmlspecialchars(tr('login_intro')) ?></p>
    </div>
  </section>
  <main class="auth-main">
    <div class="login-card">
      <img src="<?= BASE_URL ?>/assets/images/logo-128.png" alt="SafeLog" width="64" height="64" class="mobile-login-logo mb-3 rounded-circle">
      <div class="d-flex justify-content-end mb-3">
        <select class="form-select form-select-sm" style="max-width:170px" aria-label="<?= htmlspecialchars(tr('language')) ?>" onchange="if(this.value) window.location.href=this.value">
          <option value="<?= htmlspecialchars(lang_url('en', BASE_URL . '/login.php')) ?>" <?= $currentLang==='en'?'selected':'' ?>>English</option>
          <option value="<?= htmlspecialchars(lang_url('ms', BASE_URL . '/login.php')) ?>" <?= $currentLang==='ms'?'selected':'' ?>>Bahasa Melayu</option>
          <option value="<?= htmlspecialchars(lang_url('zh', BASE_URL . '/login.php')) ?>" <?= $currentLang==='zh'?'selected':'' ?>>中文</option>
        </select>
      </div>
      <h2><?= htmlspecialchars(tr('welcome_back')) ?></h2>
      <p class="text-muted mb-4"><?= htmlspecialchars(tr('sign_in_account')) ?></p>
      <?php if (isset($_GET['error'])): ?><div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div><?php endif; ?>
      <form action="<?= BASE_URL ?>/auth/login_process.php" method="POST">
        <div class="mb-3">
          <div class="input-icon"><i class="bi bi-person"></i>
            <input type="text" class="form-control" id="email" name="email" placeholder="<?= htmlspecialchars(tr('username')) ?>" aria-label="<?= htmlspecialchars(tr('username')) ?>" autocomplete="username" required autofocus></div></div>
        <div class="mb-3">
          <div class="input-icon pw-wrap"><i class="bi bi-shield-lock"></i>
            <input type="password" class="form-control" id="password" name="password" placeholder="<?= htmlspecialchars(tr('password')) ?>" aria-label="<?= htmlspecialchars(tr('password')) ?>" autocomplete="current-password" required>
            <button type="button" data-toggle-pw="password" aria-label="<?= htmlspecialchars(tr('show_password')) ?>"><i class="bi bi-eye"></i></button></div></div>
        <div class="d-flex align-items-center mb-4 small">
          <label class="form-check-label d-flex align-items-center gap-2 mb-0"><input class="form-check-input mt-0" type="checkbox" name="remember" checked> <?= htmlspecialchars(tr('remember_me')) ?></label>
        </div>
        <button class="btn btn-primary w-100 py-2 btn-login" type="submit"><?= htmlspecialchars(tr('login')) ?></button>
      </form>
      <section class="demo-box" aria-labelledby="demoTitle">
        <div class="demo-head">
          <h3 id="demoTitle"><?= htmlspecialchars(tr('try_demo')) ?></h3>
          <p><?= htmlspecialchars(tr('try_demo_desc')) ?></p>
        </div>
        <ul class="demo-list">
          <?php foreach ($demoAccounts as $d): ?>
          <li class="demo-row">
            <button type="button" class="demo-item"
                    data-demo-key="<?= htmlspecialchars($d['key']) ?>"
                    data-demo-email="<?= htmlspecialchars($d['email']) ?>"
                    data-demo-password="<?= htmlspecialchars($d['password']) ?>">
              <i class="bi <?= htmlspecialchars($d['icon']) ?>"></i>
              <span class="demo-role"><?= htmlspecialchars($d['role']) ?>
                <small class="mono"><?= htmlspecialchars($d['email']) ?></small></span>
              <span class="demo-use"><?= htmlspecialchars(tr('use_btn')) ?></span>
            </button>
            <a class="demo-peek" href="<?= BASE_URL ?>/user_manual.php?role=<?= htmlspecialchars($d['key']) ?>"
               title="<?= htmlspecialchars(tr('open_role_manual')) ?>"
               aria-label="<?= htmlspecialchars(tr('user_manual')) ?>"><i class="bi bi-info-circle"></i></a>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <p class="text-muted small text-center mt-4 mb-0">&copy; <?= date('Y') ?> SafeLog. <?= htmlspecialchars(tr('all_rights_reserved')) ?></p>
    </div>
  </main>
</div>
<script>
window.SAFELOG_I18N = <?= json_encode([
    'close' => tr('close'),
    'filter_table' => tr('filter_table'),
    'rows' => tr('rows'),
    'ccp_live_pass' => tr('ccp_live_pass'),
    'ccp_live_fail' => tr('ccp_live_fail'),
    'saving' => tr('saving'),
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= BASE_URL ?>/assets/js/script.js?v=5"></script>
<script>
document.querySelectorAll('[data-demo-email]').forEach(function (b) {
  b.addEventListener('click', function () {
    document.getElementById('email').value = b.dataset.demoEmail;
    document.getElementById('password').value = b.dataset.demoPassword;
    document.querySelectorAll('.demo-item').forEach(function (x) { x.classList.remove('active'); });
    b.classList.add('active');
    document.querySelector('.login-card form button[type=submit]').focus();
  });
});
var want = new URLSearchParams(location.search).get('demo');
if (want) { var pick = document.querySelector('[data-demo-key="' + want + '"]'); if (pick) pick.click(); }
</script>
</body>
</html>
