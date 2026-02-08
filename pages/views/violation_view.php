<?php
// views/violation_view.php
$u = current_user();

if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('csrf_token')) {
    if (session_status() !== PHP_SESSION_ACTIVE)
        session_start();
    if (empty($_SESSION['csrf']))
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    function csrf_token()
    {
        return $_SESSION['csrf'];
    }
}
if (!function_exists('redirect')) {
    function redirect($path, array $qs = [])
    {
        $q = $qs ? ('?' . http_build_query($qs)) : '';
        header('Location: ' . $path . $q);
        exit;
    }
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0)
    redirect('../../index.php?page=inbox');

// تحميل السجل + اسم المنشئ
if (!empty($_GET['test'])) {
    // ==== Test values if ?test is set ====
    $violation = [
        'id' => 123,
        'form_no' => 'TST-001',
        'branch_no' => 'BR-TEST',
        'branch_manager' => 'أحمد التجريبي',
        'violation_date' => '2025-01-01',
        'violation_time' => '09:00:00',
        'violation_type' => 'شفهي',
        'content' => 'محتوى تجريبي للمخالفة',
        'violator' => 'موظف تجريبي',
        'resolution' => 'إجراء حل تجريبي',
        'results' => 'نتائج تجريبية',
        'objection' => 'اعتراض تجريبي',
        'created_at' => '2025-01-01 09:01:01',
        'created_by_name' => 'المنشئ التجريبي',
        'creator_role' => 'HR'
    ];
    $attachments = [
        [
            'filename' => 'testfile.pdf',
            'filepath' => 'testfile.pdf'
        ],
        [
            'filename' => 'testimage.jpg',
            'filepath' => 'testimage.jpg'
        ]
    ];
} else {
    $stmt = $conn->prepare(
        "SELECT v.*, u.fullname AS created_by_name, u.role AS creator_role
         FROM violations v
         LEFT JOIN users u ON u.id = v.user_id
         WHERE v.id = ?"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $violation = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$violation)
        redirect('../../index.php?page=inbox');

    $att_stmt = $conn->prepare(
        "SELECT id, filename, filepath FROM violation_attachments WHERE violation_id = ?"
    );
    $att_stmt->bind_param('i', $id);
    $att_stmt->execute();
    $attachments = $att_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $att_stmt->close();
}

// عناوين وظيفية عربية اختيارية
$convertENjobTitleToAR = $convertENjobTitleToAR ?? [
    'CEO' => 'الرئيس التنفيذي',
    'COAO' => 'العمليات الإدارية',
    'SEC' => 'السكرتارية',
    'QM' => 'ضمان الجودة',
    'CMO' => 'الرئيس التسويقي',
    'CTO' => 'الرئيس التقني',
    'HR' => 'الموارد البشرية',
    'DFA' => 'المالية'
];
$creatorJob = $convertENjobTitleToAR[$violation['creator_role'] ?? ''] ?? ($violation['creator_role'] ?? '');

// كود تسلسلي مبسّط (حسب السنة وإجمالي السجلات حتى هذا)
$ts = strtotime($violation['created_at']);
$yearStart = date('Y-01-01 00:00:00', $ts);
$nextYearStart = date('Y-01-01 00:00:00', strtotime('+1 year', $ts));
$currId = (int) $violation['id'];

$msgYEAR = (int) date('Y', $ts);
$msgMONTH = (int) date('m', $ts);
$msgDAY = (int) date('d', $ts);

if (!empty($_GET['test'])) {
    $ser = 1;
} else {
    $ser_q = $conn->prepare(
        "SELECT COUNT(*) AS serial
         FROM violations
         WHERE created_at >= ? AND created_at < ?
           AND (created_at < ? OR (created_at = ? AND id <= ?))"
    );
    $ser_q->bind_param('ssssi', $yearStart, $nextYearStart, $violation['created_at'], $violation['created_at'], $currId);
    $ser_q->execute();
    $ser = (int) ($ser_q->get_result()->fetch_assoc()['serial'] ?? 0);
    $ser_q->close();
}
$serial_code = str_pad($ser, 4, '0', STR_PAD_LEFT) . '/' . date('Y', $ts);
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
    <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
    <title><?= e('مخالفة #' . $violation['id'] . ' - ' . $serial_code) ?></title>
    <style>
        h6 {
            line-height: 25px;
        }

        .print {
            display: none;
        }

        @media print {

            .topbar,
            .no-print {
                display: none !important;
            }

            .print {
                display: block !important;
            }

            @page {
                size: A4;
                margin: 0
            }

            .page {
                position: relative;
                width: 210mm;
                height: 284mm;
            }

            .page img {
                width: 100%;
                height: 100%;
            }

            h6 {
                line-height: 26px;
            }

            .v_id {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 26mm;
                right: 90mm;
                width: 50mm;
                text-align: center;
            }

            .v_year {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 29mm;
                right: 15%;
                width: 50mm;
                text-align: center;
            }

            .v_month {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 29mm;
                right: 7.5%;
                width: 50mm;
                text-align: center;
            }

            .v_day {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 29mm;
                right: 3%;
                width: 50mm;
                text-align: center;
            }

            .v_content {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 74mm;
                right: 15%;
                width: 134.25mm;
                text-align: right;
                height: 26mm;
            }

            .v_results {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 106mm;
                right: 15%;
                width: 135mm;
                text-align: right;
                height: 25mm;
            }

            .v_resolution {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 140mm;
                right: 15%;
                width: 134mm;
                text-align: right;
                height: 14mm;
            }

            .v_objection {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 161mm;
                right: 15%;
                width: 135mm;
                text-align: right;
                height: 83mm;
            }
        }
    </style>
</head>

<body>
    <!-- Print mount (optional background) -->
    <div id="print-root" class="print">
        <div class="page">
            <!-- Uncomment and provide background form image if available -->
            <!-- <img src="./views/pages/violation_form_page-0001.jpg" alt=""> -->
            <h6 class="v_id"><?= e($violation['id']) ?></h6>
            <h6 class="v_year"><?= e($msgYEAR) ?></h6>
            <h6 class="v_month"><?= e($msgMONTH) ?></h6>
            <h6 class="v_day"><?= e($msgDAY) ?></h6>
            <h6 class="v_content"><?= e($violation['content']) ?></h6>
            <h6 class="v_results"><?= e($violation['results']) ?></h6>
            <h6 class="v_resolution"><?= e($violation['resolution']) ?></h6>
            <h6 class="v_objection"><?= e($violation['objection']) ?></h6>
        </div>
    </div>

    <div class="container no-print">
        <div class="topbar no-print">
            <div><strong>سجل مخالفة</strong></div>
            <nav>
                <a href="../../index.php?page=dashboard">الرئيسية</a>
                <a href="../../index.php?page=inbox">الوارد</a>
                <a href="../../index.php?page=sent">الصادر</a>
                <a class="btn" href="../../index.php?action=logout">تسجيل الخروج</a>
                <button class="btn" type="button" onclick="window.print()">🖨 طباعة</button>
                <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
            </nav>
        </div>

        <div class="card">
            <p class="small">
                <b>الرقم التسلسلي:</b> <?= e($violation['id']) ?> ·
                <b>التاريخ:</b> <?= e($violation['created_at']) ?> ·
                <b>المنشئ:</b> <?= e($violation['created_by_name'] ?? '-') ?>
                <?= $creatorJob ? '— ' . e($creatorJob) : '' ?>
            </p>
            <div class="line"></div>

            <h3>رقم النموذج:</h3>
            <h6><?= e($violation['form_no']) ?></h6>
            <div class="line gray"></div>
            <h3>رقم الفرع:</h3>
            <h6><?= e($violation['branch_no']) ?></h6>
            <div class="line gray"></div>
            <h3>مدير الفرع:</h3>
            <h6><?= e($violation['branch_manager']) ?></h6>
            <div class="line gray"></div>
            <h3>تاريخ المخالفة:</h3>
            <h6><?= e($violation['violation_date']) ?></h6>
            <div class="line gray"></div>
            <h3>وقت المخالفة:</h3>
            <h6><?= e($violation['violation_time']) ?></h6>
            <div class="line gray"></div>
            <h3>نوع المخالفة:</h3>
            <h6><?= e($violation['violation_type']) ?></h6>
            <div class="line gray"></div>
            <h3>محتوى المخالفة:</h3>
            <h6><?= e($violation['content']) ?></h6>
            <div class="line gray"></div>
            <h3>المتسبب:</h3>
            <h6><?= e($violation['violator']) ?></h6>
            <div class="line gray"></div>
            <h3>إجراء الحل:</h3>
            <h6><?= e($violation['resolution']) ?></h6>
            <div class="line gray"></div>
            <h3>النتائج:</h3>
            <h6><?= e($violation['results']) ?></h6>
            <div class="line gray"></div>
            <h3>الإعتراض:</h3>
            <h6><?= e($violation['objection']) ?></h6>
        </div>

        <?php if (!empty($attachments)): ?>
            <div class="card" style="margin-top:20px;">
                <h3><?= e(t('attachments')) ?>:</h3>
                <ul style="list-style:none;padding-left:0;">
                    <?php foreach ($attachments as $att):
                        $fileUrl = "../uploads/docs/" . $att['filepath'];
                        $ext = strtolower(pathinfo($att['filename'], PATHINFO_EXTENSION));
                        ?>
                        <li style="margin-bottom:15px;">
                            <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                                <div>📎 <a href="<?= $fileUrl ?>" target="_blank"><?= e($att['filename']) ?></a></div>
                                <div style="margin-top:5px;"><img src="<?= $fileUrl ?>" alt="<?= e($att['filename']) ?>"
                                        style="max-width:100%;border:1px solid #ccc;border-radius:6px;"></div>
                            <?php elseif ($ext === 'pdf'): ?>
                                <div>📎 <a href="<?= $fileUrl ?>" target="_blank"><?= e($att['filename']) ?></a></div>
                            <?php else: ?>
                                <div>📎 <a href="<?= $fileUrl ?>" target="_blank"><?= e($att['filename']) ?></a></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>