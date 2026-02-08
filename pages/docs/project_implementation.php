<?php
// pages/docs/project_implementation.php - Project Implementation Document Form
require_once __DIR__ . '/../../functions/configuration/config.php';


$token = bin2hex(random_bytes(10));
$u = current_user();
if (!$u)
    redirect('../../index.php?page=login');

// Check permissions
$allowed_roles = ['CEO', 'CTO', 'PM', 'HR'];
// if (!in_array($u['role'], $allowed_roles)) {
//     redirect('../../index.php?page=dashboard&error=' . urlencode('غير مصرح لك بإنشاء وثائق تنفيذ المشاريع'));
// }

$error_msg = $_GET['error'] ?? '';
$success_msg = $_GET['success'] ?? '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_name = trim($_POST['project_name'] ?? '');
    $objective = trim($_POST['objective'] ?? '');
    $supervisor = trim($_POST['supervisor'] ?? '');
    $tools_used = trim($_POST['tools_used'] ?? '');
    $implementation_period = trim($_POST['implementation_period'] ?? '');
    $project_requirements = trim($_POST['project_requirements'] ?? '');
    $results = trim($_POST['results'] ?? '');
    $status = $_POST['status'] ?? 'DRAFT';

    // Validation
    if (empty($project_name)) {
        $error_msg = 'يرجى إدخال اسم المشروع';
    } elseif (empty($objective)) {
        $error_msg = 'يرجى إدخال هدف المشروع';
    } elseif (empty($supervisor)) {
        $error_msg = 'يرجى إدخال اسم المسؤول أو المشرف';
    } else {
        // Insert project implementation
        $stmt = $conn->prepare("
            INSERT INTO project_implementations 
            (project_name, objective, supervisor, tools_used, implementation_period, project_requirements, results, status, user_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            'ssssssssi',
            $project_name,
            $objective,
            $supervisor,
            $tools_used,
            $implementation_period,
            $project_requirements,
            $results,
            $status,
            $u['id']
        );

        if ($stmt->execute()) {
            $project_id = $conn->insert_id;
            $stmt->close();

            // Handle file uploads
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                $upload_dir = __DIR__ . '/../../uploads/project_implementations/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $uploaded_files = [];
                $file_count = count($_FILES['attachments']['name']);

                for ($i = 0; $i < $file_count; $i++) {
                    if ($_FILES['attachments']['error'][$i] === UPLOAD_ERR_OK) {
                        $file_name = $_FILES['attachments']['name'][$i];
                        $file_tmp = $_FILES['attachments']['tmp_name'][$i];
                        $file_size = $_FILES['attachments']['size'][$i];
                        $file_type = $_FILES['attachments']['type'][$i];

                        // Generate unique filename
                        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
                        $unique_name = uniqid() . '_' . time() . '.' . $file_ext;
                        $file_path = $upload_dir . $unique_name;

                        if (move_uploaded_file($file_tmp, $file_path)) {
                            // Insert attachment record
                            $stmt = $conn->prepare("
                                INSERT INTO project_implementation_attachments 
                                (project_id, file_name, file_path, file_size, file_type) 
                                VALUES (?, ?, ?, ?, ?)
                            ");

                            $relative_path = 'uploads/project_implementations/' . $unique_name;
                            $stmt->bind_param('issis', $project_id, $file_name, $relative_path, $file_size, $file_type);
                            $stmt->execute();
                            $stmt->close();

                            $uploaded_files[] = $file_name;
                        }
                    }
                }
            }

            $success_msg = 'تم إنشاء وثيقة تنفيذ المشروع بنجاح';
            redirect("../../index.php?page=documents&folder=project_implementations&success=" . urlencode($success_msg));
        } else {
            $error_msg = 'حدث خطأ أثناء حفظ الوثيقة: ' . $conn->error;
            $stmt->close();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('project_implementation') ?: 'وثيقة تنفيذ مشروع') ?></title>
    <link rel="shortcut icon" type="image/png" href="<?= e(ASSETS_URL . '/logo.ico') ?>">
    <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
</head>

<body>
    <div class="container">
        <div class="topbar">
            <div><strong>🚀 وثيقة تنفيذ مشروع</strong></div>
            <nav>
                <a href="../../index.php?page=dashboard">الرئيسية</a>
                <a href="../../index.php?page=inbox">الوارد</a>
                <a href="../../index.php?page=sent">الصادر</a>
                <a href="../../index.php?page=documents">المستندات</a>
                <a class="btn" href="../../index.php?action=logout">تسجيل الخروج</a>
                <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
            </nav>
        </div>

        <!-- Messages -->
        <?php if ($error_msg): ?>
            <div
                style="background: #fee2e2; color: #dc2626; padding: 15px; border-radius: 8px; margin: 20px 0; border: 1px solid #fca5a5;">
                <?= e($error_msg) ?>
            </div>
        <?php endif; ?>

        <?php if ($success_msg): ?>
            <div
                style="background: #d1fae5; color: #059669; padding: 15px; border-radius: 8px; margin: 20px 0; border: 1px solid #6ee7b7;">
                <?= e($success_msg) ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h1>🚀 وثيقة تنفيذ مشروع</h1>
            <div class="line"></div>

            <form method="POST" enctype="multipart/form-data" id="projectForm">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <!-- صفحة 1 - معلومات أساسية -->
                <h3 style="color: #3b82f6; margin: 20px 0 15px 0;">📋 المعلومات الأساسية</h3>

                <label for="project_name">اسم المشروع *</label>
                <input class="input" type="text" id="project_name" name="project_name" required
                    value="<?= e($_POST['project_name'] ?? '') ?>" placeholder="اسم المشروع">

                <label for="objective">الهدف من المشروع *</label>
                <textarea class="input" id="objective" name="objective" rows="4" required
                    placeholder="اشرح الهدف الأساسي من المشروع والنتائج المتوقعة..."><?= e($_POST['objective'] ?? '') ?></textarea>

                <label for="supervisor">المسؤول/المشرف *</label>
                <input class="input" type="text" id="supervisor" name="supervisor" required
                    value="<?= e($_POST['supervisor'] ?? '') ?>" placeholder="اسم المسؤول أو المشرف على المشروع">

                <label for="tools_used">الأدوات المستخدمة</label>
                <textarea class="input" id="tools_used" name="tools_used" rows="4"
                    placeholder="قائمة بالأدوات والتقنيات المستخدمة في المشروع..."><?= e($_POST['tools_used'] ?? '') ?></textarea>

                <!-- صفحة 2 - تفاصيل التنفيذ -->
                <h3 style="color: #3b82f6; margin: 20px 0 15px 0;">⏰ تفاصيل التنفيذ والنتائج</h3>

                <label for="implementation_period">فترة التنفيذ الزمنية</label>
                <input class="input" type="text" id="implementation_period" name="implementation_period"
                    value="<?= e($_POST['implementation_period'] ?? '') ?>"
                    placeholder="مثال: 3 أشهر، من 01/01/2024 إلى 31/03/2024">

                <label for="project_requirements">احتياجات تنفيذ المشروع</label>
                <textarea class="input" id="project_requirements" name="project_requirements" rows="6"
                    placeholder="الموارد البشرية، المالية، التقنية، واللوجستية المطلوبة..."><?= e($_POST['project_requirements'] ?? '') ?></textarea>

                <label for="results">النتائج</label>
                <textarea class="input" id="results" name="results" rows="6"
                    placeholder="النتائج المحققة، التحديات المواجهة، والدروس المستفادة..."><?= e($_POST['results'] ?? '') ?></textarea>

                <label for="status">حالة المشروع</label>
                <select class="input" id="status" name="status">
                    <option value="DRAFT" <?= ($_POST['status'] ?? 'DRAFT') === 'DRAFT' ? 'selected' : '' ?>>مسودة</option>
                    <option value="PENDING" <?= ($_POST['status'] ?? '') === 'PENDING' ? 'selected' : '' ?>>قيد المراجعة
                    </option>
                    <option value="APPROVED" <?= ($_POST['status'] ?? '') === 'APPROVED' ? 'selected' : '' ?>>معتمد
                    </option>
                    <option value="COMPLETED" <?= ($_POST['status'] ?? '') === 'COMPLETED' ? 'selected' : '' ?>>مكتمل
                    </option>
                </select>

                <!-- المرفقات -->
                <h3 style="color: #3b82f6; margin: 20px 0 15px 0;">📎 المرفقات</h3>

                <label for="attachments">رفع ملفات داعمة (اختياري)</label>
                <input type="file" class="input" id="attachments" name="attachments[]" multiple
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">

                <div style="margin-top:12px;display:flex;gap:8px;align-items:center">
                    <button class="btn primary" type="submit">💾 حفظ وإرسال</button>
                    <a class="btn" href="../../index.php?page=documents">إلغاء</a>
                </div>
            </form>
        </div>
    </div>


</body>

</html>