<?php
// /pages/cases.php
error_reporting(E_ALL);
ini_set('display_errors', '1');



// Configuration inherited from index.php

$u = current_user();

// optional: gate access like dashboard does
if (!in_array($u['role'] ?? '', ['SEC', 'CEO', 'CTO'], true)) {
  redirect('../index.php?page=dashboard');
}

/** HTML escape */
if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

/** printf-style translation helper */
if (!function_exists('tf')) {
  function tf($key, ...$args)
  {
    return vsprintf(t($key), $args);
  }
}

/*
  Filters:
    - from_id, dept_id
    - status ("مقبول" | "مرفوض" | "قيد المراجعة")
    - is_read (1/0), has_files (1/0)
    - date_from, date_to (YYYY-MM-DD or datetime)
    - approved (1/0)  => approved_by_transactions_officer
    - id (message id)
  Pagination: per (10..100), page (>=1)
*/

/** Pagination */
$per = min(100, max(10, (int) ($_GET['per'] ?? 25)));
$page = max(1, (int) ($_GET['page'] ?? 1));
$off = ($page - 1) * $per;

/** Filters */
$from_id = isset($_GET['from_id']) && $_GET['from_id'] !== '' ? (int) $_GET['from_id'] : null;
$dept_id = isset($_GET['dept_id']) && $_GET['dept_id'] !== '' ? (int) $_GET['dept_id'] : null;

$status = isset($_GET['status']) && $_GET['status'] !== '' ? trim($_GET['status']) : null; // Arabic values in DB
$is_read = (isset($_GET['is_read']) && $_GET['is_read'] !== '') ? (int) ($_GET['is_read'] ? 1 : 0) : null;

$has_files = (isset($_GET['has_files']) && $_GET['has_files'] !== '') ? (int) $_GET['has_files'] : null; // 1/0
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$approved = (isset($_GET['approved']) && $_GET['approved'] !== '') ? (int) $_GET['approved'] : null; // 1/0
$id = isset($_GET['id']) && $_GET['id'] !== '' ? (int) $_GET['id'] : null;

/** WHERE */
$where = ["m.is_case = ?"];
$types = "i";
$args = [1];

$where[] = "(m.hide = 0 OR m.hide IS NULL)"; // only non-hidden cases

if ($approved !== null) {
  $where[] = "m.approved_by_transactions_officer = ?";
  $types .= "i";
  $args[] = $approved;
}
if ($id !== null) {
  $where[] = "m.id = ?";
  $types .= "i";
  $args[] = $id;
}
if ($from_id !== null) {
  $where[] = "m.sender_id = ?";
  $types .= "i";
  $args[] = $from_id;
}
if ($dept_id !== null) {
  $where[] = "m.department_id = ?";
  $types .= "i";
  $args[] = $dept_id;
}
if ($status !== null) {
  // keep Arabic values in DB
  $where[] = "m.status = ?";
  $types .= "s";
  $args[] = $status;
}
if ($is_read !== null) {
  $where[] = "m.is_read = ?";
  $types .= "i";
  $args[] = $is_read;
}
if ($has_files !== null) {
  $where[] = ($has_files === 1)
    ? "EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.id)"
    : "NOT EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.id)";
}
if ($date_from !== '') {
  $where[] = "m.created_at >= ?";
  $types .= "s";
  $args[] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from) ? $date_from . " 00:00:00" : $date_from;
}
if ($date_to !== '') {
  $where[] = "m.created_at <= ?";
  $types .= "s";
  $args[] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to) ? $date_to . " 23:59:59" : $date_to;
}

// only top-level cases (case roots)
$where[] = "(m.case_id IS NULL Or m.case_id = -1)";
$whereSql = implode(" AND ", $where);

/** Total count */
$sqlTotal = "SELECT COUNT(*) AS c FROM messages m WHERE $whereSql";
$stmt = $conn->prepare($sqlTotal);
$stmt->bind_param($types, ...$args);
$stmt->execute();
$total = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$pages = max(1, (int) ceil($total / $per));
if ($page > $pages) {
  $page = $pages;
  $off = ($page - 1) * $per;
}

/** Paged list */
$sql = "
SELECT
  m.id,
  m.subject,
  m.is_read,
  m.created_at,
  m.status,
  u.pic,
  u.fullname AS sender_name,
  d.name AS sender_department_name,
  EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.id) AS has_files
FROM messages m
JOIN users u ON u.id = m.sender_id
LEFT JOIN departments d ON d.id = m.department_id
WHERE $whereSql
ORDER BY m.created_at DESC
LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$types_list = $types . "ii";
$args_list = array_merge($args, [$per, $off]);
$stmt->bind_param($types_list, ...$args_list);
$stmt->execute();
$list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/** Filter dropdowns data */
$sqlSenders = "
SELECT DISTINCT u.id, u.fullname
FROM messages m
JOIN users u ON u.id = m.sender_id
WHERE m.is_case = 1 AND m.case_id IS NULL
ORDER BY u.fullname ASC
";
$sx = $conn->prepare($sqlSenders);
$sx->execute();
$senders = $sx->get_result()->fetch_all(MYSQLI_ASSOC);
$sx->close();

$sqlDepts = "
SELECT DISTINCT d.id, d.name
FROM messages m
LEFT JOIN departments d ON d.id = m.department_id
WHERE m.is_case = 1 AND m.case_id IS NULL
ORDER BY d.name ASC
";
$dx = $conn->prepare($sqlDepts);
$dx->execute();
$departments = $dx->get_result()->fetch_all(MYSQLI_ASSOC);
$dx->close();

/** Pager URL helpers */
function url_wo(array $keys)
{
  $q = $_GET;
  foreach ($keys as $k)
    unset($q[$k]);
  $q['lang'] = html_lang(); // preserve current language
  $self = basename($_SERVER['PHP_SELF']);
  return (empty($q) ? $self : ($self . '?' . http_build_query($q)));
}
$base = url_wo(['page', 'per']);
$sep = (strpos($base, '?') !== false) ? '&' : '?';
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);

/** Status option labels for UI (values stay Arabic in DB) */
$statusOptions = [
  'مقبول' => t('status_opt_accepted'),
  'مرفوض' => t('status_opt_rejected'),
  'قيد المراجعة' => t('status_opt_pending'),
];
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="shortcut icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e(t('cases')) ?></title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      min-height: 100vh;
      color: #ffffff;
      line-height: 1.5;
      padding: 0;
    }

    .mail-shell {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0;
      border-radius: 0;
      overflow: hidden;
      box-shadow: none;
      border: none;
      background: rgba(15, 23, 42, 0.95);
    }

    .main-content {
      padding: 32px;
      flex: 1;
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      display: block;
      background: transparent;
    }

    .main-row {
      width: 100%;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 24px;
      margin-bottom: 32px;
    }

    .mail-header {
      position: sticky;
      top: 0;
      z-index: 1000;
      width: 100%;
      background: linear-gradient(180deg,
          rgba(15, 23, 42, 0.98) 0%,
          rgba(30, 41, 59, 0.96) 100%);
      backdrop-filter: blur(20px);
      border: none;
      border-bottom: 1px solid rgba(71, 85, 105, 0.3);
      border-radius: 0;
      margin-bottom: 0;
      box-shadow:
        0 4px 16px rgba(0, 0, 0, 0.25),
        0 1px 4px rgba(0, 0, 0, 0.15);
      transition: all 0.2s ease;
      min-height: 72px;
      position: relative;
    }

    .mail-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(90deg,
          #1e40af 0%,
          #3b82f6 50%,
          #1e40af 100%);
    }

    .navbar-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 32px;
      width: 100%;
      gap: 24px;
      position: relative;
      z-index: 2;
    }

    .navbar-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .navbar-left {
      justify-content: flex-start;
      flex: 0 0 auto;
      min-width: 200px;
    }

    .navbar-center {
      justify-content: center;
      flex: 1;
      gap: 20px;
    }

    .navbar-right {
      justify-content: flex-end;
      flex: 0 0 auto;
      min-width: 300px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      color: #ffffff;
      font-weight: 700;
      font-size: 20px;
      white-space: nowrap;
      position: relative;
      padding: 8px 16px;
      border-radius: 4px;
      background: rgba(30, 41, 59, 0.8);
      border: 1px solid rgba(71, 85, 105, 0.4);
      transition: all 0.2s ease;
      cursor: pointer;
      letter-spacing: 0.5px;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .brand::before {
      content: '■';
      font-size: 16px;
      margin-right: 4px;
      color: #3b82f6;
      font-weight: 900;
    }

    .brand:hover {
      background: rgba(51, 65, 85, 0.9);
      border-color: rgba(59, 130, 246, 0.6);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .brand span {
      background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .sider-like,
    .content-like {
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
      transition: all 0.3s ease;
    }

    .sider-like:hover,
    .content-like:hover {
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
      border-color: rgba(255, 255, 255, 0.15);
    }

    .content-like {
      padding: 24px;
      min-height: 600px;
      width: 100%;
      box-sizing: border-box;
      position: relative;
      overflow: auto;
    }

    /* Navigation Links */
    .nav-link {
      color: rgba(255, 255, 255, 0.8);
      text-decoration: none;
      padding: 8px 16px;
      border-radius: 8px;
      transition: all 0.2s ease;
      font-weight: 500;
      border: 1px solid transparent;
    }

    .nav-link:hover {
      background: rgba(255, 255, 255, 0.1);
      color: #ffffff;
      border-color: rgba(255, 255, 255, 0.2);
    }

    /* Button Styles */
    .btn {
      padding: 8px 16px;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
      cursor: pointer;
      font-size: 14px;
      border: 1px solid transparent;
    }

    .btn-primary {
      background: linear-gradient(135deg, #3b82f6, #1d4ed8);
      color: white;
      box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
    }

    .btn-primary:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
    }

    .btn-secondary {
      background: rgba(255, 255, 255, 0.1);
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .btn-secondary:hover {
      background: rgba(255, 255, 255, 0.2);
      transform: translateY(-1px);
    }

    /* Form Styles */
    .filters-form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
      padding: 20px;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .form-group label {
      color: rgba(255, 255, 255, 0.9);
      font-weight: 500;
      font-size: 14px;
    }

    .form-group input,
    .form-group select {
      padding: 10px 12px;
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 8px;
      background: rgba(255, 255, 255, 0.1);
      color: white;
      font-size: 14px;
    }

    .form-group input::placeholder {
      color: rgba(255, 255, 255, 0.5);
    }

    .form-group option {
      background: #1e293b;
      color: white;
    }

    .form-actions {
      grid-column: 1 / -1;
      display: flex;
      gap: 12px;
      justify-content: flex-end;
      margin-top: 16px;
    }

    /* Table Styles */
    .cases-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }

    .cases-table th {
      background: rgba(255, 255, 255, 0.1);
      color: white;
      padding: 12px;
      text-align: left;
      font-weight: 600;
      border-bottom: 1px solid rgba(255, 255, 255, 0.2);
      font-size: 14px;
    }

    .cases-table td {
      padding: 12px;
      color: rgba(255, 255, 255, 0.9);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      vertical-align: middle;
      font-size: 14px;
    }

    .cases-table tr:hover {
      background: rgba(255, 255, 255, 0.05);
    }

    .case-link {
      color: #60a5fa;
      text-decoration: none;
      font-weight: 500;
    }

    .case-link:hover {
      color: #93c5fd;
      text-decoration: underline;
    }

    .status-badge {
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 600;
      text-align: center;
      display: inline-block;
      min-width: 60px;
    }

    .status-accepted {
      background: #10b981;
      color: white;
    }

    .status-rejected {
      background: #ef4444;
      color: white;
    }

    .status-pending {
      background: #f59e0b;
      color: white;
    }

    .status-new {
      background: #3b82f6;
      color: white;
    }

    .status-read {
      background: rgba(255, 255, 255, 0.2);
      color: white;
    }

    /* Pagination */
    .pagination {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 20px;
      padding: 16px;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 8px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .pagination-controls {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .pagination-btn {
      padding: 8px 12px;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 6px;
      color: white;
      text-decoration: none;
      transition: all 0.2s ease;
      font-size: 14px;
    }

    .pagination-btn:hover:not(.disabled) {
      background: rgba(255, 255, 255, 0.2);
    }

    .pagination-btn.disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .pagination-info {
      color: rgba(255, 255, 255, 0.9);
      font-weight: 500;
      font-size: 14px;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .main-content {
        padding: 12px;
      }

      .navbar-container {
        padding: 12px 16px;
        flex-direction: row;
        gap: 12px;
      }

      .navbar-left {
        min-width: auto;
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        gap: 12px;
      }

      .navbar-center {
        display: none;
      }

      .navbar-right {
        min-width: auto;
        flex: 1;
        justify-content: flex-end;
        gap: 8px;
      }

      .navbar-right .btn {
        padding: 6px 10px;
        font-size: 12px;
      }

      .mobile-menu-btn {
        display: block;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 8px;
        padding: 8px 10px;
        color: white;
        cursor: pointer;
        font-size: 18px;
        transition: all 0.2s ease;
        line-height: 1;
      }

      .mobile-menu-btn:hover {
        background: rgba(255, 255, 255, 0.2);
      }

      .content-like {
        padding: 16px;
      }

      .content-like h2 {
        font-size: 20px !important;
        margin-bottom: 6px !important;
      }

      .filters-form {
        grid-template-columns: 1fr;
        padding: 12px;
        gap: 12px;
      }

      .form-actions {
        margin-top: 12px;
      }

      .form-actions .btn {
        padding: 8px 12px;
        font-size: 13px;
      }

      /* Mobile Table Wrapper */
      .table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin: 16px -16px;
        padding: 0 16px;
      }

      .cases-table {
        font-size: 11px;
        min-width: 700px;
      }

      .cases-table th,
      .cases-table td {
        padding: 6px 4px;
        white-space: nowrap;
      }

      .cases-table th {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
      }

      .case-link {
        max-width: 150px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        display: inline-block;
      }

      .status-badge {
        padding: 2px 6px;
        font-size: 10px;
        min-width: 40px;
      }

      .pagination {
        flex-direction: column;
        gap: 8px;
        padding: 12px;
      }

      .pagination-controls {
        gap: 6px;
      }

      .pagination-btn {
        padding: 6px 10px;
        font-size: 12px;
      }

      .pagination-info {
        font-size: 12px;
      }
    }

    @media (min-width: 769px) {
      .mobile-menu-btn {
        display: none;
      }
    }

    /* Mobile Drawer */
    .drawer-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(4px);
      z-index: 998;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
      -webkit-tap-highlight-color: transparent;
    }

    .drawer-overlay.active {
      opacity: 1;
      visibility: visible;
    }

    .mobile-drawer {
      position: fixed;
      top: 0;
      left: 0;
      width: 280px;
      height: 100%;
      background: rgba(15, 23, 42, 0.98);
      backdrop-filter: blur(20px);
      border-right: 1px solid rgba(255, 255, 255, 0.2);
      z-index: 999;
      transform: translateX(-100%);
      transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      overflow-y: auto;
      padding: 20px 0;
      box-shadow: 4px 0 20px rgba(0, 0, 0, 0.3);
    }

    .mobile-drawer.active {
      transform: translateX(0);
    }

    .drawer-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 20px;
      margin-bottom: 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      padding-bottom: 16px;
    }

    .drawer-close {
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.2);
      color: white;
      font-size: 20px;
      cursor: pointer;
      padding: 8px;
      border-radius: 8px;
      transition: all 0.3s ease;
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      -webkit-tap-highlight-color: transparent;
    }

    .drawer-close:hover,
    .drawer-close:active {
      background: rgba(255, 255, 255, 0.2);
      transform: scale(1.05);
    }

    .drawer-nav {
      list-style: none;
      padding: 0 16px;
    }

    .drawer-nav-item {
      margin-bottom: 6px;
    }

    .drawer-nav-link {
      display: flex;
      align-items: center;
      padding: 14px 16px;
      color: rgba(255, 255, 255, 0.9);
      text-decoration: none;
      border-radius: 12px;
      transition: all 0.3s ease;
      font-weight: 500;
      gap: 12px;
      font-size: 15px;
      -webkit-tap-highlight-color: transparent;
      position: relative;
    }

    .drawer-nav-link:hover,
    .drawer-nav-link:active,
    .drawer-nav-link.active {
      background: rgba(59, 130, 246, 0.2);
      color: white;
      transform: translateX(4px);
      border-left: 3px solid #3b82f6;
    }

    .drawer-nav-icon {
      font-size: 18px;
      width: 24px;
      text-align: center;
      flex-shrink: 0;
    }

    .drawer-badge {
      background: #3b82f6;
      color: white;
      font-size: 11px;
      padding: 3px 7px;
      border-radius: 10px;
      margin-left: auto;
      font-weight: 600;
      min-width: 20px;
      text-align: center;
      box-shadow: 0 2px 4px rgba(59, 130, 246, 0.3);
    }

    @media (min-width: 769px) {

      .drawer-overlay,
      .mobile-drawer {
        display: none;
      }
    }
  </style>
</head>

<body>
  <!-- Mobile Drawer Overlay -->
  <div class="drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>

  <!-- Mobile Drawer -->
  <div class="mobile-drawer" id="drawer">
    <div class="drawer-header">
      <div class="brand">
        <span>📧 <?= e(t('cases')) ?></span>
      </div>
      <button class="drawer-close" onclick="closeDrawer()">×</button>
    </div>

    <ul class="drawer-nav">
      <li class="drawer-nav-item">
        <a href="../index.php?page=dashboard&lang=<?= e(html_lang()) ?>" class="drawer-nav-link">
          <span class="drawer-nav-icon">🏠</span>
          <span><?= e(t('home')) ?></span>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=inbox&lang=<?= e(html_lang()) ?>" class="drawer-nav-link">
          <span class="drawer-nav-icon">📥</span>
          <span><?= e(t('inbox')) ?></span>
          <span class="drawer-badge">12</span>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=sent&lang=<?= e(html_lang()) ?>" class="drawer-nav-link">
          <span class="drawer-nav-icon">📤</span>
          <span><?= e(t('sent')) ?></span>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=cases&lang=<?= e(html_lang()) ?>" class="drawer-nav-link active">
          <span class="drawer-nav-icon">📋</span>
          <span><?= e(t('cases')) ?></span>
          <span class="drawer-badge"><?= e(number_format($total)) ?></span>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=compose&lang=<?= e(html_lang()) ?>" class="drawer-nav-link">
          <span class="drawer-nav-icon">✏️</span>
          <span><?= e(t('compose')) ?></span>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=profile&lang=<?= e(html_lang()) ?>" class="drawer-nav-link">
          <span class="drawer-nav-icon">👤</span>
          <span><?= e(t('profile')) ?></span>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?action=logout" class="drawer-nav-link">
          <span class="drawer-nav-icon">🚪</span>
          <span><?= e(t('logout')) ?></span>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="<?= e(toggle_lang_url()) ?>" class="drawer-nav-link">
          <span class="drawer-nav-icon">🌐</span>
          <span><?= e(t('toggle_lang')) ?></span>
        </a>
      </li>
    </ul>
  </div>

  <div class="mail-shell">
    <!-- Header -->
    <div class="mail-header">
      <div class="navbar-container">
        <div class="navbar-section navbar-left">
          <button class="mobile-menu-btn" onclick="toggleDrawer()">☰</button>
          <div class="brand">
            <span><?= e(t('cases')) ?></span>
          </div>
        </div>

        <div class="navbar-section navbar-center">
          <a href="../index.php?page=dashboard&lang=<?= e(html_lang()) ?>" class="nav-link">🏠 <?= e(t('home')) ?></a>
          <a href="../index.php?page=inbox&lang=<?= e(html_lang()) ?>" class="nav-link">📥 <?= e(t('inbox')) ?></a>
          <a href="../index.php?page=sent&lang=<?= e(html_lang()) ?>" class="nav-link">📤 <?= e(t('sent')) ?></a>
          <a href="../index.php?page=cases&lang=<?= e(html_lang()) ?>" class="nav-link"
            style="background: rgba(255, 255, 255, 0.2);">📋 <?= e(t('cases')) ?></a>
        </div>

        <div class="navbar-section navbar-right">
          <a href="../index.php?page=compose&lang=<?= e(html_lang()) ?>" class="btn btn-primary">✏️
            <?= e(t('compose')) ?></a>
          <a href="../index.php?action=logout" class="btn btn-secondary"><?= e(t('logout')) ?></a>
          <a href="<?= e(toggle_lang_url()) ?>" class="btn btn-secondary"><?= e(t('toggle_lang')) ?></a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
      <div class="content-like">
        <h2 style="color: white; margin-bottom: 8px; font-size: 24px;"><?= e(t('cases')) ?></h2>
        <p style="color: rgba(255,255,255,0.7); margin-bottom: 24px;">
          <?= e(tf('msg_count_fmt', number_format($total))) ?>
        </p>

        <!-- Filters -->
        <form class="filters-form" method="get" action="">
          <input type="hidden" name="page" value="1">
          <input type="hidden" name="lang" value="<?= e(html_lang()) ?>">

          <div class="form-group">
            <label for="from_id"><?= e(t('from')) ?></label>
            <select id="from_id" name="from_id">
              <option value="">—</option>
              <?php foreach ($senders as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $from_id === (int) $s['id'] ? 'selected' : '' ?>>
                  <?= e($s['fullname']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="dept_id"><?= e(t('dept')) ?></label>
            <select id="dept_id" name="dept_id">
              <option value="">—</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= $dept_id === (int) $d['id'] ? 'selected' : '' ?>>
                  <?= e($d['name'] ?? '—') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="status"><?= e(t('status')) ?></label>
            <select id="status" name="status">
              <option value="" <?= $status === null ? 'selected' : '' ?>>—</option>
              <?php foreach ($statusOptions as $arabicVal => $label): ?>
                <option value="<?= e($arabicVal) ?>" <?= $status === $arabicVal ? 'selected' : '' ?>>
                  <?= e($label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="has_files"><?= e(t('files_q')) ?></label>
            <select id="has_files" name="has_files">
              <option value="" <?= $has_files === null ? 'selected' : '' ?>>—</option>
              <option value="1" <?= $has_files === 1 ? 'selected' : '' ?>><?= e(t('yes')) ?></option>
              <option value="0" <?= $has_files === 0 ? 'selected' : '' ?>><?= e(t('no')) ?></option>
            </select>
          </div>

          <div class="form-group">
            <label for="approved"><?= e(t('status')) ?> (Approved)</label>
            <select id="approved" name="approved">
              <option value="" <?= $approved === null ? 'selected' : '' ?>>—</option>
              <option value="1" <?= $approved === 1 ? 'selected' : '' ?>><?= e(t('yes')) ?></option>
              <option value="0" <?= $approved === 0 ? 'selected' : '' ?>><?= e(t('no')) ?></option>
            </select>
          </div>

          <div class="form-group">
            <label for="id"><?= e(t('id')) ?></label>
            <input type="number" id="id" name="id" min="1" value="<?= e(isset($_GET['id']) ? ((int) $_GET['id']) : '') ?>">
          </div>

          <div class="form-group">
            <label for="date_from"><?= e(t('fromDate')) ?></label>
            <input type="date" id="date_from" name="date_from"
              value="<?= e(preg_match('/^\d{4}-\d{2}-\d{2}/', $date_from) ? substr($date_from, 0, 10) : '') ?>">
          </div>

          <div class="form-group">
            <label for="date_to"><?= e(t('toDate')) ?></label>
            <input type="date" id="date_to" name="date_to"
              value="<?= e(preg_match('/^\d{4}-\d{2}-\d{2}/', $date_to) ? substr($date_to, 0, 10) : '') ?>">
          </div>

          <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= e(t('apply')) ?></button>
            <a class="btn btn-secondary"
              href="<?= e(basename($_SERVER['PHP_SELF'])) . '?lang=' . e(html_lang()) ?>"><?= e(t('reset')) ?></a>
          </div>
        </form>

        <!-- Pagination (top) -->
        <div class="pagination">
          <div class="pagination-controls">
            <?php $perInUrl = (strpos($base, '?') !== false ? '&' : '?') . 'per=' . $per; ?>
            <a class="pagination-btn <?= $page <= 1 ? 'disabled' : '' ?>"
              href="<?= e($base . $sep . 'page=' . $prev . $perInUrl) ?>"><?= e(t('prev')) ?></a>
            <span class="pagination-info"><?= e($page) ?> / <?= e($pages) ?></span>
            <a class="pagination-btn <?= $page >= $pages ? 'disabled' : '' ?>"
              href="<?= e($base . $sep . 'page=' . $next . $perInUrl) ?>"><?= e(t('next')) ?></a>
          </div>
          <div style="display: flex; align-items: center; gap: 8px;">
            <label style="color: rgba(255,255,255,0.9); font-size: 14px;" for="perSel"><?= e(t('perPage')) ?></label>
            <select id="perSel" onchange="changePer(this.value)"
              style="padding: 4px 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 4px; color: white;">
              <?php foreach ([10, 25, 50, 100] as $opt): ?>
                <option value="<?= $opt ?>" <?= $per === $opt ? 'selected' : '' ?>><?= $opt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Cases Table -->
        <div class="table-wrapper">
          <table class="cases-table">
            <thead>
              <tr>
                <th><?= e(t('id')) ?></th>
                <th><?= e(t('status')) ?></th>
                <th><?= e(t('from')) ?></th>
                <th><?= e(t('dept')) ?></th>
                <th><?= e(t('subject')) ?></th>
                <th><?= e(t('files_q')) ?></th>
                <th><?= e(t('date')) ?></th>
                <th><?= e(t('status')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($list as $row): ?>
                <tr>
                  <td style="text-align:center;"><?= (int) $row['id'] ?></td>
                  <td style="text-align:center;">
                    <?php if (!empty($row['is_read'])): ?>
                      <span class="status-badge status-read"><?= e(t('read')) ?></span>
                    <?php else: ?>
                      <span class="status-badge status-new"><?= e(t('new')) ?></span>
                    <?php endif; ?>
                  </td>
                  <td><?= e($row['sender_name']) ?></td>
                  <td><?= e($row['sender_department_name'] ?? '—') ?></td>
                  <td>
                    <a href="../index.php?page=case&id=<?= (int) $row['id'] ?>&lang=<?= e(html_lang()) ?>"
                      class="case-link">
                      <?= e($row['subject']) ?>
                    </a>
                  </td>
                  <td style="text-align:center;">
                    <?php if (!empty($row['has_files'])): ?>
                      <span title="<?= e(t('files_q')) ?>" style="font-size: 16px;">📎</span>
                    <?php else: ?>
                      <span title="<?= e(t('files_q')) ?>" style="opacity: 0.4;">—</span>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:center; white-space:nowrap; font-size: 13px; opacity: 0.9;">
                    <?= e(date('Y-m-d H:i', strtotime($row['created_at']))) ?>
                  </td>
                  <td style="text-align:center;">
                    <?php
                    $statusClass = 'status-pending';
                    if (($row['status'] ?? '') === 'مقبول')
                      $statusClass = 'status-accepted';
                    elseif (($row['status'] ?? '') === 'مرفوض')
                      $statusClass = 'status-rejected';
                    elseif (($row['status'] ?? '') === 'قيد المراجعة')
                      $statusClass = 'status-pending';

                    $label = $statusOptions[$row['status']] ?? $row['status'];
                    ?>
                    <span class="status-badge <?= $statusClass ?>">
                      <?= e($label) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination (bottom) -->
        <div class="pagination">
          <div class="pagination-controls">
            <a class="pagination-btn <?= $page <= 1 ? 'disabled' : '' ?>"
              href="<?= e($base . $sep . 'page=' . $prev . $perInUrl) ?>"><?= e(t('prev')) ?></a>
            <span class="pagination-info"><?= e($page) ?> / <?= e($pages) ?></span>
            <a class="pagination-btn <?= $page >= $pages ? 'disabled' : '' ?>"
              href="<?= e($base . $sep . 'page=' . $next . $perInUrl) ?>"><?= e(t('next')) ?></a>
          </div>
          <span class="pagination-info">
            <?= e(t('showing')) ?> <?= e(count($list)) ?> <?= e(t('of')) ?> <?= e(number_format($total)) ?>
          </span>
        </div>
      </div>
    </div>
  </div>

  <script>
    function toggleDrawer() {
      const drawer = document.getElementById('drawer');
      const overlay = document.getElementById('drawerOverlay');
      drawer.classList.toggle('active');
      overlay.classList.toggle('active');
    }

    function closeDrawer() {
      const drawer = document.getElementById('drawer');
      const overlay = document.getElementById('drawerOverlay');
      drawer.classList.remove('active');
      overlay.classList.remove('active');
    }

    function changePer(v) {
      const url = new URL(location.href);
      url.searchParams.set('per', v);
      url.searchParams.set('page', '1');
      location.href = url.toString();
    }

    // Handle escape key to close drawer
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeDrawer();
      }
    });

    // Close drawer when clicking outside on mobile
    document.addEventListener('click', function (e) {
      const drawer = document.getElementById('drawer');
      const menuBtn = document.querySelector('.mobile-menu-btn');

      if (window.innerWidth <= 768 &&
        !drawer.contains(e.target) &&
        !menuBtn.contains(e.target) &&
        drawer.classList.contains('active')) {
        closeDrawer();
      }
    });
  </script>
</body>

</html>