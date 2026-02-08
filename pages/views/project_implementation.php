<?php
// pages/views/project_implementation.php - View for Project Implementation Documents

$u = current_user();
if (!$u)
    redirect('../../index.php?page=login');

if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}


$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    redirect('../../index.php?page=documents&error=' . urlencode('معرف الوثيقة غير صحيح'));
}

// Get project implementation details
$stmt = $conn->prepare("
    SELECT p.*, u.fullname as creator_name, u.role as creator_role 
    FROM project_implementations p 
    LEFT JOIN users u ON u.id = p.user_id 
    WHERE p.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$project) {
    redirect('../../index.php?page=documents&error=' . urlencode('الوثيقة غير موجودة'));
}

// Check permissions
$allowed_roles = ['CEO', 'CTO', 'PM', 'HR'];
if (!in_array($u['role'], $allowed_roles) && $project['user_id'] != $u['id']) {
    redirect('../../index.php?page=dashboard&error=' . urlencode('غير مصرح لك بعرض هذه الوثيقة'));
}

// Get attachments
$stmt = $conn->prepare("
    SELECT * FROM project_implementation_attachments 
    WHERE project_id = ? ORDER BY uploaded_at DESC
");
$stmt->bind_param('i', $id);
$stmt->execute();
$attachments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Status translations
$status_labels = [
    'DRAFT' => 'مسودة',
    'PENDING' => 'قيد المراجعة',
    'APPROVED' => 'معتمد',
    'REJECTED' => 'مرفوض',
    'COMPLETED' => 'مكتمل'
];

$status_colors = [
    'DRAFT' => '#6b7280',
    'PENDING' => '#f59e0b',
    'APPROVED' => '#10b981',
    'REJECTED' => '#ef4444',
    'COMPLETED' => '#3b82f6'
];

?>
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
    <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
    <title><?= e($project['project_name']) ?> - وثيقة تنفيذ مشروع</title>

    <style>
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 16px;
            font-weight: 600;
            font-size: 12px;
            color: white;
            margin: 8px 0;
        }

        .field-group {
            margin-bottom: 16px;
        }

        .field-label {
            font-weight: 600;
            margin-bottom: 4px;
            display: block;
            color: #abadb0ff;
        }

        .field-value {
            /* background: #f9fafb; */
            padding: 12px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            line-height: 1.5;
        }

        .attachments-list {
            margin-top: 16px;
        }

        .attachment-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            /* background: #f9fafb; */
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            margin-bottom: 8px;
        }

        .attachment-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .attachment-name {
            font-weight: 500;
        }

        .attachment-meta {
            font-size: 12px;
            color: #6b7280;
        }

        @media print {

            .topbar,
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="topbar">
            <div><strong>🚀 <?= e($project['project_name']) ?></strong></div>
            <nav>
                <a href="../../index.php?page=dashboard">الرئيسية</a>
                <a href="../../index.php?page=inbox">الوارد</a>
                <a href="../../index.php?page=sent">الصادر</a>
                <a href="../../index.php?page=documents">المستندات</a>
                <a class="btn" href="../../index.php?action=logout">تسجيل الخروج</a>
                <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
            </nav>
        </div>

        <div class="card">
            <h1>🚀 وثيقة تنفيذ مشروع</h1>
            <div class="line"></div>

            <h2><?= e($project['project_name']) ?></h2>
            <span class="status-badge" style="background-color: <?= $status_colors[$project['status']] ?>">
                <?= $status_labels[$project['status']] ?>
            </span>

            <!-- Document metadata -->
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin: 20px 0; padding: 16px; border: 1px solid #e5e7eb; border-radius: 6px;">
                <div>
                    <div style="font-size: 12px; color: #6b7280;">منشئ الوثيقة</div>
                    <div style="font-weight: 600;"><?= e($project['creator_name']) ?></div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #6b7280;">المنصب</div>
                    <div style="font-weight: 600;"><?= e($project['creator_role']) ?></div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #6b7280;">تاريخ الإنشاء</div>
                    <div style="font-weight: 600;"><?= date('Y-m-d', strtotime($project['created_at'])) ?></div>
                </div>
            </div>

            <!-- Page 1 - Basic Information -->
            <h3 style="color: #3b82f6; margin: 24px 0 16px 0;">📋 المعلومات الأساسية</h3>

            <div class="field-group">
                <span class="field-label">• اسم المشروع:</span>
                <div class="field-value"><?= e($project['project_name']) ?></div>
            </div>

            <div class="field-group">
                <span class="field-label">• الهدف من المشروع:</span>
                <div class="field-value"><?= nl2br(e($project['objective'])) ?></div>
            </div>

            <div class="field-group">
                <span class="field-label">• المسؤول\المشرف:</span>
                <div class="field-value"><?= e($project['supervisor']) ?></div>
            </div>

            <div class="field-group">
                <span class="field-label">• الأدوات المستخدمة:</span>
                <div class="field-value"><?= $project['tools_used'] ? nl2br(e($project['tools_used'])) : 'غير محدد' ?>
                </div>
            </div>

            <!-- Page 2 - Implementation Details -->
            <h3 style="color: #3b82f6; margin: 24px 0 16px 0;">⏰ تفاصيل التنفيذ والنتائج</h3>

            <div class="field-group">
                <span class="field-label">• فترة التنفيذ الزمنية:</span>
                <div class="field-value">
                    <?= $project['implementation_period'] ? e($project['implementation_period']) : 'غير محدد' ?>
                </div>
            </div>

            <div class="field-group">
                <span class="field-label">• احتياجات تنفيذ المشروع:</span>
                <div class="field-value">
                    <?= $project['project_requirements'] ? nl2br(e($project['project_requirements'])) : 'غير محدد' ?>
                </div>
            </div>

            <div class="field-group">
                <span class="field-label">• النتائج:</span>
                <div class="field-value"><?= $project['results'] ? nl2br(e($project['results'])) : 'غير محدد' ?></div>
            </div>

            <!-- Attachments -->
            <?php if ($attachments): ?>
                <h3 style="color: #3b82f6; margin: 24px 0 16px 0;">📎 المرفقات (<?= count($attachments) ?>)</h3>

                <div class="attachments-list">
                    <?php foreach ($attachments as $attachment): ?>
                        <div class="attachment-item">
                            <div class="attachment-info">
                                <span>📎</span>
                                <div>
                                    <div class="attachment-name"><?= e($attachment['file_name']) ?></div>
                                    <div class="attachment-meta">
                                        <?= number_format($attachment['file_size'] / 1024, 1) ?> KB •
                                        <?= date('Y-m-d H:i', strtotime($attachment['uploaded_at'])) ?>
                                    </div>
                                </div>
                            </div>
                            <a href="<?= e(BASE_URL . '/' . $attachment['file_path']) ?>" target="_blank" class="btn">تحميل</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Action buttons -->
            <div style="margin-top: 24px; display: flex; gap: 12px; align-items: center;" class="no-print">
                <button onclick="window.print()" class="btn primary">🖨️ طباعة</button>
                <a href="../../index.php?page=documents&folder=project_implementations" class="btn">← العودة
                    للمستندات</a>
            </div>
        </div>
    </div>
</body>

</html>