<?php
require_once __DIR__ . '/../includes/app.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function ccpTranslatedName($ccp) {
    $key = trim((string)($ccp['translation_key'] ?? ''));

    if ($key !== '') {
        $translated = tr($key);

        if ($translated !== $key) {
            return $translated;
        }
    }

    return tr_label($ccp['ccp_name'] ?? tr('temperature_checkpoint'));
}

function ccpTranslatedDescription($ccp) {
    $key = trim((string)($ccp['translation_key'] ?? ''));

    if ($key !== '') {
        $descriptionKey = $key . '_description';
        $translated = tr($descriptionKey);

        if ($translated !== $descriptionKey) {
            return $translated;
        }
    }

    return tr('temperature_description');
}

$success = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';

unset($_SESSION['flash_success'], $_SESSION['flash_error']);

try {
    // Verify current user account.
    $userStmt = $pdo->prepare(
        "SELECT user_id, full_name, account_status
         FROM user
         WHERE user_id = ?
         LIMIT 1"
    );

    $userStmt->execute([$_SESSION['user_id']]);
    $currentUser = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$currentUser || $currentUser['account_status'] !== 'Active') {
        session_unset();
        session_destroy();

        header(
            'Location: ' . BASE_URL . '/login.php?error=' .
            urlencode(tr('active_account_required'))
        );
        exit();
    }

    // Handle submitted forms.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($postedToken) ||
            !hash_equals($_SESSION['csrf_token'], $postedToken)
        ) {
            throw new RuntimeException(tr('session_failed'));
        }

        $action = $_POST['action'] ?? '';

        // CREATE PRODUCTION BATCH
        if ($action === 'create_batch') {
            $productId = trim($_POST['product_id'] ?? '');

            if ($productId === '') {
                throw new RuntimeException(tr('product_required'));
            }

            $productCheck = $pdo->prepare(
                "SELECT product_id, product_name
                 FROM product
                 WHERE product_id = ?"
            );

            $productCheck->execute([$productId]);
            $prodRow = $productCheck->fetch(PDO::FETCH_ASSOC);

            if (!$prodRow) {
                throw new RuntimeException(tr('product_not_found'));
            }

            $batchId = 'BAT' . strtoupper(bin2hex(random_bytes(6)));

            $insertBatch = $pdo->prepare(
                "INSERT INTO production_batch
                    (production_batch_id, product_id, staff_id, batch_status, production_date)
                 VALUES (?, ?, ?, 'In Progress', CURDATE())"
            );

            $insertBatch->execute([
                $batchId,
                $productId,
                $currentUser['user_id']
            ]);

            log_audit($pdo, 'batch', 'CREATE', $batchId, null, [
                'product' => $prodRow['product_name'],
                'status' => 'In Progress',
            ]);

            $_SESSION['flash_success'] =
                tr('create_batch_success') . ' ' .
                $batchId . ' ' .
                tr('created_suffix');

            header('Location: ' . BASE_URL . '/production/ccp_logs.php');
            exit();
        }

        // SAVE TEMPERATURE READING
        if ($action === 'save_reading') {
            $batchId = trim($_POST['production_batch_id'] ?? '');
            $ccpId = trim($_POST['ccp_master_id'] ?? '');
            $measurementRaw = trim($_POST['measurement_value'] ?? '');

            if ($batchId === '' || $ccpId === '' || $measurementRaw === '') {
                throw new RuntimeException(tr('complete_batch_checkpoint'));
            }

            if (!is_numeric($measurementRaw)) {
                throw new RuntimeException(tr('measurement_number'));
            }

            $measurement = (float)$measurementRaw;

            if (
                !is_finite($measurement) ||
                $measurement < -999999 ||
                $measurement > 999999
            ) {
                throw new RuntimeException(tr('valid_measurement'));
            }

            // Confirm that the selected batch is still in progress.
            $batchCheck = $pdo->prepare(
                "SELECT production_batch_id
                 FROM production_batch
                 WHERE production_batch_id = ?
                 AND batch_status = 'In Progress'"
            );

            $batchCheck->execute([$batchId]);

            if (!$batchCheck->fetchColumn()) {
                throw new RuntimeException(tr('select_in_progress'));
            }

            // Validate the selected temperature checkpoint.
            $ccpCheck = $pdo->prepare(
                "SELECT ccp_master_id, ccp_name, target_value, critical_limit
                 FROM ccp_master
                 WHERE ccp_master_id = ?
                 AND ccp_type = 'Temperature'
                 LIMIT 1"
            );

            $ccpCheck->execute([$ccpId]);

            $ccpRow = $ccpCheck->fetch(PDO::FETCH_ASSOC);

            if (!$ccpRow) {
                throw new RuntimeException(tr('checkpoint_unavailable_error'));
            }

            $isMax = ((float)$ccpRow['target_value'] < (float)$ccpRow['critical_limit']);
            $status = $isMax
                ? (($measurement <= (float)$ccpRow['critical_limit']) ? 'Pass' : 'Fail')
                : (($measurement >= (float)$ccpRow['critical_limit']) ? 'Pass' : 'Fail');

            $logId = 'LOG' . strtoupper(bin2hex(random_bytes(6)));

            $insertLog = $pdo->prepare(
                "INSERT INTO ccp_log
                    (ccp_log_id, production_batch_id, ccp_master_id,
                     staff_id, measurement_value, recorded_time, status)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?)"
            );

            $insertLog->execute([
                $logId,
                $batchId,
                $ccpId,
                $currentUser['user_id'],
                $measurement,
                $status
            ]);

            log_audit($pdo, 'ccp_log', 'CREATE', $logId, null, [
                'batch' => $batchId,
                'checkpoint' => $ccpRow['ccp_name'],
                'value' => $measurement,
                'status' => $status,
            ]);

            $_SESSION['flash_success'] =
                tr('reading_saved') . ' ' . $logId;

            header('Location: ' . BASE_URL . '/production/ccp_logs.php');
            exit();
        }

        throw new RuntimeException(tr('unknown_action'));
    }

    // GET PRODUCTS
    $products = $pdo->query(
        "SELECT product_id, product_name
         FROM product
         ORDER BY product_name"
    )->fetchAll(PDO::FETCH_ASSOC);

    // GET BATCHES THAT ARE STILL IN PROGRESS
    $batches = $pdo->query(
        "SELECT pb.production_batch_id,
                pb.production_date,
                p.product_name
         FROM production_batch pb
         INNER JOIN product p
            ON p.product_id = pb.product_id
         WHERE pb.batch_status = 'In Progress'
         ORDER BY pb.production_date DESC,
                  pb.production_batch_id"
    )->fetchAll(PDO::FETCH_ASSOC);

    // GET ALL TEMPERATURE CHECKPOINTS (Cooking, Chiller, Pasteurization, etc.)
    $ccpStmt = $pdo->prepare(
        "SELECT ccp_master_id,
                ccp_name,
                translation_key,
                target_value,
                critical_limit,
                ccp_description
         FROM ccp_master
         WHERE ccp_type = 'Temperature'
         ORDER BY ccp_name"
    );

    $ccpStmt->execute();

    $ccpList = $ccpStmt->fetchAll(PDO::FETCH_ASSOC);
    $temperatureCcp = $ccpList[0] ?? false;

    // GET RECENT CCP RECORDS
    $logs = $pdo->query(
        "SELECT
            cl.ccp_log_id,
            cl.production_batch_id,
            p.product_name,
            cm.ccp_name,
            cm.translation_key,
            cl.measurement_value,
            cl.recorded_time,
            cl.status,
            u.full_name
         FROM ccp_log cl
         INNER JOIN production_batch pb
            ON pb.production_batch_id = cl.production_batch_id
         INNER JOIN product p
            ON p.product_id = pb.product_id
         INNER JOIN ccp_master cm
            ON cm.ccp_master_id = cl.ccp_master_id
         INNER JOIN user u
            ON u.user_id = cl.staff_id
         ORDER BY cl.recorded_time DESC
         LIMIT 50"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['flash_error'] =
            $e instanceof PDOException
                ? tr('save_error')
                : $e->getMessage();

        header('Location: ' . BASE_URL . '/production/ccp_logs.php');
        exit();
    }

    $error = tr('load_error');

    $products = $products ?? [];
    $batches = $batches ?? [];
    $ccpList = $ccpList ?? [];
    $temperatureCcp = $temperatureCcp ?? false;
    $logs = $logs ?? [];
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
<div class="page-content">

    <!-- PAGE HEADER -->
    <div class="topbar mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <?= h(tr('ccp_title')) ?>
            </h2>

            <p class="text-muted mb-0">
                <?= h(tr('ccp_intro')) ?>
            </p>
        </div>
    </div>

    <!-- ALERT MESSAGES -->
    <?php if ($success): ?>
        <div class="alert alert-success" role="alert">
            <?= h($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <?= h($error) ?>
        </div>
    <?php endif; ?>


    <div class="row g-4">

        <!-- RECORD TEMPERATURE -->
        <div class="col-xl-7">
            <div class="dashboard-card h-100">

                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <h4 class="mb-1">
                            <?= h(tr('record_temperature')) ?>
                        </h4>

                        <p class="text-muted mb-0 small">
                            <?= h(tr('complete_fields')) ?>
                        </p>
                    </div>

                    <span class="badge text-bg-primary">
                        <?= h(tr('mvp')) ?>
                    </span>
                </div>

                <?php if (!$temperatureCcp): ?>

                    <div class="alert alert-warning mb-0">
                        <?= h(tr('checkpoint_missing')) ?>
                    </div>

                <?php elseif (count($batches) === 0): ?>

                    <div class="alert alert-info">
                        <?= h(tr('no_batches')) ?>
                    </div>

                <?php else: ?>

                    <form method="POST" action="" data-offline-sync="ccp">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($_SESSION['csrf_token']) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="save_reading"
                        >

                        <div class="mb-3">
                            <label for="production_batch_id" class="form-label">
                                <?= h(tr('production_batch')) ?>
                            </label>

                            <select
                                class="form-select"
                                id="production_batch_id"
                                name="production_batch_id"
                                required
                            >
                                <option value="">
                                    <?= h(tr('select_batch')) ?>
                                </option>

                                <?php foreach ($batches as $batch): ?>
                                    <option value="<?= h($batch['production_batch_id']) ?>">
                                        <?= h($batch['production_batch_id']) ?>
                                        — <?= h($batch['product_name']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="ccp_master_id" class="form-label">
                                <?= h(tr('checkpoint')) ?>
                            </label>

                            <select
                                class="form-select"
                                id="ccp_master_id"
                                name="ccp_master_id"
                                required
                            >
                                <?php foreach ($ccpList as $ccp):
                                    $isMaxCcp = ((float)$ccp['target_value'] < (float)$ccp['critical_limit']);
                                ?>
                                    <option
                                        value="<?= h($ccp['ccp_master_id']) ?>"
                                        data-name="<?= h(ccpTranslatedName($ccp)) ?>"
                                        data-desc="<?= h(ccpTranslatedDescription($ccp)) ?>"
                                        data-target="<?= h($ccp['target_value']) ?>"
                                        data-limit="<?= h($ccp['critical_limit']) ?>"
                                        data-mode="<?= $isMaxCcp ? 'max' : 'min' ?>"
                                    >
                                        <?= h(ccpTranslatedName($ccp)) ?> (<?= $isMaxCcp ? '≤' : '≥' ?> <?= h($ccp['critical_limit']) ?> °C)
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <div class="form-text" id="ccpDescText">
                                <?= h(ccpTranslatedDescription($temperatureCcp)) ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="measurement_value" class="form-label">
                                <?= h(tr('temperature_reading')) ?>
                            </label>

                            <?php $initMax = ((float)$temperatureCcp['target_value'] < (float)$temperatureCcp['critical_limit']); ?>
                            <input
                                type="number"
                                class="form-control"
                                id="measurement_value"
                                name="measurement_value"
                                step="0.01"
                                required
                                placeholder="75.50"
                                data-limit="<?= h($temperatureCcp['critical_limit']) ?>"
                                data-limit-mode="<?= $initMax ? 'max' : 'min' ?>"
                                inputmode="decimal"
                                autocomplete="off"
                            >
                        </div>

                        <div class="alert alert-light border small">
                            <strong>
                                <?= h(tr('recorded_time')) ?>:
                            </strong>

                            <?= h(tr('server_time')) ?>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            <?= h(tr('save_record')) ?>
                        </button>

                    </form>

                <?php endif; ?>

            </div>
        </div>


        <!-- CREATE TEST BATCH AND CHECKPOINT INFO -->
        <div class="col-xl-5">

            <div class="dashboard-card mb-4">

                <h4 class="mb-1">
                    <?= h(tr('create_batch')) ?>
                </h4>

                <p class="text-muted small">
                    <?= h(tr('create_batch_intro')) ?>
                </p>

                <form method="POST" action="">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="create_batch"
                    >

                    <div class="mb-3">
                        <label for="product_id" class="form-label">
                            <?= h(tr('product')) ?>
                        </label>

                        <select
                            class="form-select"
                            id="product_id"
                            name="product_id"
                            required
                        >
                            <option value="">
                                <?= h(tr('select_product')) ?>
                            </option>

                            <?php foreach ($products as $product): ?>
                                <option value="<?= h($product['product_id']) ?>">
                                    <?= h($product['product_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle me-1"></i>
                        <?= h(tr('create_progress_batch')) ?>
                    </button>

                </form>

            </div>


            <!-- CHECKPOINT INFORMATION -->
            <div class="dashboard-card">

                <h5 class="mb-2">
                    <?= h(tr('checkpoint_info')) ?>
                </h5>

                <?php if ($temperatureCcp): ?>

                    <p class="mb-1">
                        <strong id="infoCcpName">
                            <?= h(ccpTranslatedName($temperatureCcp)) ?>
                        </strong>
                    </p>

                    <p class="small text-muted mb-1" id="infoCcpDesc">
                        <?= h(ccpTranslatedDescription($temperatureCcp)) ?>
                    </p>

                    <p class="small mb-0">
                        <?= h(tr('target_value')) ?>:
                        <span id="infoTargetVal"><?= h($temperatureCcp['target_value']) ?></span> °C

                        <br>

                        <?= h(tr('critical_limit')) ?>:
                        <span id="infoLimitVal"><?= h($temperatureCcp['critical_limit']) ?></span> °C
                    </p>

                <?php else: ?>

                    <p class="text-muted mb-0">
                        <?= h(tr('checkpoint_unavailable')) ?>
                    </p>

                <?php endif; ?>

                <hr>

                <p class="small text-muted mb-0">
                    <?= h(tr('demo_notice')) ?>
                </p>

            </div>

        </div>

    </div>


    <!-- RECENT CCP RECORDS -->
    <div class="dashboard-card mt-4">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <div>
                <h4 class="mb-1">
                    <?= h(tr('recent_ccp')) ?>
                </h4>

                <p class="text-muted small mb-0">
                    <?= h(tr('latest_records')) ?>
                </p>
            </div>

            <span class="badge text-bg-secondary">
                <?= count($logs) ?> <?= h(tr('records_shown')) ?>
            </span>

        </div>


        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th><?= h(tr('record_id')) ?></th>
                        <th><?= h(tr('batch')) ?></th>
                        <th><?= h(tr('product')) ?></th>
                        <th><?= h(tr('checkpoint_col')) ?></th>
                        <th><?= h(tr('reading')) ?></th>
                        <th><?= h(tr('recorded_by')) ?></th>
                        <th><?= h(tr('date_time')) ?></th>
                        <th><?= h(tr('status')) ?></th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$logs): ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <?= h(tr('no_ccp')) ?>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($logs as $log): ?>

                            <tr>

                                <td>
                                    <?= h($log['ccp_log_id']) ?>
                                </td>

                                <td>
                                    <?= h($log['production_batch_id']) ?>
                                </td>

                                <td>
                                    <?= h($log['product_name']) ?>
                                </td>

                                <td>
                                    <?= h(ccpTranslatedName($log)) ?>
                                </td>

                                <td>
                                    <?= h(number_format((float)$log['measurement_value'], 2)) ?>
                                </td>

                                <td>
                                    <?= h($log['full_name']) ?>
                                </td>

                                <td>
                                    <?= h($log['recorded_time']) ?>
                                </td>

                                <td>

                                    <?php if ($log['status'] === 'Pass'): ?>

                                        <span class="badge text-bg-success">
                                            <?= h(tr('pass')) ?>
                                        </span>

                                    <?php elseif ($log['status'] === 'Fail'): ?>

                                        <span class="badge text-bg-danger">
                                            <?= h(tr('fail')) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="badge text-bg-secondary">
                                            <?= h(tr('pending')) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var sel = document.getElementById('ccp_master_id');
    var valInput = document.getElementById('measurement_value');
    if (!sel || !valInput) return;
    sel.addEventListener('change', function () {
        var opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        valInput.dataset.limit = opt.dataset.limit || '';
        valInput.dataset.limitMode = opt.dataset.mode || 'min';
        var desc = document.getElementById('ccpDescText');
        var infoName = document.getElementById('infoCcpName');
        var infoDesc = document.getElementById('infoCcpDesc');
        var infoTgt = document.getElementById('infoTargetVal');
        var infoLim = document.getElementById('infoLimitVal');
        if (desc) desc.textContent = opt.dataset.desc || '';
        if (infoName) infoName.textContent = opt.dataset.name || '';
        if (infoDesc) infoDesc.textContent = opt.dataset.desc || '';
        if (infoTgt) infoTgt.textContent = opt.dataset.target || '';
        if (infoLim) infoLim.textContent = opt.dataset.limit || '';
        valInput.dispatchEvent(new Event('change'));
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
