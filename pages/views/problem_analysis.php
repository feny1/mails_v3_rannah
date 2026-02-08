<?php
// views/problem_analysis_view.php
// عرض سجل واحد من جدول problem_analyses + مرفقاته

// ملاحظة: إذا كانت هذه الصفحة تُستدعى مباشرة وليس عبر Router، فعّل auth/lang حسب مسارك.
// 
// 

$u = current_user();

if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

// Fallbacks لو ما كانت الهلببرز محمّلة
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
$stmt = $conn->prepare(
    "SELECT pa.*, u.fullname AS created_by_name, u.role AS creator_role
   FROM problem_analyses pa
   LEFT JOIN users u ON u.id = pa.user_id
   WHERE pa.id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$pa = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pa)
    redirect('../../index.php?page=inbox');

// المرفقات
$att_stmt = $conn->prepare(
    "SELECT id, filename, filepath FROM problem_analysis_attachments WHERE analysis_id = ?"
);
$att_stmt->bind_param('i', $id);
$att_stmt->execute();
$attachments = $att_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$att_stmt->close();

// عناوين وظيفية عربية اختيارية
$convertENjobTitleToAR = $convertENjobTitleToAR ?? [
    'CEO' => 'الرئيس التنفيذي لمؤسسة شعاع الشروق المتميزة',
    'COAO' => 'العمليات الإدارية',
    'SEC' => 'السكرتارية',
    'QM' => 'ضمان الجودة',
    'CMO' => 'الرئيس التسويقي',
    'CTO' => 'الرئيس التقني',
    'HR' => 'الموارد البشرية',
    'DFA' => 'المالية'
];
$creatorJob = $convertENjobTitleToAR[$pa['creator_role'] ?? ''] ?? ($pa['creator_role'] ?? '');

// كود تسلسلي مبسّط (حسب السنة وإجمالي السجلات حتى هذا)
$ts = strtotime($pa['created_at']);
$yearStart = date('Y-01-01 00:00:00', $ts);
$nextYearStart = date('Y-01-01 00:00:00', strtotime('+1 year', $ts));
$currId = (int) $pa['id'];

$msgYEAR = (int) date('Y', $ts);
$msgMONTH = (int) date('m', $ts);
$msgDAY = (int) date('d', $ts);

$ser_q = $conn->prepare(
    "SELECT COUNT(*) AS serial
   FROM problem_analyses
   WHERE created_at >= ? AND created_at < ?
     AND (created_at < ? OR (created_at = ? AND id <= ?))"
);
$ser_q->bind_param('ssssi', $yearStart, $nextYearStart, $pa['created_at'], $pa['created_at'], $currId);
$ser_q->execute();
$ser = (int) ($ser_q->get_result()->fetch_assoc()['serial'] ?? 0);
$ser_q->close();
$serial_code = str_pad($ser, 4, '0', STR_PAD_LEFT) . '/' . date('Y', $ts);
$template_code = 'ت.م/' . $currId;

// function detect_dir($text)
// {
//     return preg_match('/\p{Arabic}/u', (string)$text) ? 'rtl' : 'ltr';
// }
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
    <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
    <title><?= e('تحليل مشكلة #' . $pa['id'] . ' - ' . $serial_code) ?></title>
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

            .pa_id {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 20mm;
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

            .pa_indirect_impacts {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 58mm;
                right: 15%;
                width: 134mm;
                text-align: right;
                height: 83mm;
            }

            .pa_root_causes {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 151mm;
                right: 15%;
                width: 134mm;
                text-align: right;
                height: 88mm;
            }

            .pa_alternatives {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 57mm;
                right: 15%;
                width: 135mm;
                text-align: right;
                height: 82mm;
            }

            .pa_recommendations {
                color: black;
                position: absolute;
                font-size: 15px;
                top: 149mm;
                right: 15%;
                width: 134mm;
                text-align: right;
                height: 96mm;
            }

        }
    </style>
</head>

<body>
    <!-- Print mount -->
    <div id="print-root" class="print">
        <div class="page">
            <img src="https://mails.alrannah.sa/pages/views/pages/نموذج%20تحليل%20مشكلة%20(1)_page-0001.jpg" alt="">
            <h6 class="pa_id"><?= $template_code ?></h6>
            <h6 class="pa_year"><?= $msgYEAR ?></h6>
            <h6 class="pa_month"><?= $msgMONTH ?></h6>
            <h6 class="pa_day"><?= $msgDAY ?></h6>
            <h6 class="pa_title"><?= $pa['title'] ?></h6>
            <h6 class="pa_brief"><?= $pa['brief'] ?></h6>
            <h6 class="pa_location"><?= $pa['location'] ?></h6>
            <h6 class="pa_direct_impacts"><?= $pa['direct_impacts'] ?></h6>
        </div>
        <div class="page">
            <img src="https://mails.alrannah.sa/pages/views/pages/نموذج%20تحليل%20مشكلة%20(1)_page-0002.jpg" alt="">
            <h6 class="pa_year"><?= $msgYEAR ?></h6>
            <h6 class="pa_month"><?= $msgMONTH ?></h6>
            <h6 class="pa_day"><?= $msgDAY ?></h6>
            <h6 class="pa_indirect_impacts"><?= $pa['indirect_impacts'] ?></h6>
            <h6 class="pa_root_causes"><?= $pa['root_causes'] ?></h6>
        </div>
        <div class="page">
            <img src="https://mails.alrannah.sa/pages/views/pages/نموذج%20تحليل%20مشكلة%20(1)_page-0003.jpg" alt="">
            <h6 class="pa_year"><?= $msgYEAR ?></h6>
            <h6 class="pa_month"><?= $msgMONTH ?></h6>
            <h6 class="pa_day"><?= $msgDAY ?></h6>
            <h6 class="pa_alternatives"><?= $pa['alternatives'] ?></h6>
            <h6 class="pa_recommendations"><?= $pa['recommendations'] ?></h6>
        </div>
    </div>

    <div class="container no-print">
        <div class="topbar no-print">
            <div><strong>تحليل مشكلة</strong></div>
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
                <b>الرقم التسلسلي:</b> <?= e($pa['id']) ?> ·
                <b>التاريخ:</b> <?= e($pa['created_at']) ?> ·
                <b>المنشئ:</b> <?= e($pa['created_by_name'] ?? '-') ?> <?= $creatorJob ? '— ' . e($creatorJob) : '' ?>
            </p>

            <div class="line"></div>

            <h3>المشكلة:</h3>
            <h6 id="pa_title"><?= $pa['title'] ?></h6>
            <div class="line gray"></div>
            <h3>نبذة عن المشكلة:</h3>
            <h6 id="pa_brief"><?= $pa['brief'] ?></h6>
            <div class="line gray"></div>
            <h3>موقع المشكلة:</h3>
            <h6 id="pa_location"><?= $pa['location'] ?></h6>
            <div class="line gray"></div>
            <h3>التأثيرات المباشرة للمشكلة:</h3>
            <h6 id="pa_direct_impacts"><?= $pa['direct_impacts'] ?></h6>
            <div class="line gray"></div>
            <h3>التأثيرات الغير مباشرة للمشكلة:</h3>
            <h6 id="pa_indirect_impacts"><?= $pa['indirect_impacts'] ?></h6>
            <div class="line gray"></div>
            <h3>أسباب واقعية للمشكلة:</h3>
            <h6 id="pa_root_causes"><?= $pa['root_causes'] ?></h6>
            <div class="line gray"></div>
            <h3>بدائل ممكنة لحل المشكلة:</h3>
            <h6 id="pa_alternatives"><?= $pa['alternatives'] ?></h6>
            <div class="line gray"></div>
            <h3>التوصيات:</h3>
            <h6 id="pa_recommendations"><?= $pa['recommendations'] ?></h6>


        </div>

        <?php if ($attachments): ?>
            <div class="card" style="margin-top:20px;">
                <h3><?= e(t('attachments')) ?>:</h3>
                <ul style="list-style:none;padding-left:0;">
                    <?php foreach ($attachments as $att):
                        $fileUrl = "https://mails.alrannah.sa/uploads/docs/" . $att['filepath']; // أنشئ سكربت تنزيل للمرفقات الجديدة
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