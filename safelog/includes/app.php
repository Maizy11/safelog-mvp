<?php
// Shared helpers for SafeLog pages.
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/language.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function new_id($prefix) { return $prefix . strtoupper(bin2hex(random_bytes(5))); }

// Roles: ROLE001 Admin, ROLE002 Production Staff, ROLE003 QA/QC Manager,
//        ROLE004 Auditor, ROLE005 Lead Auditor, ROLE006 Top Management
function can($roles) { return in_array($_SESSION['role_id'] ?? '', $roles, true); }

function check_csrf() {
    $tok = $_POST['csrf_token'] ?? '';
    if (!is_string($tok) || !hash_equals($_SESSION['csrf_token'], $tok)) {
        throw new RuntimeException(tr('session_expired'));
    }
}
function flash($type, $msg) { $_SESSION['flash_' . $type] = $msg; }
function redirect($path) { header('Location: ' . BASE_URL . $path); exit(); }
function csrf_field() { return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">'; }

function ensure_mvp_tables(PDO $pdo) {
    static $done = false;
    if ($done) return;
    $done = true;

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS audit_trail (
            trail_id VARCHAR(32) PRIMARY KEY,
            event_time DATETIME NOT NULL,
            user_id VARCHAR(32) NOT NULL,
            user_name VARCHAR(120) NOT NULL,
            user_role VARCHAR(64) NOT NULL,
            module VARCHAR(40) NOT NULL,
            action VARCHAR(32) NOT NULL,
            record_id VARCHAR(64) NOT NULL,
            old_value TEXT NULL,
            new_value TEXT NULL,
            ip_address VARCHAR(45) NULL,
            INDEX idx_trail_time (event_time),
            INDEX idx_trail_module (module),
            INDEX idx_trail_record (record_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS compliance_record (
            record_id VARCHAR(32) PRIMARY KEY,
            standard_code VARCHAR(20) NOT NULL,
            production_batch_id VARCHAR(32) NULL,
            staff_id VARCHAR(32) NOT NULL,
            checked_at DATETIME NOT NULL,
            checklist_json TEXT NOT NULL,
            passed_count INT NOT NULL DEFAULT 0,
            total_count INT NOT NULL DEFAULT 0,
            overall_status VARCHAR(24) NOT NULL,
            notes TEXT NULL,
            client_uuid VARCHAR(64) NULL,
            INDEX idx_cr_date (checked_at),
            INDEX idx_cr_std (standard_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $ex) {
        // Ignore if hosting DB user lacks CREATE privilege; tables can be created via database_updates.sql.
    }

    try {
        $existing = $pdo->query("SELECT translation_key FROM ccp_master")->fetchAll(PDO::FETCH_COLUMN);
        $hasCook = in_array('cooking_temperature', $existing, true);
        $hasChill = in_array('chiller_temperature', $existing, true);
        if (!$hasCook) {
            $st = $pdo->prepare("INSERT IGNORE INTO ccp_master (ccp_master_id, ccp_name, ccp_type, translation_key, target_value, critical_limit, ccp_description) VALUES (?, ?, 'Temperature', ?, ?, ?, ?)");
            $st->execute(['CCP_COOK', 'Cooking Core Temperature', 'cooking_temperature', 78.00, 75.00, 'Verify internal cooking temperature reaches at least 75 C.']);
        }
        if (!$hasChill) {
            $st = $pdo->prepare("INSERT IGNORE INTO ccp_master (ccp_master_id, ccp_name, ccp_type, translation_key, target_value, critical_limit, ccp_description) VALUES (?, ?, 'Temperature', ?, ?, ?, ?)");
            $st->execute(['CCP_CHILL', 'Chiller Storage Temperature', 'chiller_temperature', 2.00, 4.00, 'Verify chiller temperature remains at or below 4 C.']);
        }
    } catch (Throwable $ex) {
        // Ignore if schema differs or read-only.
    }
}

function log_audit(PDO $pdo, $module, $action, $recordId, $oldValue = null, $newValue = null) {
    ensure_mvp_tables($pdo);
    try {
        $oldStr = is_array($oldValue) ? json_encode($oldValue, JSON_UNESCAPED_UNICODE) : ($oldValue !== null ? (string)$oldValue : null);
        $newStr = is_array($newValue) ? json_encode($newValue, JSON_UNESCAPED_UNICODE) : ($newValue !== null ? (string)$newValue : null);
        $role = (string)($_SESSION['role_id'] ?? '');
        $roleMap = [
            'ROLE001' => 'Admin',
            'ROLE002' => 'Production Staff',
            'ROLE003' => 'QA/QC Manager',
            'ROLE004' => 'Auditor',
            'ROLE005' => 'Lead Auditor',
            'ROLE006' => 'Top Management',
        ];
        $roleName = $roleMap[$role] ?? ($role ?: 'System');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $pdo->prepare("INSERT INTO audit_trail (trail_id, event_time, user_id, user_name, user_role, module, action, record_id, old_value, new_value, ip_address) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([
                new_id('TRL'),
                (string)($_SESSION['user_id'] ?? ''),
                (string)($_SESSION['full_name'] ?? ''),
                $roleName,
                (string)$module,
                (string)$action,
                (string)$recordId,
                $oldStr,
                $newStr,
                $ip
            ]);
    } catch (Throwable $ex) {
        // Audit logger never blocks the main transaction if table is unavailable.
    }
}

function get_missing_entry_alerts(PDO $pdo) {
    ensure_mvp_tables($pdo);
    $alerts = [];
    try {
        $todayCcp = (int)$pdo->query("SELECT COUNT(*) FROM ccp_log WHERE DATE(recorded_time) = CURDATE()")->fetchColumn();
        if ($todayCcp === 0) {
            $alerts[] = [
                'level' => 'danger',
                'text' => tr('missing_no_ccp_today'),
                'url' => BASE_URL . '/production/ccp_logs.php',
                'cta' => tr('action_log_ccp_now'),
            ];
        }

        try {
            $todayTpl = (int)$pdo->query("SELECT COUNT(*) FROM compliance_record WHERE DATE(checked_at) = CURDATE()")->fetchColumn();
            if ($todayTpl === 0) {
                $alerts[] = [
                    'level' => 'warning',
                    'text' => tr('missing_no_checklist_today'),
                    'url' => BASE_URL . '/templates/index.php',
                    'cta' => tr('action_complete_checklist'),
                ];
            }
        } catch (Throwable $ex) {}

        $noCcpBatches = $pdo->query("SELECT pb.production_batch_id, p.product_name
            FROM production_batch pb
            JOIN product p ON p.product_id = pb.product_id
            WHERE pb.batch_status = 'In Progress'
              AND NOT EXISTS (SELECT 1 FROM ccp_log cl WHERE cl.production_batch_id = pb.production_batch_id)
            ORDER BY pb.production_date DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($noCcpBatches as $b) {
            $alerts[] = [
                'level' => 'warning',
                'text' => tr('missing_batch_no_ccp', ['{id}' => $b['production_batch_id'], '{product}' => $b['product_name']]),
                'url' => BASE_URL . '/production/ccp_logs.php',
                'cta' => tr('action_log_ccp_now'),
            ];
        }

        $noMatBatches = $pdo->query("SELECT pb.production_batch_id, p.product_name
            FROM production_batch pb
            JOIN product p ON p.product_id = pb.product_id
            WHERE pb.batch_status = 'In Progress'
              AND NOT EXISTS (SELECT 1 FROM batch_material bm WHERE bm.production_batch_id = pb.production_batch_id)
            ORDER BY pb.production_date DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($noMatBatches as $b) {
            $alerts[] = [
                'level' => 'info',
                'text' => tr('missing_batch_no_materials', ['{id}' => $b['production_batch_id'], '{product}' => $b['product_name']]),
                'url' => BASE_URL . '/production/batches.php',
                'cta' => tr('action_link_lot_now'),
            ];
        }

        $overdueNcrs = $pdo->query("SELECT ncr_id FROM ncr WHERE ncr_status <> 'Resolved' AND created_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY created_date ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($overdueNcrs as $n) {
            $alerts[] = [
                'level' => 'danger',
                'text' => tr('missing_overdue_ncr', ['{id}' => $n['ncr_id']]),
                'url' => BASE_URL . '/ncr/index.php',
                'cta' => tr('action_review_ncr'),
            ];
        }
    } catch (Throwable $ex) {}

    return $alerts;
}

ensure_mvp_tables($pdo);

function page_start($title, $subtitle = '', $actionHtml = '') {
    global $currentLang, $pdo;
    include __DIR__ . '/header.php';
    include __DIR__ . '/sidebar.php';
    echo '<div class="main-content"><div class="page-content">';
    echo '<div class="topbar mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3"><div><h2 class="fw-bold mb-1">' . e($title) . '</h2>';
    if ($subtitle !== '') echo '<p class="text-muted mb-0">' . e($subtitle) . '</p>';
    echo '</div><div>' . $actionHtml . '</div></div>';
    $ok = $_SESSION['flash_success'] ?? ''; $er = $_SESSION['flash_error'] ?? '';
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    if ($ok) echo '<div class="alert alert-success">' . e($ok) . '</div>';
    if ($er) echo '<div class="alert alert-danger">' . e($er) . '</div>';
}
function page_end() {
    echo '</div></div>';
    include __DIR__ . '/footer.php';
}
function status_badge($s) {
    $map = ['Pass'=>'success','Passed'=>'success','Completed'=>'success','Closed'=>'success','Resolved'=>'success','Final'=>'success','Active'=>'success','Compliant'=>'success',
            'Fail'=>'danger','Failed'=>'danger','Rejected'=>'danger','Expired'=>'danger','Critical'=>'danger','Open'=>'danger','Non-Compliant'=>'danger','Major'=>'warning',
            'In Progress'=>'primary','In Review'=>'primary','On Hold'=>'warning','Pending'=>'secondary','Minor'=>'info','Draft'=>'secondary','Inactive'=>'secondary','Locked'=>'danger'];
    $c = $map[$s] ?? 'secondary';
    $txt = in_array($c, ['warning','info']) ? ' text-dark' : '';
    return '<span class="badge bg-' . $c . $txt . '">' . e(tr_label($s)) . '</span>';
}
