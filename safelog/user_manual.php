<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/language.php';

$role = $_GET['role'] ?? 'qa';
$roles = [
    'qa' => [
        'title' => tr('role_qa_qc_manager'),
        'subtitle' => tr('um_qa_subtitle'),
        'icon' => 'bi-clipboard2-check',
        'modules' => [
            [tr('dashboard'), 'dashboard/index.php', tr('um_qa_m1_desc'), [
                [tr('um_qa_m1_s1_t'), tr('um_qa_m1_s1_d'), tr('um_qa_m1_s1_v'), 'dashboard'],
                [tr('um_qa_m1_s2_t'), tr('um_qa_m1_s2_d'), tr('um_qa_m1_s2_v'), 'cards'],
                [tr('um_qa_m1_s3_t'), tr('um_qa_m1_s3_d'), tr('um_qa_m1_s3_v'), 'attention'],
            ]],
            [tr('ccp_logs'), 'production/ccp_logs.php', tr('um_qa_m2_desc'), [
                [tr('um_qa_m2_s1_t'), tr('um_qa_m2_s1_d'), tr('um_qa_m2_s1_v'), 'ccp'],
                [tr('um_qa_m2_s2_t'), tr('um_qa_m2_s2_d'), tr('um_qa_m2_s2_v'), 'fields'],
                [tr('um_qa_m2_s3_t'), tr('um_qa_m2_s3_d'), tr('um_qa_m2_s3_v'), 'save'],
                [tr('um_qa_m2_s4_t'), tr('um_qa_m2_s4_d'), tr('um_qa_m2_s4_v'), 'result'],
            ]],
            [tr('production_batches'), 'production/batches.php', tr('um_qa_m3_desc'), [
                [tr('um_qa_m3_s1_t'), tr('um_qa_m3_s1_d'), tr('um_qa_m3_s1_v'), 'table'],
                [tr('um_qa_m3_s2_t'), tr('um_qa_m3_s2_d'), tr('um_qa_m3_s2_v'), 'link'],
                [tr('um_qa_m3_s3_t'), tr('um_qa_m3_s3_d'), tr('um_qa_m3_s3_v'), 'table'],
                [tr('um_qa_m3_s4_t'), tr('um_qa_m3_s4_d'), tr('um_qa_m3_s4_v'), 'status'],
            ]],
            [tr('receive_materials_short'), 'materials/index.php', tr('um_qa_m4_desc'), [
                [tr('um_qa_m4_s1_t'), tr('um_qa_m4_s1_d'), tr('um_qa_m4_s1_v'), 'materials'],
                [tr('um_qa_m4_s2_t'), tr('um_qa_m4_s2_d'), tr('um_qa_m4_s2_v'), 'fields'],
                [tr('um_qa_m4_s3_t'), tr('um_qa_m4_s3_d'), tr('um_qa_m4_s3_v'), 'save'],
                [tr('um_qa_m4_s4_t'), tr('um_qa_m4_s4_d'), tr('um_qa_m4_s4_v'), 'table'],
            ]],
            [tr('suppliers'), 'suppliers/index.php', tr('um_qa_m5_desc'), [
                [tr('um_qa_m5_s1_t'), tr('um_qa_m5_s1_d'), tr('um_qa_m5_s1_v'), 'table'],
                [tr('um_qa_m5_s2_t'), tr('um_qa_m5_s2_d'), tr('um_qa_m5_s2_v'), 'supplier'],
                [tr('um_qa_m5_s3_t'), tr('um_qa_m5_s3_d'), tr('um_qa_m5_s3_v'), 'save'],
            ]],
            [tr('ncr'), 'ncr/index.php', tr('um_qa_m6_desc'), [
                [tr('um_qa_m6_s1_t'), tr('um_qa_m6_s1_d'), tr('um_qa_m6_s1_v'), 'table'],
                [tr('um_qa_m6_s2_t'), tr('um_qa_m6_s2_d'), tr('um_qa_m6_s2_v'), 'ncr'],
                [tr('um_qa_m6_s3_t'), tr('um_qa_m6_s3_d'), tr('um_qa_m6_s3_v'), 'fields'],
                [tr('um_qa_m6_s4_t'), tr('um_qa_m6_s4_d'), tr('um_qa_m6_s4_v'), 'status'],
            ]],
            [tr('audits'), 'audits/index.php', tr('um_qa_m7_desc'), [
                [tr('um_qa_m7_s1_t'), tr('um_qa_m7_s1_d'), tr('um_qa_m7_s1_v'), 'table'],
                [tr('um_qa_m7_s2_t'), tr('um_qa_m7_s2_d'), tr('um_qa_m7_s2_v'), 'audit'],
                [tr('um_qa_m7_s3_t'), tr('um_qa_m7_s3_d'), tr('um_qa_m7_s3_v'), 'status'],
                [tr('um_qa_m7_s4_t'), tr('um_qa_m7_s4_d'), tr('um_qa_m7_s4_v'), 'table'],
            ]],
            [tr('traceability'), 'traceability/index.php', tr('um_qa_m8_desc'), [
                [tr('um_qa_m8_s1_t'), tr('um_qa_m8_s1_d'), tr('um_qa_m8_s1_v'), 'search'],
                [tr('um_qa_m8_s2_t'), tr('um_qa_m8_s2_d'), tr('um_qa_m8_s2_v'), 'search'],
                [tr('um_qa_m8_s3_t'), tr('um_qa_m8_s3_d'), tr('um_qa_m8_s3_v'), 'table'],
            ]],
            [tr('reports'), 'reports/index.php', tr('um_qa_m9_desc'), [
                [tr('um_qa_m9_s1_t'), tr('um_qa_m9_s1_d'), tr('um_qa_m9_s1_v'), 'table'],
                [tr('um_qa_m9_s2_t'), tr('um_qa_m9_s2_d'), tr('um_qa_m9_s2_v'), 'search'],
                [tr('um_qa_m9_s3_t'), tr('um_qa_m9_s3_d'), tr('um_qa_m9_s3_v'), 'report'],
                [tr('um_qa_m9_s4_t'), tr('um_qa_m9_s4_d'), tr('um_qa_m9_s4_v'), 'report'],
            ]],
        ],
    ],
    'production' => [
        'title' => tr('role_production_staff'),
        'subtitle' => tr('um_prod_subtitle'),
        'icon' => 'bi-gear-wide-connected',
        'modules' => [
            [tr('receive_materials_short'), 'materials/index.php', tr('um_prod_m1_desc'), [
                [tr('um_prod_m1_s1_t'), tr('um_prod_m1_s1_d'), tr('um_prod_m1_s1_v'), 'materials'],
                [tr('um_prod_m1_s2_t'), tr('um_prod_m1_s2_d'), tr('um_prod_m1_s2_v'), 'fields'],
                [tr('um_prod_m1_s3_t'), tr('um_prod_m1_s3_d'), tr('um_prod_m1_s3_v'), 'table'],
            ]],
            [tr('production_batches'), 'production/batches.php', tr('um_prod_m2_desc'), [
                [tr('um_prod_m2_s1_t'), tr('um_prod_m2_s1_d'), tr('um_prod_m2_s1_v'), 'table'],
                [tr('um_prod_m2_s2_t'), tr('um_prod_m2_s2_d'), tr('um_prod_m2_s2_v'), 'batch'],
                [tr('um_prod_m2_s3_t'), tr('um_prod_m2_s3_d'), tr('um_prod_m2_s3_v'), 'link'],
                [tr('um_prod_m2_s4_t'), tr('um_prod_m2_s4_d'), tr('um_prod_m2_s4_v'), 'table'],
            ]],
            [tr('ccp_logs'), 'production/ccp_logs.php', tr('um_prod_m3_desc'), [
                [tr('um_prod_m3_s1_t'), tr('um_prod_m3_s1_d'), tr('um_prod_m3_s1_v'), 'ccp'],
                [tr('um_prod_m3_s2_t'), tr('um_prod_m3_s2_d'), tr('um_prod_m3_s2_v'), 'fields'],
                [tr('um_prod_m3_s3_t'), tr('um_prod_m3_s3_d'), tr('um_prod_m3_s3_v'), 'save'],
                [tr('um_prod_m3_s4_t'), tr('um_prod_m3_s4_d'), tr('um_prod_m3_s4_v'), 'result'],
            ]],
            [tr('suppliers'), 'suppliers/index.php', tr('um_prod_m4_desc'), [
                [tr('um_prod_m4_s1_t'), tr('um_prod_m4_s1_d'), tr('um_prod_m4_s1_v'), 'table'],
                [tr('um_prod_m4_s2_t'), tr('um_prod_m4_s2_d'), tr('um_prod_m4_s2_v'), 'supplier'],
                [tr('um_prod_m4_s3_t'), tr('um_prod_m4_s3_d'), tr('um_prod_m4_s3_v'), 'save'],
            ]],
            [tr('traceability'), 'traceability/index.php', tr('um_prod_m5_desc'), [
                [tr('um_prod_m5_s1_t'), tr('um_prod_m5_s1_d'), tr('um_prod_m5_s1_v'), 'search'],
                [tr('um_prod_m5_s2_t'), tr('um_prod_m5_s2_d'), tr('um_prod_m5_s2_v'), 'search'],
                [tr('um_prod_m5_s3_t'), tr('um_prod_m5_s3_d'), tr('um_prod_m5_s3_v'), 'table'],
            ]],
            [tr('um_prod_m6_title'), 'audits/index.php', tr('um_prod_m6_desc'), [
                [tr('um_prod_m6_s1_t'), tr('um_prod_m6_s1_d'), tr('um_prod_m6_s1_v'), 'table'],
                [tr('um_prod_m6_s2_t'), tr('um_prod_m6_s2_d'), tr('um_prod_m6_s2_v'), 'table'],
                [tr('um_prod_m6_s3_t'), tr('um_prod_m6_s3_d'), tr('um_prod_m6_s3_v'), 'notice'],
            ]],
        ],
    ],
    'auditor' => [
        'title' => tr('role_auditor'),
        'subtitle' => tr('um_aud_subtitle'),
        'icon' => 'bi-search',
        'modules' => [
            [tr('audits'), 'audits/index.php', tr('um_aud_m1_desc'), [
                [tr('um_aud_m1_s1_t'), tr('um_aud_m1_s1_d'), tr('um_aud_m1_s1_v'), 'table'],
                [tr('um_aud_m1_s2_t'), tr('um_aud_m1_s2_d'), tr('um_aud_m1_s2_v'), 'audit'],
                [tr('um_aud_m1_s3_t'), tr('um_aud_m1_s3_d'), tr('um_aud_m1_s3_v'), 'status'],
                [tr('um_aud_m1_s4_t'), tr('um_aud_m1_s4_d'), tr('um_aud_m1_s4_v'), 'table'],
            ]],
            [tr('ncr'), 'ncr/index.php', tr('um_aud_m2_desc'), [
                [tr('um_aud_m2_s1_t'), tr('um_aud_m2_s1_d'), tr('um_aud_m2_s1_v'), 'table'],
                [tr('um_aud_m2_s2_t'), tr('um_aud_m2_s2_d'), tr('um_aud_m2_s2_v'), 'ncr'],
                [tr('um_aud_m2_s3_t'), tr('um_aud_m2_s3_d'), tr('um_aud_m2_s3_v'), 'fields'],
                [tr('um_aud_m2_s4_t'), tr('um_aud_m2_s4_d'), tr('um_aud_m2_s4_v'), 'status'],
            ]],
            [tr('traceability'), 'traceability/index.php', tr('um_aud_m3_desc'), [
                [tr('um_aud_m3_s1_t'), tr('um_aud_m3_s1_d'), tr('um_aud_m3_s1_v'), 'search'],
                [tr('um_aud_m3_s2_t'), tr('um_aud_m3_s2_d'), tr('um_aud_m3_s2_v'), 'search'],
                [tr('um_aud_m3_s3_t'), tr('um_aud_m3_s3_d'), tr('um_aud_m3_s3_v'), 'search'],
                [tr('um_aud_m3_s4_t'), tr('um_aud_m3_s4_d'), tr('um_aud_m3_s4_v'), 'table'],
            ]],
            [tr('reports'), 'reports/index.php', tr('um_aud_m4_desc'), [
                [tr('um_aud_m4_s1_t'), tr('um_aud_m4_s1_d'), tr('um_aud_m4_s1_v'), 'table'],
                [tr('um_aud_m4_s2_t'), tr('um_aud_m4_s2_d'), tr('um_aud_m4_s2_v'), 'search'],
                [tr('um_aud_m4_s3_t'), tr('um_aud_m4_s3_d'), tr('um_aud_m4_s3_v'), 'report'],
                [tr('um_aud_m4_s4_t'), tr('um_aud_m4_s4_d'), tr('um_aud_m4_s4_v'), 'report'],
            ]],
            [tr('um_aud_m5_title'), 'production/batches.php', tr('um_aud_m5_desc'), [
                [tr('um_aud_m5_s1_t'), tr('um_aud_m5_s1_d'), tr('um_aud_m5_s1_v'), 'table'],
                [tr('um_aud_m5_s2_t'), tr('um_aud_m5_s2_d'), tr('um_aud_m5_s2_v'), 'table'],
                [tr('um_aud_m5_s3_t'), tr('um_aud_m5_s3_d'), tr('um_aud_m5_s3_v'), 'report'],
            ]],
            [tr('um_aud_m6_title'), 'suppliers/index.php', tr('um_aud_m6_desc'), [
                [tr('um_aud_m6_s1_t'), tr('um_aud_m6_s1_d'), tr('um_aud_m6_s1_v'), 'table'],
                [tr('um_aud_m6_s2_t'), tr('um_aud_m6_s2_d'), tr('um_aud_m6_s2_v'), 'table'],
                [tr('um_aud_m6_s3_t'), tr('um_aud_m6_s3_d'), tr('um_aud_m6_s3_v'), 'notice'],
            ]],
        ],
    ],
];

if (!isset($roles[$role])) {
    http_response_code(404);
    $role = 'qa';
}
$data = $roles[$role];
$manualReturn = BASE_URL . '/user_manual.php?role=' . rawurlencode($role);
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function manual_visual($kind, $title, $module) {
    $safe = h($title);
    $rows = [
        'dashboard' => [tr('um_svg_dashboard_1'), tr('um_svg_dashboard_2'), tr('um_svg_dashboard_3'), tr('um_svg_dashboard_4')],
        'cards' => [tr('um_svg_cards_1'), tr('um_svg_cards_2'), tr('um_svg_cards_3'), tr('um_svg_cards_4')],
        'attention' => [tr('um_svg_attention_1'), tr('um_svg_attention_2'), tr('um_svg_attention_3')],
        'ccp' => [tr('um_svg_ccp_1'), tr('um_svg_ccp_2'), tr('um_svg_ccp_3'), tr('um_svg_ccp_4')],
        'fields' => [tr('um_svg_fields_1'), tr('um_svg_fields_2'), tr('um_svg_fields_3')],
        'save' => [tr('um_svg_save_1'), tr('um_svg_save_2')],
        'result' => [tr('um_svg_result_1'), tr('um_svg_result_2'), tr('um_svg_result_3'), tr('um_svg_result_4')],
        'table' => [tr('um_svg_table_1'), tr('um_svg_table_2'), tr('um_svg_table_3'), tr('um_svg_table_4')],
        'link' => [tr('um_svg_link_1'), tr('um_svg_link_2'), tr('um_svg_link_3'), tr('um_svg_link_4')],
        'status' => [tr('um_svg_status_1'), tr('um_svg_status_2'), tr('um_svg_status_3'), tr('um_svg_status_4')],
        'materials' => [tr('um_svg_materials_1'), tr('um_svg_materials_2'), tr('um_svg_materials_3'), tr('um_svg_materials_4')],
        'supplier' => [tr('um_svg_supplier_1'), tr('um_svg_supplier_2'), tr('um_svg_supplier_3'), tr('um_svg_supplier_4')],
        'ncr' => [tr('um_svg_ncr_1'), tr('um_svg_ncr_2'), tr('um_svg_ncr_3'), tr('um_svg_ncr_4')],
        'audit' => [tr('um_svg_audit_1'), tr('um_svg_audit_2'), tr('um_svg_audit_3'), tr('um_svg_audit_4')],
        'search' => [tr('um_svg_search_1'), tr('um_svg_search_2')],
        'report' => [tr('um_svg_report_1'), tr('um_svg_report_2'), tr('um_svg_report_3'), tr('um_svg_report_4')],
        'batch' => [tr('um_svg_batch_1'), tr('um_svg_batch_2'), tr('um_svg_batch_3')],
        'notice' => [tr('um_svg_notice_1'), tr('um_svg_notice_2'), tr('um_svg_notice_3')],
    ];
    $items = $rows[$kind] ?? $rows['table'];
    $svg = '<svg class="manual-shot" viewBox="0 0 760 300" role="img" aria-label="'.h(tr('manual_visual_aria', ['{title}' => $title])).'">';
    $svg .= '<rect x="1" y="1" width="758" height="298" rx="12" fill="#f4f6f9" stroke="#dce1e8"/>';
    $svg .= '<rect x="1" y="1" width="758" height="38" rx="12" fill="#0b1626"/><circle cx="22" cy="20" r="5" fill="#6a9b33"/><text x="40" y="25" fill="#fff" font-size="14" font-family="Arial">SafeLog</text><text x="735" y="25" fill="#dce1e8" font-size="11" text-anchor="end" font-family="Arial">'.h(tr('manual_svg_badge')).'</text>';
    $svg .= '<rect x="15" y="53" width="130" height="230" rx="6" fill="#142640"/>';
    foreach ([tr('dashboard'), tr('nav_daily_work'), tr('nav_quality_audit'), tr('reports')] as $i=>$nav) {
        $yy=82+$i*43;
        $svg .= '<rect x="25" y="'.($yy-15).'" width="110" height="28" rx="4" fill="'.($i===1?'#1f5fbf':'#142640').'"/><text x="35" y="'.$yy.'" fill="#e7edf6" font-size="11" font-family="Arial">'.h($nav).'</text>';
    }
    $svg .= '<text x="165" y="75" fill="#0f1b2d" font-size="17" font-weight="bold" font-family="Arial">'.$safe.'</text>';
    $y=105;
    foreach (array_slice($items,0,4) as $i=>$item) {
        $yy=$y+$i*39;
        $svg .= '<rect x="165" y="'.$yy.'" width="565" height="29" rx="5" fill="#fff" stroke="#dce1e8"/>';
        $svg .= '<circle cx="181" cy="'.($yy+14).'" r="8" fill="#e4eff8"/><text x="181" y="'.($yy+18).'" text-anchor="middle" fill="#164e7a" font-size="10" font-family="Arial">'.($i+1).'</text>';
        $svg .= '<text x="198" y="'.($yy+18).'" fill="#33415a" font-size="12" font-family="Arial">'.h($item).'</text>';
    }
    $svg .= '<rect x="165" y="265" width="565" height="1" fill="#dce1e8"/><text x="165" y="282" fill="#5b6678" font-size="10" font-family="Arial">'.h(tr('manual_svg_note')).'</text></svg>';
    return $svg;
}
?>
<!DOCTYPE html>
<html lang="<?= h($currentLang ?? 'en') ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(tr('manual_page_title', ['{role}' => $data['title']])) ?></title>
<link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=8">
<style>
.manual-wrap{max-width:1120px;margin:0 auto;padding:28px 22px 60px}
.manual-top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:26px;flex-wrap:wrap}
.manual-brand{display:flex;align-items:center;gap:10px;color:var(--ink);text-decoration:none;font-weight:700}
.manual-brand img{width:38px;height:38px}
.manual-hero{background:#fff;border:1px solid var(--line);border-radius:10px;padding:28px;display:flex;gap:20px;align-items:center;margin-bottom:24px}
.manual-hero-icon{width:64px;height:64px;display:grid;place-items:center;border-radius:10px;background:#e4eff8;color:var(--blue);font-size:28px;flex:none}
.manual-hero h1{font-size:1.65rem;margin:0 0 6px}
.manual-hero p{color:var(--muted);margin:0}
.manual-index{background:#fff;border:1px solid var(--line);border-radius:10px;padding:20px;margin-bottom:26px}
.manual-index a{display:inline-block;margin:6px 12px 6px 0;text-decoration:none;font-size:.9rem}
.manual-module{scroll-margin-top:18px;margin:28px 0}
.manual-module-head{display:flex;justify-content:space-between;align-items:start;gap:12px;margin-bottom:12px}
.manual-module h2{font-size:1.25rem;margin:0 0 4px}
.manual-module-head p{color:var(--muted);margin:0}
.manual-step{background:#fff;border:1px solid var(--line);border-radius:9px;padding:18px;margin:12px 0;display:grid;grid-template-columns:1fr;gap:12px}
.manual-step-top{display:flex;gap:12px;align-items:flex-start}
.manual-number{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#e4eff8;color:#164e7a;font-weight:700;flex:none}
.manual-step h3{font-size:1rem;margin:3px 0 5px}
.manual-step p{margin:0;color:#4e5b70;line-height:1.6}
.manual-shot{display:block;width:100%;height:auto;border:1px solid #dce1e8;border-radius:7px;background:#f4f6f9}
.manual-note{background:#fff3d6;border:1px solid #ebd08a;border-left:4px solid #c98a00;padding:12px 14px;border-radius:6px;color:#6b4600;font-size:.9rem}
@media(max-width:640px){.manual-wrap{padding:18px 12px 40px}.manual-hero{padding:20px;align-items:flex-start}.manual-hero h1{font-size:1.3rem}.manual-module-head{display:block}.manual-step{padding:13px}}
@media print{.manual-top .btn,.manual-top select,.manual-index{display:none!important}.manual-wrap{max-width:none;padding:0}.manual-step{break-inside:avoid}.manual-module{break-before:auto}}
</style>
</head>
<body>
<main class="manual-wrap">
  <header class="manual-top">
    <a class="manual-brand" href="<?= BASE_URL ?>/login.php"><img src="<?= BASE_URL ?>/assets/images/logo-128.png" alt="SafeLog"><span>SafeLog <small class="text-muted fw-normal">/ <?= h(tr('user_manual')) ?></small></span></a>
    <div class="d-flex gap-2 align-items-center flex-wrap">
      <select class="form-select form-select-sm" style="width:auto" aria-label="<?= h(tr('language')) ?>" onchange="if(this.value) window.location.href=this.value">
        <option value="<?= h(lang_url('en', $manualReturn)) ?>" <?= $currentLang==='en'?'selected':'' ?>>English</option>
        <option value="<?= h(lang_url('ms', $manualReturn)) ?>" <?= $currentLang==='ms'?'selected':'' ?>>Bahasa Melayu</option>
        <option value="<?= h(lang_url('zh', $manualReturn)) ?>" <?= $currentLang==='zh'?'selected':'' ?>>中文</option>
      </select>
      <button class="btn btn-sm btn-outline-primary" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i><?= h(tr('print_manual')) ?></button>
      <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/login.php"><i class="bi bi-arrow-left me-1"></i><?= h(tr('back_to_login')) ?></a>
    </div>
  </header>

  <section class="manual-hero">
    <div class="manual-hero-icon"><i class="bi <?= h($data['icon']) ?>"></i></div>
    <div><div class="text-uppercase small fw-semibold text-primary mb-1"><?= h(tr('manual_role_guide')) ?></div>
      <h1><?= h(tr('manual_hero_title', ['{role}' => $data['title']])) ?></h1>
      <p><?= h($data['subtitle']) ?></p>
    </div>
  </section>

  <section class="manual-index">
    <h2 class="h6 fw-bold mb-2"><i class="bi bi-list-ul me-2"></i><?= h(tr('manual_contents')) ?></h2>
    <?php foreach ($data['modules'] as $i => $module): ?>
      <a href="#module-<?= $i ?>"><?= h($module[0]) ?></a>
    <?php endforeach; ?>
  </section>

  <div class="manual-note mb-4"><strong><?= h(tr('manual_before_begin_label')) ?></strong> <?= h(tr('manual_before_begin_text')) ?></div>

  <?php foreach ($data['modules'] as $i => $module): ?>
    <section class="manual-module" id="module-<?= $i ?>">
      <div class="manual-module-head">
        <div><h2><?= ($i+1) ?>. <?= h($module[0]) ?></h2><p><?= h($module[2]) ?></p></div>
        <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/<?= h($module[1]) ?>"><?= h(tr('open_module')) ?> <i class="bi bi-box-arrow-up-right ms-1"></i></a>
      </div>
      <?php foreach ($module[3] as $j => $step): ?>
        <article class="manual-step">
          <div class="manual-step-top">
            <span class="manual-number"><?= $j+1 ?></span>
            <div><h3><?= h($step[0]) ?></h3><p><?= h($step[1]) ?></p></div>
          </div>
          <div><div class="small text-muted fw-semibold mb-2"><?= h(tr('visual_guide')) ?>: <?= h($step[2]) ?></div><?= manual_visual($step[3], $step[2], $module[0]) ?></div>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>

  <footer class="text-center text-muted small mt-5 pt-4 border-top">
    <?= h(tr('manual_footer', ['{role}' => $data['title']])) ?>
  </footer>
</main>
</body>
</html>
