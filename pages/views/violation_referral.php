<?php
// views/violation_referral_view.php
// عرض سجل واحد من جدول violation_referral + مرفقاته

// If this view can be called directly, enable auth/lang bootstrap as needed.

error_reporting(E_ALL); // For debugging
ini_set('display_errors', '1');
if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

$u = current_user(); // assumes this helper exists and returns current user array/object

// CSRF fallback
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

// require $conn (mysqli) to be available in scope
if (!isset($conn) || !($conn instanceof mysqli)) {
    // You might want to throw or redirect if $conn not available.
    die('Database connection not found.');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0)
    redirect('../../index.php?page=inbox');

// Load the referral and creator name (use proper table name violation_referral)
$stmt = $conn->prepare(
    "SELECT vr.*, u.fullname AS created_by_name, u.role AS creator_role
     FROM violation_referral vr
     LEFT JOIN users u ON u.id = vr.user_id
     WHERE vr.id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$vr = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$vr)
    redirect('../../index.php?page=inbox');

// Attachments: use dedicated attachments table name violation_referral_attachments
$att_stmt = $conn->prepare(
    "SELECT id, filename, filepath FROM violation_referral_attachments WHERE violation_id = ?"
);
$att_stmt->bind_param('i', $id);
$att_stmt->execute();
$attachments = $att_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$att_stmt->close();

// Optional Arabic job title map
$convertENjobTitleToAR = $convertENjobTitleToAR ?? [
    'CEO' => 'الرئيس التنفيذي لمؤسسة شعاع الشروق المتميزة',
    'COAO' => 'العمليات الإدارية',
    'SEC' => 'الالسكرتارية',
    'QM' => 'ضمان الجودة',
    'CMO' => 'الرئيس التسويقي',
    'CTO' => 'الرئيس التقني',
    'HR' => 'الموارد البشرية',
    'DFA' => 'المالية'
];
$creatorJob = $convertENjobTitleToAR[$vr['creator_role'] ?? ''] ?? ($vr['creator_role'] ?? '');
$creatorName = $vr['created_by_name'] ?? ($vr['created_by'] ?? '—'); // fallback

// serial generation per year
$ts = strtotime($vr['created_at']);
$yearStart = date('Y-01-01 00:00:00', $ts);
$nextYearStart = date('Y-01-01 00:00:00', strtotime('+1 year', $ts));
$currId = (int) $vr['id'];

$msgYEAR = (int) date('Y', $ts);
$msgMONTH = (int) date('m', $ts);
$msgDAY = (int) date('d', $ts);

$ser_q = $conn->prepare(
    "SELECT COUNT(*) AS serial
     FROM violation_referral
     WHERE created_at >= ? AND created_at < ?
       AND (created_at < ? OR (created_at = ? AND id <= ?))"
);
$ser_q->bind_param('ssssi', $yearStart, $nextYearStart, $vr['created_at'], $vr['created_at'], $currId);
$ser_q->execute();
$ser = (int) ($ser_q->get_result()->fetch_assoc()['serial'] ?? 0);
$ser_q->close();
$serial_code = str_pad($ser, 4, '0', STR_PAD_LEFT) . '/' . date('Y', $ts);

// helper to create safe download url for attachments
function attachment_url($attachment_id)
{
    // A download handler script is recommended: download_attachment.php?id=#
    return '/download_attachment.php?id=' . (int) $attachment_id;
}
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
    <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
    <title><?= e('إحالة مخالفة #' . $vr['id'] . ' - ' . $serial_code) ?></title>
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

            /* Print area content variables */
            .pa_id {
                color: black;
                position: absolute;
                font-size: 10px;
                top: 30mm;
                right: 90mm;
                width: 50mm;
                text-align: center;
            }

            .pa_year {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 29mm;
                right: 15%;
                width: 50mm;
                text-align: center;
            }

            .pa_month {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 29mm;
                right: 7.5%;
                width: 50mm;
                text-align: center;
            }

            .pa_day {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 29mm;
                right: 3%;
                width: 50mm;
                text-align: center;
            }

            .pa_title {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 74mm;
                right: 15%;
                width: 134.25mm;
                text-align: right;
                height: 26mm;
            }

            .pa_brief {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 106mm;
                right: 15%;
                width: 135mm;
                text-align: right;
                height: 25mm;
            }

            .pa_location {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 140mm;
                right: 15%;
                width: 134mm;
                text-align: right;
                height: 14mm;
            }

            .pa_direct_impacts {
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
    <div id="print-root" class="print">
        <div class="page">
            <img src="pages/views/pages/نموذج تحليل مشكلة (1)_page-0001.jpg" alt="">
            <h6 class="pa_id">إ.م.<?= e($vr['id']) ?></h6>
            <h6 class="pa_year"><?= e($msgYEAR) ?></h6>
            <h6 class="pa_month"><?= e($msgMONTH) ?></h6>
            <h6 class="pa_day"><?= e($msgDAY) ?></h6>
            <h6 class="pa_title"><?= e($vr['title'] ?? '') ?></h6>
            <h6 class="pa_brief"><?= e($vr['brief'] ?? '') ?></h6>
            <h6 class="pa_location"><?= e($vr['location'] ?? '') ?></h6>
            <h6 class="pa_direct_impacts"><?= e($vr['direct_impacts'] ?? '') ?></h6>
        </div>
    </div>

    <div class="container no-print">
        <div class="topbar no-print">
            <div><strong>إحالة مخالفة</strong></div>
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
                <b>الرقم التسلسلي:</b> <?= e($serial_code) ?> ·
                <b>التاريخ:</b> <?= e($vr['created_at']) ?>
            </p>

            <div class="line"></div>

            <h3>كتب بواسطة: <?= e($vr['created_by_name']) ?> <?= $creatorJob ? '(' . e($creatorJob) . ')' : '' ?></h3>
        </div>

        <div class="card" style="margin-top:20px;">
            <h3>عنوان إحالة المخالفة (Title)</h3>
            <p><?= nl2br(e($vr['title'] ?? '')) ?></p>
        </div>

        <div class="card" style="margin-top:20px;">
            <h3>ملخص المشكلة/المخالفة (Brief)</h3>
            <p><?= nl2br(e($vr['brief'] ?? '')) ?></p>
        </div>

        <div class="card" style="margin-top:20px;">
            <h3>موقع الحدوث (Location)</h3>
            <p><?= nl2br(e($vr['location'] ?? '')) ?></p>
        </div>

        <div class="card" style="margin-top:20px;">
            <h3>التأثيرات المباشرة (Direct Impacts)</h3>
            <p><?= nl2br(e($vr['direct_impacts'] ?? '')) ?></p>
        </div>

        <?php if ($attachments): ?>
            <div class="card" style="margin-top:20px;">
                <h3><?= e(t('attachments')) ?>:</h3>
                <ul style="list-style:none;padding-left:0;">
                    <?php foreach ($attachments as $att):
                        $fileUrl = attachment_url($att['id']);
                        $ext = strtolower(pathinfo($att['filename'], PATHINFO_EXTENSION));
                        $safeName = e($att['filename']);
                        ?>
                        <li style="margin-bottom:15px;">
                            <div>📎 <a href="<?= $fileUrl ?>" target="_blank" rel="noopener noreferrer"><?= $safeName ?></a>
                            </div>
                            <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                                <div style="margin-top:5px;">
                                    <!-- show thumbnail served through download script or dedicated thumbnail endpoint -->
                                    <img src="<?= $fileUrl ?>&preview=1" alt="<?= $safeName ?>"
                                        style="max-width:100%;border:1px solid #ccc;border-radius:6px;">
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>