<?php
require_once __DIR__ . '/../includes/app.php';
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '{}', true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit();
}

$tok = $body['csrf_token'] ?? '';
if (!is_string($tok) || !hash_equals($_SESSION['csrf_token'] ?? '', $tok)) {
    http_response_code(403);
    echo json_encode(['error' => tr('session_expired')]);
    exit();
}

$items = $body['items'] ?? [];
if (!is_array($items)) {
    echo json_encode(['synced' => [], 'failed' => []]);
    exit();
}

$synced = [];
$failed = [];

foreach ($items as $item) {
    $uuid = trim((string)($item['client_uuid'] ?? ''));
    $kind = (string)($item['kind'] ?? '');
    $data = is_array($item['data'] ?? null) ? $item['data'] : [];
    $capturedAt = (string)($item['captured_at'] ?? '');
    if ($uuid === '') continue;

    try {
        if ($kind === 'ccp' && ($data['action'] ?? '') === 'save_reading') {
            $batchId = trim((string)($data['production_batch_id'] ?? ''));
            $ccpId = trim((string)($data['ccp_master_id'] ?? ''));
            $measurementRaw = trim((string)($data['measurement_value'] ?? ''));
            if ($batchId === '' || $ccpId === '' || !is_numeric($measurementRaw)) {
                throw new RuntimeException('Invalid CCP payload');
            }
            $measurement = (float)$measurementRaw;
            $ccpStmt = $pdo->prepare("SELECT ccp_master_id, ccp_name, target_value, critical_limit FROM ccp_master WHERE ccp_master_id = ? LIMIT 1");
            $ccpStmt->execute([$ccpId]);
            $ccpRow = $ccpStmt->fetch(PDO::FETCH_ASSOC);
            if (!$ccpRow) throw new RuntimeException('Checkpoint not found');

            $isMax = ((float)$ccpRow['target_value'] < (float)$ccpRow['critical_limit']);
            $status = $isMax
                ? (($measurement <= (float)$ccpRow['critical_limit']) ? 'Pass' : 'Fail')
                : (($measurement >= (float)$ccpRow['critical_limit']) ? 'Pass' : 'Fail');

            $logId = 'LOG' . strtoupper(bin2hex(random_bytes(6)));
            $pdo->prepare("INSERT INTO ccp_log (ccp_log_id, production_batch_id, ccp_master_id, staff_id, measurement_value, recorded_time, status) VALUES (?, ?, ?, ?, ?, NOW(), ?)")
                ->execute([$logId, $batchId, $ccpId, $_SESSION['user_id'], $measurement, $status]);

            log_audit($pdo, 'ccp_log', 'OFFLINE_SYNC', $logId, null, [
                'batch' => $batchId,
                'checkpoint' => $ccpRow['ccp_name'],
                'value' => $measurement,
                'status' => $status,
                'captured_offline_at' => $capturedAt,
                'client_uuid' => $uuid
            ]);
            $synced[] = $uuid;
        } elseif ($kind === 'template') {
            $dup = $pdo->prepare("SELECT COUNT(*) FROM compliance_record WHERE client_uuid = ?");
            $dup->execute([$uuid]);
            if ((int)$dup->fetchColumn() > 0) {
                $synced[] = $uuid;
                continue;
            }
            $std = strtoupper(trim((string)($data['standard_code'] ?? '')));
            if (!in_array($std, ['HALAL', 'MESTI', 'HACCP'], true)) {
                throw new RuntimeException('Invalid template');
            }
            $batchId = trim((string)($data['production_batch_id'] ?? '')) ?: null;
            $notes = trim((string)($data['notes'] ?? '')) ?: null;
            $responses = [];
            $passed = 0;
            $total = 0;
            $hasFail = false;
            for ($i = 1; $i <= 4; $i++) {
                $val = (string)($data['item_' . $i] ?? 'Pass');
                if (!in_array($val, ['Pass', 'Fail', 'NA'], true)) $val = 'Pass';
                $responses['item_' . $i] = $val;
                if ($val !== 'NA') $total++;
                if ($val === 'Pass') $passed++;
                if ($val === 'Fail') $hasFail = true;
            }
            $overall = $hasFail ? 'Non-Compliant' : 'Compliant';
            $recId = new_id('CHK');
            $pdo->prepare("INSERT INTO compliance_record (record_id, standard_code, production_batch_id, staff_id, checked_at, checklist_json, passed_count, total_count, overall_status, notes, client_uuid) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)")
                ->execute([$recId, $std, $batchId, $_SESSION['user_id'], json_encode($responses), $passed, $total, $overall, $notes, $uuid]);

            log_audit($pdo, 'template', 'OFFLINE_SYNC', $recId, null, [
                'standard' => $std,
                'status' => $overall,
                'captured_offline_at' => $capturedAt,
                'client_uuid' => $uuid
            ]);
            $synced[] = $uuid;
        } else {
            $failed[] = $uuid;
        }
    } catch (Throwable $ex) {
        $failed[] = $uuid;
    }
}

echo json_encode(['synced' => $synced, 'failed' => $failed]);
