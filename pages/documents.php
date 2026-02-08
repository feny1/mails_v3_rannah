<?php
// pages/documents.php - Document browser with folders by type
require_once __DIR__ . '/../functions/configuration/config.php';
require_once __DIR__ . '/../functions/documents_config.php';

$u = current_user();
if (!$u)
    redirect('../index.php?page=login');

$error_msg = $_GET['error'] ?? '';
$success_msg = $_GET['success'] ?? '';

// Get document type configuration
$document_types = getDocumentTypesConfig();

// Filter document types based on user permissions
$accessible_types = [];
foreach ($document_types as $key => $config) {
    if (canAccessDocumentType($u['role'], $config)) {
        $accessible_types[$key] = $config;
    }
}
$document_types = $accessible_types;

// Current folder
$current_folder = $_GET['folder'] ?? '';
$view_mode = $_GET['view'] ?? 'folders'; // 'folders' or 'documents'

// Filters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$user_filter = $_GET['user_id'] ?? '';
$search_term = $_GET['search'] ?? '';

// Get users for filter dropdown
$users_stmt = $conn->prepare("SELECT id, fullname, role FROM users WHERE role != 'GUEST' ORDER BY fullname ASC");
$users_stmt->execute();
$users = $users_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$users_stmt->close();

// Pagination
$page = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

?>
<!DOCTYPE html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('documents') ?: 'المستندات') ?></title>
    <link rel="shortcut icon" type="image/png" href="<?= e(ASSETS_URL . '/logo.ico') ?>">
    <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
    <style>
        body {
            background: linear-gradient(180deg, var(--theme-primary_bg) 0%, var(--theme-secondary_bg) 100%);
            color: var(--theme-text_primary);
            min-height: 100vh;
        }

        .documents-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Top Navigation */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid var(--theme-border_color);
            margin-bottom: 30px;
        }

        .topbar nav {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .topbar nav a {
            color: var(--theme-text_primary);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .topbar nav a:hover {
            background: var(--theme-card_bg);
            color: var(--theme-accent_primary);
        }

        .topbar nav a.btn {
            background: var(--theme-accent_primary);
            color: var(--theme-text_primary);
            font-weight: 500;
        }

        .topbar nav a.btn:hover {
            background: var(--theme-accent_secondary);
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
            border: 1px solid;
        }

        .alert.alert-error {
            background: rgba(239, 68, 68, 0.1);
            border-color: var(--theme-error);
            color: var(--theme-error);
        }

        .alert.alert-success {
            background: rgba(16, 185, 129, 0.1);
            border-color: var(--theme-success);
            color: var(--theme-success);
        }

        /* Folder Grid */
        .folder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .folder-card {
            background: var(--theme-card_bg);
            color: var(--theme-text_primary);
            padding: 30px 25px;
            border-radius: 16px;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 4px 20px var(--theme-shadow_primary);
            border: 1px solid var(--theme-border_color);
            position: relative;
            overflow: hidden;
            display: block;
        }

        .folder-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--theme-border_hover);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .folder-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 35px var(--theme-shadow_secondary);
            color: var(--theme-text_primary);
            text-decoration: none;
            border-color: var(--theme-border_hover);
        }

        .folder-card:hover::before {
            opacity: 1;
        }

        .folder-card.violations {
            background: linear-gradient(135deg, var(--theme-error) 0%, rgba(239, 68, 68, 0.8) 100%);
        }

        .folder-card.violation_referral {
            background: linear-gradient(135deg, var(--theme-info) 0%, rgba(6, 182, 212, 0.8) 100%);
        }

        .folder-card.problem_analyses {
            background: linear-gradient(135deg, var(--theme-success) 0%, rgba(16, 185, 129, 0.8) 100%);
        }

        .folder-card.project_implementations {
            background: linear-gradient(135deg, var(--theme-accent_primary) 0%, rgba(59, 130, 246, 0.8) 100%);
        }

        .folder-icon {
            font-size: 52px;
            margin-bottom: 20px;
            opacity: 0.9;
            display: block;
        }

        .folder-title {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 12px;
            line-height: 1.3;
        }

        .folder-count {
            font-size: 15px;
            opacity: 0.9;
            font-weight: 500;
        }

        /* Document Table */
        .document-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: var(--theme-card_bg);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px var(--theme-shadow_primary);
            border: 1px solid var(--theme-border_color);
        }

        .document-table th,
        .document-table td {
            padding: 16px 20px;
            text-align: right;
            border-bottom: 1px solid var(--theme-border_color);
            vertical-align: middle;
            color: var(--theme-text_primary);
        }

        .document-table th {
            background: linear-gradient(135deg, var(--theme-accent_primary) 0%, var(--theme-accent_secondary) 100%);
            color: var(--theme-text_primary);
            font-weight: 600;
            font-size: 14px;
        }

        .document-table tr:hover {
            background: var(--theme-border_color);
            transform: translateY(-1px);
            transition: all 0.2s ease;
        }

        .document-table td:last-child {
            text-align: center;
        }

        /* Filters Card */
        .filters-card {
            background: var(--theme-card_bg);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--theme-shadow_primary);
            margin-bottom: 25px;
            border: 1px solid var(--theme-border_color);
        }

        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filters-row label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--theme-text_primary);
            font-size: 14px;
        }

        .filters-row .input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--theme-border_color);
            border-radius: 8px;
            font-size: 14px;
            background: var(--theme-card_bg);
            color: var(--theme-text_primary);
            transition: border-color 0.3s ease;
        }

        .filters-row .input:focus {
            border-color: var(--theme-accent_primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* Breadcrumb */
        .breadcrumb {
            margin: 25px 0;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--theme-text_secondary);
        }

        .breadcrumb a {
            color: var(--theme-accent_primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .breadcrumb a:hover {
            color: var(--theme-accent_secondary);
            text-decoration: underline;
        }

        /* Badges */
        .attachment-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--theme-success), var(--theme-info));
            color: var(--theme-text_primary);
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-right: 5px;
        }

        /* Buttons */
        .btn.small {
            padding: 8px 16px;
            font-size: 13px;
            border-radius: 6px;
            font-weight: 500;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 40px 0;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            padding: 12px 16px;
            background: var(--theme-card_bg);
            border: 2px solid var(--theme-border_color);
            color: var(--theme-text_primary);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
            min-width: 44px;
            text-align: center;
        }

        .pagination a:hover {
            background: var(--theme-accent_primary);
            color: var(--theme-text_primary);
            border-color: var(--theme-accent_primary);
            transform: translateY(-1px);
        }

        .pagination .current {
            background: linear-gradient(135deg, var(--theme-accent_primary) 0%, var(--theme-accent_secondary) 100%);
            color: var(--theme-text_primary);
            border-color: var(--theme-accent_primary);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--theme-text_secondary);
        }

        .empty-state .icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .documents-container {
                padding: 15px;
            }

            .folder-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .filters-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .document-table {
                font-size: 14px;
            }

            .document-table th,
            .document-table td {
                padding: 12px 15px;
            }

            .pagination {
                gap: 5px;
            }

            .pagination a,
            .pagination span {
                padding: 10px 12px;
                font-size: 14px;
            }
        }

        /* RTL Support */
        [dir="rtl"] .breadcrumb {
            direction: rtl;
        }

        [dir="rtl"] .document-table th,
        [dir="rtl"] .document-table td {
            text-align: right;
        }

        [dir="ltr"] .document-table th,
        [dir="ltr"] .document-table td {
            text-align: left;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Card Enhancements */
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #f0f0f0;
        }

        .card h2 {
            color: #f0f0f0;
            margin-bottom: 15px;
        }

        /* Alert Styles */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid;
        }

        .alert-error {
            background: #fff5f5;
            border-color: #f56565;
            color: #c53030;
        }

        .alert-success {
            background: #f0fff4;
            border-color: #38a169;
            color: #2f855a;
        }
    </style>
</head>

<body>
    <div class="container documents-container">
        <!-- Top Navigation -->
        <div class="topbar">
            <div><strong><?= e(t('documents') ?: 'المستندات') ?></strong></div>
            <nav>
                <a href="?page=dashboard"><?= e(t('home')) ?></a>
                <a href="?page=inbox"><?= e(t('inbox')) ?></a>
                <a href="?page=sent"><?= e(t('sent')) ?></a>
                <a class="btn" href="?action=logout"><?= e(t('logout')) ?></a>
                <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
            </nav>
        </div>

        <!-- Messages -->
        <?php if ($error_msg): ?>
            <div class="alert alert-error" style="margin: 20px 0;"><?= e($error_msg) ?></div>
        <?php endif; ?>

        <?php if ($success_msg): ?>
            <div class="alert alert-success" style="margin: 20px 0;"><?= e($success_msg) ?></div>
        <?php endif; ?>

        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="../index.php?page=documents">المستندات</a>
            <?php if ($current_folder && isset($document_types[$current_folder])): ?>
                > <?= e($document_types[$current_folder]['title']) ?>
            <?php endif; ?>
        </div>

        <?php if ($view_mode === 'folders'): ?>
            <!-- Statistics Summary -->
            <?php
            $total_documents = 0;
            $statistics = [];
            foreach ($document_types as $key => $config) {
                $count = getDocumentCount($conn, $config['table'], $user_filter, $date_from, $date_to, $search_term);
                $statistics[$key] = $count;
                $total_documents += $count;
            }
            ?>

            <div class="card" style="margin-bottom: 30px;">
                <h3>إحصائيات المستندات</h3>
                <div
                    style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px;">
                    <div
                        style="text-align: center; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px;">
                        <div style="font-size: 32px; font-weight: bold;"><?= $total_documents ?></div>
                        <div style="font-size: 14px; opacity: 0.9;">إجمالي المستندات</div>
                    </div>
                    <?php foreach ($document_types as $key => $config): ?>
                        <div
                            style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 12px; border: 2px solid #e9ecef;">
                            <div style="font-size: 24px; font-weight: bold; color: #495057;"><?= $statistics[$key] ?></div>
                            <div style="font-size: 13px; color: #6c757d;"><?= e($config['title']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Folders View -->
            <div class="card">
                <h2>أنواع المستندات</h2>
                <p class="small">اختر نوع المستند لتصفح الملفات المحفوظة</p>

                <div class="folder-grid">
                    <?php foreach ($document_types as $key => $config): ?>
                        <?php $count = getDocumentCount($conn, $config['table'], $user_filter, $date_from, $date_to); ?>
                        <a href="../index.php?page=documents&view=documents&folder=<?= e($key) ?>"
                            class="folder-card <?= e($config['color_class']) ?>">
                            <div class="folder-icon"><?= e($config['icon'] ?? '📁') ?></div>
                            <div class="folder-title"><?= e($config['title']) ?></div>
                            <div class="folder-count"><?= $count ?> مستند</div>
                            <?php if (!empty($config['create_url'])): ?>
                                <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.2);">
                                    <small style="font-size: 12px; opacity: 0.8;">انقر للتصفح</small>
                                </div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

        <?php elseif ($view_mode === 'documents' && $current_folder && isset($document_types[$current_folder])): ?>
            <!-- Documents View -->
            <?php
            $config = $document_types[$current_folder];
            $total_count = getDocumentCount($conn, $config['table'], $user_filter, $date_from, $date_to);
            $documents = getDocuments($conn, $config, $user_filter, $date_from, $date_to, $search_term, $per_page, $offset);
            $total_pages = ceil($total_count / $per_page);
            ?>

            <!-- Filters -->
            <div class="filters-card">
                <form method="get" action="../index.php">
                    <input type="hidden" name="page" value="documents">
                    <input type="hidden" name="view" value="documents">
                    <input type="hidden" name="folder" value="<?= e($current_folder) ?>">

                    <div class="filters-row">
                        <div>
                            <label><?= e(t('search') ?: 'بحث') ?></label>
                            <input type="text" name="search" value="<?= e($search_term) ?>"
                                placeholder="البحث في العنوان أو المحتوى..." class="input">
                        </div>

                        <div>
                            <label><?= e(t('user') ?: 'المستخدم') ?></label>
                            <select name="user_id" class="input">
                                <option value="">جميع المستخدمين</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= $user['id'] ?>" <?= $user_filter == $user['id'] ? 'selected' : '' ?>>
                                        <?= e($user['fullname']) ?> (<?= e($user['role']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label><?= e(t('date_from') ?: 'من تاريخ') ?></label>
                            <input type="date" name="date_from" value="<?= e($date_from) ?>" class="input">
                        </div>

                        <div>
                            <label><?= e(t('date_to') ?: 'إلى تاريخ') ?></label>
                            <input type="date" name="date_to" value="<?= e($date_to) ?>" class="input">
                        </div>

                        <div>
                            <button type="submit" class="btn primary">تصفية</button>
                            <a href="../index.php?page=documents&view=documents&folder=<?= e($current_folder) ?>"
                                class="btn">إعادة تعيين</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Documents List -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2><?= e($config['title']) ?> (<?= $total_count ?> مستند)</h2>
                    <?php if (!empty($config['create_url']) && canAccessDocumentType($u['role'], $config)): ?>
                        <div style="display: flex; gap: 10px;">
                            <a href="<?= e($config['create_url']) ?>" class="btn primary">
                                <?= e($config['icon'] ?? '➕') ?> إضافة جديد
                            </a>
                            <button onclick="exportDocuments()" class="btn" title="تصدير البيانات">
                                📊 تصدير
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (empty($documents)): ?>
                    <div class="empty-state">
                        <div class="icon">📄</div>
                        <p>لا توجد مستندات بالمعايير المحددة.</p>
                        <p class="small">جرب تعديل المرشحات أو البحث بكلمات مختلفة</p>
                    </div>
                <?php else: ?>
                    <table class="document-table">
                        <thead>
                            <tr>
                                <?php foreach ($config['labels'] as $label): ?>
                                    <th><?= e($label) ?></th>
                                <?php endforeach; ?>
                                <th>المرفقات</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <?php foreach ($config['columns'] as $column): ?>
                                        <td>
                                            <?php if ($column === 'user_id'): ?>
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <?php if (!empty($doc['creator_name'])): ?>
                                                        <span><?= e($doc['creator_name']) ?></span>
                                                        <small
                                                            style="color: #666; font-size: 11px;">(<?= e($doc['creator_role'] ?? '') ?>)</small>
                                                    <?php else: ?>
                                                        <span style="color: #999;">غير محدد</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <?= e(formatColumnValue($column, $doc[str_replace('t.', '', $column)], $config)) ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td>
                                        <?php
                                        $attachment_count = getAttachmentCount($conn, $config['attachment_table'], $doc['id']);
                                        if ($attachment_count > 0):
                                            ?>
                                            <span class="attachment-badge"><?= $attachment_count ?> مرفق</span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= e($config['view_url'] . $doc['id']) ?>" class="btn small">عرض</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php
                            $base_url = "../index.php?page=documents&view=documents&folder=" . urlencode($current_folder) .
                                "&user_id=" . urlencode($user_filter) .
                                "&date_from=" . urlencode($date_from) .
                                "&date_to=" . urlencode($date_to) .
                                "&search=" . urlencode($search_term) . "&page=";
                            ?>

                            <?php if ($page > 1): ?>
                                <a href="<?= e($base_url . ($page - 1)) ?>">السابق</a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="current"><?= $i ?></span>
                                <?php else: ?>
                                    <a href="<?= e($base_url . $i) ?>"><?= $i ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="<?= e($base_url . ($page + 1)) ?>">التالي</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Auto-submit form on select change
            const selects = document.querySelectorAll('select[name="user_id"]');
            selects.forEach(select => {
                select.addEventListener('change', function () {
                    // Show loading indicator
                    const submitBtn = document.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<span class="loading"></span> تصفية...';
                        submitBtn.disabled = true;
                    }
                    this.form.submit();
                });
            });

            // Enhanced search functionality
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        // Auto-submit after 2 seconds of no typing
                        if (this.value.length >= 3 || this.value.length === 0) {
                            this.form.submit();
                        }
                    }, 2000);
                });
            }

            // Folder card hover effects
            const folderCards = document.querySelectorAll('.folder-card');
            folderCards.forEach(card => {
                card.addEventListener('mouseenter', function () {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });

                card.addEventListener('mouseleave', function () {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Table row click to view document
            const tableRows = document.querySelectorAll('.document-table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('click', function (e) {
                    // Don't trigger if clicking on a button or link
                    if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') {
                        return;
                    }

                    const viewLink = this.querySelector('a.btn');
                    if (viewLink) {
                        window.location.href = viewLink.href;
                    }
                });

                // Add cursor pointer to indicate clickability
                row.style.cursor = 'pointer';
            });

            // Date input validation
            const dateFromInput = document.querySelector('input[name="date_from"]');
            const dateToInput = document.querySelector('input[name="date_to"]');

            if (dateFromInput && dateToInput) {
                dateFromInput.addEventListener('change', function () {
                    dateToInput.min = this.value;
                });

                dateToInput.addEventListener('change', function () {
                    dateFromInput.max = this.value;
                });
            }

            // Keyboard shortcuts
            document.addEventListener('keydown', function (e) {
                // Ctrl/Cmd + K to focus search
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    if (searchInput) {
                        searchInput.focus();
                        searchInput.select();
                    }
                }

                // Escape to clear search
                if (e.key === 'Escape' && document.activeElement === searchInput) {
                    searchInput.value = '';
                    searchInput.form.submit();
                }
            });

            // Show tooltips for truncated text
            const truncatedCells = document.querySelectorAll('.document-table td');
            truncatedCells.forEach(cell => {
                const text = cell.textContent.trim();
                if (text.endsWith('...')) {
                    cell.title = text.replace('...', '');
                }
            });
        });

        // Utility function to show loading state
        function showLoading(element, text = 'جاري التحميل...') {
            const originalText = element.innerHTML;
            element.innerHTML = `<span class="loading"></span> ${text}`;
            element.disabled = true;

            return function () {
                element.innerHTML = originalText;
                element.disabled = false;
            };
        }

        // Filter form enhancement
        function resetFilters() {
            const form = document.querySelector('.filters-card form');
            if (form) {
                // Clear all inputs except hidden ones
                const inputs = form.querySelectorAll('input:not([type="hidden"]), select');
                inputs.forEach(input => {
                    if (input.type === 'date' || input.type === 'text') {
                        input.value = '';
                    } else if (input.tagName === 'SELECT') {
                        input.selectedIndex = 0;
                    }
                });

                form.submit();
            }
        }

        // Export documents function
        function exportDocuments() {
            const table = document.querySelector('.document-table');
            if (!table) return;

            // Create CSV content
            let csv = '';
            const headers = [];
            table.querySelectorAll('th').forEach(th => {
                headers.push('"' + th.textContent.trim() + '"');
            });
            csv += headers.join(',') + '\n';

            table.querySelectorAll('tbody tr').forEach(row => {
                const cells = [];
                row.querySelectorAll('td').forEach((cell, index) => {
                    // Skip action column
                    if (index < row.cells.length - 1) {
                        let text = cell.textContent.trim().replace(/"/g, '""');
                        cells.push('"' + text + '"');
                    }
                });
                csv += cells.join(',') + '\n';
            });

            // Download CSV
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'documents_' + new Date().getTime() + '.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>

</html>