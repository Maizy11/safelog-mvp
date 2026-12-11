<?php
// User management - ADMIN ONLY: add, edit, unlock, deactivate and delete users.
require_once __DIR__ . '/../includes/app.php';
if (($_SESSION['role_id'] ?? '') !== 'ROLE001') { redirect('/dashboard/index.php'); }

$me = $_SESSION['user_id'];
$demoAccounts = ['USR003', 'USR004', 'USR005'];   // used by the one-click demo login: protected

$roles = $pdo->query("SELECT role_id, role_name FROM role WHERE is_active = 1 ORDER BY role_id")->fetchAll(PDO::FETCH_KEY_PAIR);

// true if changing/removing $id would leave the system with no active Admin
function leaves_no_admin(PDO $pdo, $id) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM user WHERE role_id='ROLE001' AND account_status='Active' AND user_id <> ?");
    $st->execute([$id]);
    return (int)$st->fetchColumn() === 0;
}
function clean_email($v) { return strtolower(trim((string)$v)); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $name = trim($_POST['full_name'] ?? ''); $email = clean_email($_POST['email'] ?? '');
            $role = $_POST['role_id'] ?? ''; $pw = (string)($_POST['password'] ?? ''); $status = $_POST['account_status'] ?? 'Active';
            if ($name === '' || strlen($name) > 100) throw new RuntimeException(tr('err_full_name_len'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) throw new RuntimeException(tr('err_valid_email'));
            if (!isset($roles[$role])) throw new RuntimeException(tr('err_choose_role'));
            if (strlen($pw) < 8) throw new RuntimeException(tr('err_password_min'));
            if (!in_array($status, ['Active', 'Inactive'], true)) $status = 'Active';
            $d = $pdo->prepare("SELECT COUNT(*) FROM user WHERE LOWER(email) = ?"); $d->execute([$email]);
            if ($d->fetchColumn()) throw new RuntimeException(tr('err_email_used'));
            $max = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(user_id,4) AS UNSIGNED)),0) FROM user WHERE user_id REGEXP '^USR[0-9]+$'")->fetchColumn();
            $id = 'USR' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO user (user_id, role_id, full_name, password_encrypted, email, account_status, failed_login_attempts) VALUES (?,?,?,?,?,?,0)")
                ->execute([$id, $role, $name, hash('sha256', $pw), $email, $status]);
            log_audit($pdo, 'user', 'CREATE', $id, null, ['full_name' => $name, 'email' => $email, 'role_id' => $role, 'status' => $status]);
            flash('success', tr('user_added_msg', ['{id}' => $id]));

        } elseif ($action === 'edit') {
            $id = $_POST['user_id'] ?? '';
            $st = $pdo->prepare("SELECT * FROM user WHERE user_id = ?"); $st->execute([$id]); $u = $st->fetch(PDO::FETCH_ASSOC);
            if (!$u) throw new RuntimeException(tr('user_not_found'));
            $name = trim($_POST['full_name'] ?? ''); $email = clean_email($_POST['email'] ?? '');
            $role = $_POST['role_id'] ?? ''; $status = $_POST['account_status'] ?? ''; $pw = (string)($_POST['password'] ?? '');
            if ($name === '' || strlen($name) > 100) throw new RuntimeException(tr('err_full_name_len'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) throw new RuntimeException(tr('err_valid_email'));
            if (!isset($roles[$role])) throw new RuntimeException(tr('err_choose_role'));
            if (!in_array($status, ['Active', 'Inactive', 'Locked'], true)) throw new RuntimeException(tr('invalid_status'));
            if ($pw !== '' && strlen($pw) < 8) throw new RuntimeException(tr('err_new_password_min'));
            if ($id === $me && ($role !== 'ROLE001' || $status !== 'Active')) throw new RuntimeException(tr('err_self_deactivate'));
            if (in_array($id, $demoAccounts, true) && ($role !== $u['role_id'] || $status !== 'Active')) throw new RuntimeException(tr('err_demo_protected'));
            if ($u['role_id'] === 'ROLE001' && $u['account_status'] === 'Active' && ($role !== 'ROLE001' || $status !== 'Active') && leaves_no_admin($pdo, $id))
                throw new RuntimeException(tr('err_last_admin'));
            $d = $pdo->prepare("SELECT COUNT(*) FROM user WHERE LOWER(email) = ? AND user_id <> ?"); $d->execute([$email, $id]);
            if ($d->fetchColumn()) throw new RuntimeException(tr('err_email_used'));
            $sql = "UPDATE user SET full_name=?, email=?, role_id=?, account_status=?" . ($status === 'Active' ? ", failed_login_attempts=0" : "") . ($pw !== '' ? ", password_encrypted=?" : "") . " WHERE user_id=?";
            $params = [$name, $email, $role, $status]; if ($pw !== '') $params[] = hash('sha256', $pw); $params[] = $id;
            $pdo->prepare($sql)->execute($params);
            log_audit($pdo, 'user', 'UPDATE', $id,
                ['full_name' => $u['full_name'], 'email' => $u['email'], 'role_id' => $u['role_id'], 'status' => $u['account_status']],
                ['full_name' => $name, 'email' => $email, 'role_id' => $role, 'status' => $status, 'password_changed' => ($pw !== '')]);
            flash('success', tr('user_updated_msg') . ($pw !== '' ? ' ' . tr('password_changed_msg') : ''));

        } elseif ($action === 'unlock') {
            $uid = $_POST['user_id'] ?? '';
            $pdo->prepare("UPDATE user SET account_status='Active', failed_login_attempts=0 WHERE user_id=? AND account_status='Locked'")->execute([$uid]);
            log_audit($pdo, 'user', 'UNLOCK', $uid, ['account_status' => 'Locked'], ['account_status' => 'Active']);
            flash('success', tr('account_unlocked_msg'));

        } elseif ($action === 'delete') {
            $id = $_POST['user_id'] ?? '';
            $st = $pdo->prepare("SELECT * FROM user WHERE user_id = ?"); $st->execute([$id]); $u = $st->fetch(PDO::FETCH_ASSOC);
            if (!$u) throw new RuntimeException(tr('user_not_found'));
            if ($id === $me) throw new RuntimeException(tr('err_self_delete'));
            if (in_array($id, $demoAccounts, true)) throw new RuntimeException(tr('err_demo_delete'));
            if ($u['role_id'] === 'ROLE001' && $u['account_status'] === 'Active' && leaves_no_admin($pdo, $id)) throw new RuntimeException(tr('err_last_admin'));
            try {
                $pdo->prepare("DELETE FROM user WHERE user_id = ?")->execute([$id]);
                log_audit($pdo, 'user', 'DELETE', $id, ['full_name' => $u['full_name'], 'email' => $u['email'], 'role_id' => $u['role_id']], null);
                flash('success', tr('user_deleted_msg'));
            } catch (PDOException $ex) {
                // the user already has batches / CCP logs / audits: keep the history, deactivate instead
                throw new RuntimeException(tr('err_user_has_records'));
            }
        }
    } catch (Throwable $ex) {
        flash('error', $ex instanceof PDOException ? tr('could_not_save_retry') : $ex->getMessage());
        if (($_POST['action'] ?? '') === 'edit') redirect('/users/index.php?edit=' . urlencode($_POST['user_id'] ?? ''));
    }
    redirect('/users/index.php');
}

$users = $pdo->query("SELECT u.user_id, u.full_name, u.email, u.role_id, u.account_status, u.failed_login_attempts, r.role_name FROM user u LEFT JOIN role r ON r.role_id = u.role_id ORDER BY u.user_id")->fetchAll(PDO::FETCH_ASSOC);
$editing = null;
if (!empty($_GET['edit'])) { foreach ($users as $x) if ($x['user_id'] === $_GET['edit']) $editing = $x; }
$badge = function ($s) {
    $m = ['Active' => 'success', 'Inactive' => 'secondary', 'Locked' => 'danger'];
    $c = $m[$s] ?? 'secondary';
    return '<span class="badge bg-' . $c . '">' . e(tr_label($s)) . '</span>';
};

page_start(tr('user_management'), tr('user_management_intro'),
    '<button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#addUser"><i class="bi bi-person-plus me-1"></i>' . e(tr('add_user')) . '</button>');
?>
<?php if ($editing): ?>
<div class="dashboard-card mb-4"><div class="panel-title"><?= e(tr('edit_user')) ?> &middot; <?= e($editing['user_id']) ?></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="user_id" value="<?= e($editing['user_id']) ?>">
<div class="row g-3">
 <div class="col-md-4"><label class="form-label"><?= e(tr('full_name')) ?> *</label><input class="form-control" name="full_name" maxlength="100" value="<?= e($editing['full_name']) ?>" required></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('email')) ?> *</label><input type="email" class="form-control" name="email" maxlength="100" value="<?= e($editing['email']) ?>" required></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('new_password')) ?></label><input type="password" class="form-control" name="password" autocomplete="new-password" placeholder="<?= e(tr('leave_blank_keep')) ?>"></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('role')) ?> *</label><select class="form-select" name="role_id"><?php foreach ($roles as $rid => $rn): ?><option value="<?= e($rid) ?>" <?= $rid === $editing['role_id'] ? 'selected' : '' ?>><?= e(tr_label($rn)) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('status')) ?> *</label><select class="form-select" name="account_status"><?php foreach (['Active', 'Inactive', 'Locked'] as $v): ?><option value="<?= $v ?>" <?= $v === $editing['account_status'] ? 'selected' : '' ?>><?= e(tr_label($v)) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary"><?= e(tr('save_changes')) ?></button><a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/users/index.php"><?= e(tr('cancel')) ?></a></div>
</div></form></div>
<?php endif; ?>

<div class="dashboard-card mb-4 collapse" id="addUser"><div class="panel-title"><?= e(tr('new_user')) ?></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<div class="row g-3">
 <div class="col-md-4"><label class="form-label"><?= e(tr('full_name')) ?> *</label><input class="form-control" name="full_name" maxlength="100" required></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('email')) ?> *</label><input type="email" class="form-control" name="email" maxlength="100" required></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('password')) ?> * <small class="text-muted"><?= e(tr('min_8_chars')) ?></small></label><input type="password" class="form-control" name="password" minlength="8" autocomplete="new-password" required></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('role')) ?> *</label><select class="form-select" name="role_id" required><option value=""></option><?php foreach ($roles as $rid => $rn): ?><option value="<?= e($rid) ?>"><?= e(tr_label($rn)) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-4"><label class="form-label"><?= e(tr('status')) ?></label><select class="form-select" name="account_status"><option value="Active"><?= e(tr_label('Active')) ?></option><option value="Inactive"><?= e(tr_label('Inactive')) ?></option></select></div>
 <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary"><?= e(tr('create_user')) ?></button></div>
</div></form></div>

<div class="dashboard-card"><div class="table-responsive"><table class="table table-hover align-middle">
<thead class="table-primary"><tr><th><?= e(tr('id')) ?></th><th><?= e(tr('name_col')) ?></th><th><?= e(tr('email')) ?></th><th><?= e(tr('role')) ?></th><th><?= e(tr('status')) ?></th><th class="no-sort"></th></tr></thead><tbody>
<?php foreach ($users as $u): $isMe = $u['user_id'] === $me; $isDemo = in_array($u['user_id'], $demoAccounts, true); ?>
<tr>
 <td class="id-cell"><?= e($u['user_id']) ?></td>
 <td><?= e($u['full_name']) ?><?= $isMe ? ' <span class="badge bg-primary">' . e(tr('you_badge')) . '</span>' : '' ?><?= $isDemo ? ' <span class="badge bg-info">' . e(tr('demo_badge')) . '</span>' : '' ?></td>
 <td><?= e($u['email']) ?></td><td><?= e(tr_label($u['role_name'] ?: $u['role_id'])) ?></td>
 <td><?= $badge($u['account_status']) ?></td>
 <td class="text-nowrap text-end">
  <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/users/index.php?edit=<?= urlencode($u['user_id']) ?>"><i class="bi bi-pencil"></i> <?= e(tr('edit_btn')) ?></a>
  <?php if ($u['account_status'] === 'Locked'): ?>
   <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="unlock"><input type="hidden" name="user_id" value="<?= e($u['user_id']) ?>"><button class="btn btn-sm btn-outline-success"><i class="bi bi-unlock"></i> <?= e(tr('unlock')) ?></button></form>
  <?php endif; ?>
  <?php if (!$isMe && !$isDemo): ?>
   <form method="post" class="d-inline" onsubmit="return confirm('<?= e(tr('confirm_delete_user')) ?>')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= e($u['user_id']) ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> <?= e(tr('delete_btn')) ?></button></form>
  <?php endif; ?>
 </td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php page_end(); ?>
