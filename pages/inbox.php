<?php
// pages/inbox.php

use MODELS\USER;

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Configuration inherited from index.php

// Include theme system
require_once __DIR__ . '/../assets/STATICS/statics.php';

$u = USER::getById($_SESSION['user']['id'] ?? 0);
if (isset($_GET['uid']) && in_array($u->role, ['CEO', 'CTO', 'SEC'], true)) {
  $u = USER::getById((int) $_GET['uid']);
}
if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

/*
  Filters supported:
    - from_id, dept_id
    - is_read (1/0)
    - has_files (1/0)
    - date_from, date_to (YYYY-MM-DD or full datetime)
  Pagination: per (10..100), page (>=1)
*/

/** Pagination */
$per = min(100, max(10, (int) ($_GET['per'] ?? 25)));
$page = max(1, (int) ($_GET['page'] ?? 1));
$off = ($page - 1) * $per;

/** Filters */
$from_id = isset($_GET['from_id']) && $_GET['from_id'] !== '' ? (int) $_GET['from_id'] : null;
$dept_id = isset($_GET['dept_id']) && $_GET['dept_id'] !== '' ? (int) $_GET['dept_id'] : null;
$is_read = (isset($_GET['is_read']) && $_GET['is_read'] !== '') ? (int) ($_GET['is_read'] ? 1 : 0) : null;
$has_files = (isset($_GET['has_files']) && $_GET['has_files'] !== '') ? (int) $_GET['has_files'] : null;
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

/** WHERE builder */
$where = [
  "(m.main_receiver_id = ? OR m.channel_receiver_user_id = ?)",
  "((m.is_case = 1 AND m.approved_by_transactions_officer = 1) OR (m.is_case = 0))",
];
$types = "ii";
$args = [$u->id, $u->id];

$where[] = "(m.hide = 0 OR m.hide IS NULL)"; // only non-hidden messages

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
if ($is_read !== null) {
  $where[] = "m.message_read = ?";
  $types .= "i";
  $args[] = $is_read;
}
if ($has_files !== null) {
  $where[] = $has_files === 1
    ? "EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.message_id)"
    : "NOT EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.message_id)";
}
if ($date_from !== '') {
  $where[] = "m.created_at >= ?";
  $types .= "s";
  $args[] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from) ? ($date_from . " 00:00:00") : $date_from;
}
if ($date_to !== '') {
  $where[] = "m.created_at <= ?";
  $types .= "s";
  $args[] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to) ? ($date_to . " 23:59:59") : $date_to;
}

$whereSql = implode(" AND ", $where);

/** Total count */
$sqlTotal = "SELECT COUNT(*) AS c FROM view_messages_full m WHERE $whereSql";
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
  m.*,
  u.pic,
  u.fullname AS sender_name,
  d.name AS sender_department_name,
  EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.message_id) AS has_files
FROM view_messages_full m
JOIN users u ON u.id = m.sender_id
LEFT JOIN departments d ON d.id = m.department_id
WHERE $whereSql
GROUP BY m.message_id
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

/** Distinct filters data */
$sqlSenders = "
SELECT DISTINCT u.id, u.fullname
FROM messages m
JOIN users u ON u.id = m.sender_id
WHERE m.receiver_id = ?
  AND ((m.is_case = 1 AND m.approved_by_transactions_officer = 1) OR (m.is_case = 0))
ORDER BY u.fullname ASC
";
$sx = $conn->prepare($sqlSenders);
$sx->bind_param('i', $u->id);
$sx->execute();
$senders = $sx->get_result()->fetch_all(MYSQLI_ASSOC);
$sx->close();

$sqlDepts = "
SELECT DISTINCT d.id, d.name
FROM messages m
LEFT JOIN departments d ON d.id = m.department_id
WHERE m.receiver_id = ?
  AND ((m.is_case = 1 AND m.approved_by_transactions_officer = 1) OR (m.is_case = 0))
ORDER BY d.name ASC
";
$dx = $conn->prepare($sqlDepts);
$dx->bind_param('i', $u->id);
$dx->execute();
$departments = $dx->get_result()->fetch_all(MYSQLI_ASSOC);
$dx->close();

/** Helpers for pager links (base URL without page/per) */
function url_wo(array $keys)
{
  $q = $_GET;
  foreach ($keys as $k)
    unset($q[$k]);
  return (empty($q) ? 'index.php?page=inbox' : ('index.php?page=inbox&' . http_build_query($q)));
}
$base = url_wo(['page', 'per']);
$sep = (strpos($base, '?') !== false) ? '&' : '?';
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);

/** Language options for Select */
$labels = ['ar' => 'العربية', 'en' => 'English', 'ur' => 'اردو', 'bn' => 'বাংলা'];
$langOptions = [];
foreach ($GLOBALS['_LANGS'] as $l) {
  $langOptions[] = ['value' => $l, 'label' => $labels[$l] ?? $l, 'url' => _url_with_lang($l)];
}

$payload = [
  'dir' => html_dir(),
  'lang' => html_lang(),
  'langOptions' => $langOptions,
  'user' => ['fullname' => $u->fullname, 'pic' => $u->pic],
  'filters' => [
    'from_id' => $from_id,
    'dept_id' => $dept_id,
    'is_read' => $is_read,
    'has_files' => $has_files,
    'date_from' => $date_from,
    'date_to' => $date_to,
  ],
  'senders' => $senders,
  'departments' => $departments,
  'list' => $list,
  'pagination' => ['total' => $total, 'page' => $page, 'per' => $per, 'pages' => $pages, 'base' => $base, 'sep' => $sep],
  'perOptions' => [10, 25, 50, 100],
  't' => [
    'app_name' => t('app_name'),
    'inbox' => t('inbox'),
    'home' => t('home'),
    'sent' => t('sent'),
    'compose' => t('compose'),
    'logout' => t('logout'),
    'filters' => t('filters') ?: 'Filters',
    'from' => t('from'),
    'dept' => t('dept'),
    'status' => t('status'),
    'files_q' => t('files_q'),
    'fromDate' => t('fromDate'),
    'toDate' => t('toDate'),
    'apply' => t('apply'),
    'reset' => t('reset'),
    'subject' => t('subject'),
    'date' => t('date'),
    'new' => t('new'),
    'read' => t('read'),
    'yes' => t('yes'),
    'no' => t('no'),
    'perPage' => t('perPage') ?: 'Per page',
    'showing' => t('showing') ?: 'Showing',
    'of' => t('of') ?: 'of',
    'prev' => t('prev'),
    'next' => t('next'),
    'search_mail' => t('search_mail') ?: 'Search mail',
    'folders' => t('folders') ?: 'Folders',
    'all_messages' => t('all_messages') ?: 'All Messages',
    'problem_report' => t('problem_analysis') ?: 'Report a Problem',
    'violation_referral' => t('violation_referral') ?: 'Violation Referral',
    'cases_btn' => t('cases_btn'),
  ],
  'urls' => [
    'home' => 'index.php?page=dashboard',
    'inbox' => 'index.php?page=inbox',
    'sent' => 'index.php?page=sent',
    'compose' => 'index.php?page=compose',
    'logout' => 'index.php?action=logout',
    'profile' => 'index.php?page=profile',
    'open' => 'index.php?page=view&id=',
    'problem_report' => 'index.php?page=problem_analysis',
    'violation_referral' => 'index.php?page=violation_referral',
    'all_messages' => 'index.php?page=all_messages',
    'cases' => 'index.php?page=cases',
  ],
];

$can_see_cases = in_array($u->role, ['SEC', 'CEO', 'CTO'], true);
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="shortcut icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e(t('inbox')) ?></title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(180deg, var(--theme-primary_bg) 0%, var(--theme-secondary_bg) 100%);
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

    .navbar-section {
      transition: all 0.2s ease;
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

    .mail-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(90deg,
          rgba(102, 126, 234, 0.1) 0%,
          rgba(118, 75, 162, 0.1) 50%,
          rgba(102, 126, 234, 0.1) 100%);
      opacity: 0;
      transition: opacity 0.3s ease;
      pointer-events: none;
    }

    .mail-header:hover::before {
      opacity: 1;
    }

    .mail-header:hover {
      box-shadow:
        0 8px 32px rgba(0, 0, 0, 0.4),
        0 2px 8px rgba(0, 0, 0, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.15);
      border-bottom-color: rgba(102, 126, 234, 0.4);
      transform: translateY(-1px);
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
      content: '📧';
      font-size: 16px;
      margin-right: 4px;
      opacity: 0.8;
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

    .flex-grow {
      flex: 1;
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

    .sider-like {
      padding: 24px 20px;
      min-height: 600px;
      width: 100%;
      box-sizing: border-box;
      position: relative;
      overflow: auto;
    }

    .content-like {
      padding: 0;
      min-height: 600px;
      overflow: auto;
      width: 100%;
      box-sizing: border-box;
      position: relative;
    }

    .main-content-wrapper {
      display: flex;
      flex-direction: column;
      gap: 20px;
      flex: 1;
    }

    .filters-card {
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 16px;
      padding: 24px;
      margin-bottom: 20px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    }

    .list-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
    }

    .mail-list {
      padding: 0;
      max-height: 550px;
      overflow: auto;
      scrollbar-width: thin;
      scrollbar-color: rgba(102, 126, 234, 0.5) rgba(255, 255, 255, 0.1);
    }

    .mail-list::-webkit-scrollbar {
      width: 6px;
    }

    .mail-list::-webkit-scrollbar-track {
      background: rgba(255, 255, 255, 0.05);
    }

    .mail-list::-webkit-scrollbar-thumb {
      background: rgba(102, 126, 234, 0.5);
      border-radius: 3px;
    }

    .mail-list::-webkit-scrollbar-thumb:hover {
      background: rgba(102, 126, 234, 0.7);
    }

    .is-unread {
      font-weight: 700;
      color: #ffffff;
      text-shadow: 0 0 10px rgba(102, 126, 234, 0.5);
    }

    .mono {
      font-family: 'SF Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace;
      opacity: 0.9;
      color: rgba(255, 255, 255, 0.8);
      font-size: 13px;
    }

    .ellipsis-1 {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      max-width: 60vw;
    }

    /* Button styles */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 12px 20px;
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.05);
      color: #ffffff;
      text-decoration: none;
      cursor: pointer;
      font-size: 14px;
      font-weight: 500;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      overflow: hidden;
    }

    .btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .btn:hover::before {
      opacity: 1;
    }

    .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
      border-color: rgba(255, 255, 255, 0.2);
    }

    .btn-primary {
      background: linear-gradient(180deg,
          #3b82f6 0%,
          #1e40af 100%);
      border: 1px solid rgba(30, 64, 175, 0.3);
      color: #fff;
      box-shadow:
        0 2px 8px rgba(0, 0, 0, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.1);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      position: relative;
      overflow: hidden;
      font-size: 14px;
      padding: 12px 24px;
      border-radius: 4px;
      transition: all 0.2s ease;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .btn-primary::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s;
    }

    .btn-primary:hover::before {
      left: 100%;
    }

    .btn-primary:hover {
      background: linear-gradient(180deg,
          #1e40af 0%,
          #1e3a8a 100%);
      box-shadow:
        0 4px 12px rgba(0, 0, 0, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.15);
      transform: translateY(-1px);
    }

    .btn-danger {
      background: linear-gradient(180deg, #ef4444 0%, #dc2626 100%);
      border: 1px solid rgba(220, 38, 38, 0.3);
      color: #fff;
      box-shadow:
        0 2px 8px rgba(0, 0, 0, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.1);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      padding: 12px 20px;
      border-radius: 4px;
      transition: all 0.2s ease;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      font-size: 14px;
      position: relative;
      overflow: hidden;
    }

    .btn-danger::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s;
    }

    .btn-danger:hover::before {
      left: 100%;
    }

    .btn-danger:hover {
      background: linear-gradient(180deg,
          #dc2626 0%,
          #b91c1c 100%);
      box-shadow:
        0 4px 12px rgba(0, 0, 0, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.15);
      transform: translateY(-1px);
    }

    .btn-block {
      width: 100%;
      margin-bottom: 8px;
    }

    .btn-text {
      background: transparent;
      border: none;
      color: #ffffff;
      padding: 8px 12px;
    }

    .btn-text:hover {
      background: rgba(255, 255, 255, 0.1);
      transform: none;
      box-shadow: none;
    }

    /* Input styles */
    .input {
      padding: 12px 16px;
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(10px);
      color: #ffffff;
      font-size: 14px;
      width: 100%;
      transition: all 0.3s ease;
    }

    .input::placeholder {
      color: rgba(255, 255, 255, 0.6);
    }

    .input:focus {
      outline: none;
      border-color: rgba(102, 126, 234, 0.5);
      box-shadow: 0 0 20px rgba(102, 126, 234, 0.3);
      background: rgba(255, 255, 255, 0.1);
    }

    /* Select styles */
    .select {
      padding: 10px 16px;
      border: 1px solid rgba(71, 85, 105, 0.4);
      border-radius: 4px;
      background: rgba(30, 41, 59, 0.8);
      backdrop-filter: blur(10px);
      color: #ffffff;
      cursor: pointer;
      min-width: 120px;
      transition: all 0.2s ease;
      font-weight: 500;
      position: relative;
      box-shadow:
        0 2px 8px rgba(0, 0, 0, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.05);
      font-size: 14px;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .select::after {
      content: '🌐';
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      pointer-events: none;
      font-size: 16px;
      opacity: 0.8;
    }

    .select {
      padding-left: 40px;
    }

    .select:focus,
    .select:hover {
      border-color: rgba(59, 130, 246, 0.6);
      background: rgba(51, 65, 85, 0.9);
      box-shadow:
        0 4px 12px rgba(0, 0, 0, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.1);
      outline: none;
      transform: translateY(-1px);
    }

    .select option {
      background: #2a2a3e;
      color: #ffffff;
      padding: 12px 16px;
      border-radius: 4px;
      margin: 2px 0;
    }

    /* Avatar styles */
    .avatar {
      width: 36px;
      height: 36px;
      border-radius: 4px;
      background: linear-gradient(180deg, #3b82f6 0%, #1e40af 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 16px;
      font-weight: 700;
      box-shadow:
        0 2px 6px rgba(0, 0, 0, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.1);
      transition: all 0.2s ease;
      position: relative;
      flex-shrink: 0;
      overflow: hidden;
      border: 1px solid rgba(30, 64, 175, 0.3);
    }

    .avatar::after {
      content: '';
      position: absolute;
      top: -3px;
      right: -3px;
      width: 14px;
      height: 14px;
      background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
      border-radius: 50%;
      border: 2px solid rgba(30, 30, 46, 0.8);
      animation: pulse 2s infinite;
    }

    @keyframes pulse {

      0%,
      100% {
        opacity: 1;
        transform: scale(1);
      }

      50% {
        opacity: 0.7;
        transform: scale(1.1);
      }
    }

    @keyframes profileGlow {

      0%,
      100% {
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3), 0 0 0 3px rgba(102, 126, 234, 0.3);
      }

      50% {
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4), 0 0 0 3px rgba(102, 126, 234, 0.5);
      }
    }

    .profile-btn:hover .avatar {
      animation: profileGlow 2s ease-in-out infinite;
    }

    .avatar:hover {
      transform: scale(1.05);
      box-shadow:
        0 10px 30px rgba(0, 0, 0, 0.4),
        0 0 0 4px rgba(102, 126, 234, 0.5);
    }

    .avatar img {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      object-fit: cover;
      object-position: center;
      display: block;
    }

    /* Profile button enhancement */
    .profile-btn {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 8px 16px;
      border-radius: 4px;
      background: rgba(30, 41, 59, 0.8);
      border: 1px solid rgba(71, 85, 105, 0.4);
      transition: all 0.2s ease;
      position: relative;
      overflow: hidden;
      min-height: 48px;
      min-width: 200px;
      white-space: nowrap;
    }

    .profile-btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .profile-btn:hover::before {
      opacity: 1;
    }

    .profile-btn:hover {
      background: rgba(51, 65, 85, 0.9);
      border-color: rgba(59, 130, 246, 0.6);
      transform: translateY(-1px);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .profile-info {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      position: relative;
      z-index: 1;
      min-width: 140px;
      flex: 1;
    }

    .profile-name {
      font-size: 14px;
      font-weight: 600;
      color: #ffffff;
      margin: 0;
      line-height: 1.3;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      max-width: 140px;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .profile-role {
      font-size: 11px;
      color: rgba(148, 163, 184, 0.9);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin: 1px 0 0 0;
      font-weight: 500;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Badge styles */
    .badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      min-width: 24px;
      justify-content: center;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
      transition: all 0.3s ease;
    }

    .badge:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    .badge-gold {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: #fff;
    }

    .badge-blue {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: #fff;
    }

    .badge-default {
      background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
      color: #fff;
    }

    /* List styles */
    .mail-item {
      display: flex;
      align-items: flex-start;
      padding: 16px 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.05);
      cursor: pointer;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
    }

    .mail-item::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      bottom: 0;
      width: 4px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      transform: scaleY(0);
      transition: transform 0.3s ease;
    }

    .mail-item:hover::before {
      transform: scaleY(1);
    }

    .mail-item:hover {
      background: rgba(255, 255, 255, 0.08);
      transform: translateX(8px);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    }

    .mail-item:last-child {
      border-bottom: none;
    }

    .mail-item-avatar {
      margin-right: 12px;
      margin-left: 0;
    }

    [dir="rtl"] .mail-item-avatar {
      margin-right: 0;
      margin-left: 12px;
    }

    .mail-item-content {
      flex: 1;
      min-width: 0;
    }

    .mail-item-title {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 4px;
    }

    .mail-item-title span {
      font-size: 14px;
    }

    .mail-item-meta {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .mail-item-meta span {
      font-size: 12px;
      color: var(--muted);
    }

    /* Grid System */
    .row {
      display: grid;
      grid-template-columns: minmax(320px, 28%) 1fr;
      grid-gap: 24px;
      width: 100%;
      align-items: start;
      box-sizing: border-box;
      padding: 0;
      margin: 0;
    }

    .col {
      position: relative;
      box-sizing: border-box;
      overflow: hidden;
    }

    .col.col-md-5.col-lg-4 {
      grid-column: 1;
      min-width: 320px;
      max-width: 100%;
    }

    .col.col-md-19.col-lg-20 {
      grid-column: 2;
      min-width: 0;
      width: 100%;
    }

    .col-xs-12,
    .col-xs-24,
    .col-sm-6,
    .col-sm-12,
    .col-md-5,
    .col-md-8,
    .col-md-12,
    .col-md-19,
    .col-lg-4,
    .col-lg-6,
    .col-lg-8,
    .col-lg-20 {
      width: auto;
    }

    /* Typography */
    .text-secondary {
      color: rgba(255, 255, 255, 0.7);
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-size: 13px;
    }

    .text-strong {
      font-weight: 700;
      color: #ffffff;
      font-size: 16px;
    }

    /* Utilities */
    .space {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .divider {
      border: none;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      margin: 16px 0;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      height: 1px;
    }

    .hide-xs {
      display: inline-flex;
    }

    .only-xs-flex {
      display: none;
    }

    /* Drawer overlay */
    .drawer-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.7);
      backdrop-filter: blur(8px);
      z-index: 1000;
      display: none;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .drawer-overlay.active {
      display: block;
      opacity: 1;
    }

    .drawer {
      position: fixed;
      top: 0;
      bottom: 0;
      width: 320px;
      background: rgba(30, 30, 46, 0.95);
      backdrop-filter: blur(20px);
      border-right: 1px solid rgba(255, 255, 255, 0.1);
      z-index: 1001;
      transform: translateX(-100%);
      transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      padding: 24px;
      overflow-y: auto;
      box-shadow: 4px 0 32px rgba(0, 0, 0, 0.5);
    }

    [dir="rtl"] .drawer {
      right: 0;
      transform: translateX(100%);
      border-right: none;
      border-left: 1px solid rgba(255, 255, 255, 0.1);
      box-shadow: -4px 0 32px rgba(0, 0, 0, 0.5);
    }

    [dir="ltr"] .drawer {
      left: 0;
    }

    .drawer.active {
      transform: translateX(0);
    }

    .drawer-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      padding-bottom: 16px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .drawer-close {
      background: rgba(255, 255, 255, 0.1);
      border: none;
      color: #ffffff;
      font-size: 18px;
      cursor: pointer;
      padding: 8px;
      border-radius: 8px;
      transition: all 0.3s ease;
    }

    .drawer-close:hover {
      background: rgba(255, 107, 107, 0.3);
      transform: scale(1.1);
    }

    /* Form Styles */
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 20px;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .form-label {
      font-size: 12px;
      color: rgba(255, 255, 255, 0.8);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-weight: 600;
    }

    .form-select {
      padding: 12px 16px;
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 8px;
      background: rgba(255, 255, 255, 0.05);
      color: #ffffff;
      font-size: 14px;
      transition: all 0.3s ease;
    }

    .form-select:focus {
      outline: none;
      border-color: rgba(102, 126, 234, 0.5);
      box-shadow: 0 0 20px rgba(102, 126, 234, 0.3);
      background: rgba(255, 255, 255, 0.1);
    }

    .form-select option {
      background: #2a2a3e;
      color: #ffffff;
    }

    .pagination {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      margin-top: 20px;
      padding: 20px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .pagination-info {
      margin-left: auto;
      color: rgba(255, 255, 255, 0.7);
      font-size: 14px;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .hide-xs {
        display: none !important;
      }

      .only-xs-flex {
        display: inline-flex !important;
      }

      body {
        padding: 0;
      }

      .mail-shell {
        border-radius: 0;
        min-height: 100vh;
      }

      .navbar-container {
        padding: 12px 16px;
        gap: 12px;
      }

      .main-content {
        padding: 16px;
      }

      .row {
        grid-template-columns: 1fr;
        grid-template-rows: auto auto;
        gap: 16px;
      }

      .col.col-md-5.col-lg-4 {
        grid-column: 1;
        grid-row: 1;
        display: none;
        /* Hide sidebar on mobile, use drawer instead */
      }

      .col.col-md-19.col-lg-20 {
        grid-column: 1;
        grid-row: 2;
      }

      .navbar-right {
        min-width: auto;
      }

      .profile-btn {
        min-width: auto;
        padding: 8px 12px;
      }

      .mail-header {
        border-radius: 12px 12px 0 0;
      }

      .sider-like {
        min-height: unset;
        padding: 16px;
        max-width: none;
      }

      .content-like {
        min-height: 400px;
      }

      .mail-list {
        max-height: 350px;
      }

      .ellipsis-1 {
        max-width: 44vw;
      }

      .btn {
        height: 44px;
        font-size: 16px;
      }

      .form-grid {
        grid-template-columns: 1fr;
        gap: 12px;
      }
    }

    @media (min-width: 769px) and (max-width: 1024px) {
      .row {
        grid-template-columns: minmax(300px, 32%) 1fr;
        gap: 20px;
      }
    }

    @media (min-width: 1400px) {
      .mail-shell {
        max-width: 1400px;
      }

      .row {
        grid-template-columns: minmax(320px, 25%) 1fr;
        gap: 32px;
      }

      .mail-list {
        max-height: 650px;
      }
    }

    @media (min-width: 769px) {
      .only-xs-flex {
        display: none !important;
      }
    }

    /* Safe area on notched phones */
    @supports(padding:max(0px)) {
      .mail-header {
        padding-inline-start: max(8px, env(safe-area-inset-left));
        padding-inline-end: max(8px, env(safe-area-inset-right));
      }
    }
  </style>
</head>

<body>
  <div class="mail-shell">
    <!-- Header -->
    <div class="mail-header">
      <div class="navbar-container">
        <!-- Left Section: Brand + Menu -->
        <div class="navbar-section navbar-left">
          <button class="btn btn-text only-xs-flex" onclick="toggleDrawer()" style="display: none;">☰</button>
          <div class="brand">
            <span><?= e($payload['t']['app_name']) ?></span>
          </div>
        </div>

        <!-- Center Section: Primary Actions -->
        <div class="navbar-section navbar-center">
          <a href="<?= e($payload['urls']['home']) ?>" class="btn hide-xs">🏠 <?= e($payload['t']['home']) ?></a>
          <a href="<?= e($payload['urls']['compose']) ?>"
            class="btn btn-primary hide-xs"><?= e($payload['t']['compose']) ?></a>
          <select class="select hide-xs" onchange="changeLanguage(this.value)">
            <?php foreach ($payload['langOptions'] as $opt): ?>
              <option value="<?= e($opt['url']) ?>" <?= $opt['value'] === $payload['lang'] ? 'selected' : '' ?>>
                <?= e($opt['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Right Section: User Actions + Profile -->
        <div class="navbar-section navbar-right">
          <a href="<?= e($payload['urls']['logout']) ?>"
            class="btn btn-danger hide-xs"><?= e($payload['t']['logout']) ?></a>

          <button class="btn btn-text profile-btn"
            onclick="window.location.href='<?= e($payload['urls']['profile']) ?>'">
            <div class="avatar">
              <?php if ($payload['user']['pic']): ?>
                <img src="<?= e($payload['user']['pic']) ?>" alt="Profile Picture">
              <?php else: ?>
                <?= e(substr($payload['user']['fullname'], 0, 1)) ?>
              <?php endif; ?>
            </div>
            <div class="profile-info hide-xs">
              <div class="profile-name"><?= e($payload['user']['fullname']) ?></div>
              <div class="profile-role">Online</div>
            </div>
          </button>
        </div>
      </div>
    </div>

    <div class="main-content">
      <!-- Filters -->
      <div class="filters-card">
        <div class="text-secondary"><?= e($payload['t']['filters']) ?></div>
        <hr class="divider">

        <form method="GET" action="../index.php">
          <input type="hidden" name="page" value="inbox">

          <div class="form-grid">
            <div class="form-group">
              <label class="form-label"><?= e($payload['t']['from']) ?></label>
              <select name="from_id" class="form-select">
                <option value=""><?= e($payload['t']['from']) ?></option>
                <?php foreach ($payload['senders'] as $sender): ?>
                  <option value="<?= e($sender['id']) ?>" <?= $payload['filters']['from_id'] == $sender['id'] ? 'selected' : '' ?>>
                    <?= e($sender['fullname']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label"><?= e($payload['t']['dept']) ?></label>
              <select name="dept_id" class="form-select">
                <option value=""><?= e($payload['t']['dept']) ?></option>
                <?php foreach ($payload['departments'] as $dept): ?>
                  <option value="<?= e($dept['id']) ?>" <?= $payload['filters']['dept_id'] == $dept['id'] ? 'selected' : '' ?>>
                    <?= e($dept['name'] ?: '—') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label"><?= e($payload['t']['status']) ?></label>
              <select name="is_read" class="form-select">
                <option value=""><?= e($payload['t']['status']) ?></option>
                <option value="0" <?= $payload['filters']['is_read'] === 0 ? 'selected' : '' ?>>
                  <?= e($payload['t']['new']) ?>
                </option>
                <option value="1" <?= $payload['filters']['is_read'] === 1 ? 'selected' : '' ?>>
                  <?= e($payload['t']['read']) ?>
                </option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label"><?= e($payload['t']['files_q']) ?></label>
              <select name="has_files" class="form-select">
                <option value=""><?= e($payload['t']['files_q']) ?></option>
                <option value="1" <?= $payload['filters']['has_files'] === 1 ? 'selected' : '' ?>>
                  <?= e($payload['t']['yes']) ?>
                </option>
                <option value="0" <?= $payload['filters']['has_files'] === 0 ? 'selected' : '' ?>>
                  <?= e($payload['t']['no']) ?>
                </option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label"><?= e($payload['t']['fromDate']) ?></label>
              <input type="date" name="date_from" value="<?= e($payload['filters']['date_from']) ?>" class="input">
            </div>

            <div class="form-group">
              <label class="form-label"><?= e($payload['t']['toDate']) ?></label>
              <input type="date" name="date_to" value="<?= e($payload['filters']['date_to']) ?>" class="input">
            </div>
          </div>

          <div class="space">
            <button type="submit" class="btn btn-primary"><?= e($payload['t']['apply']) ?></button>
            <a href="../index.php?page=inbox" class="btn"><?= e($payload['t']['reset']) ?></a>
          </div>
        </form>
      </div>

      <div class="row main-row">
        <!-- Sidebar -->
        <div class="col col-md-5 col-lg-4" id="sidebar">
          <div class="sider-like">
            <div class="text-secondary"><?= e($payload['t']['folders']) ?></div>
            <hr class="divider">

            <a href="<?= e($payload['urls']['home']) ?>"
              class="btn btn-block btn-text"><?= e($payload['t']['home']) ?></a>
            <a href="<?= e($payload['urls']['inbox']) ?>" class="btn btn-block btn-text"
              style="justify-content: space-between;">
              <span><?= e($payload['t']['inbox']) ?></span>
              <span class="badge badge-gold"><?= count($payload['list']) ?></span>
            </a>

            <a href="<?= e($payload['urls']['sent']) ?>" class="btn btn-block btn-text">
              <span><?= e($payload['t']['sent']) ?></span>
            </a>

            <hr class="divider">
            <a href="<?= e($payload['urls']['compose']) ?>" class="btn btn-block"><?= e($payload['t']['compose']) ?></a>

            <hr class="divider">
            <a href="<?= e($payload['urls']['problem_report']) ?>"
              class="btn btn-block"><?= e($payload['t']['problem_report']) ?></a>

            <hr class="divider">
            <a href="<?= e($payload['urls']['violation_referral']) ?>"
              class="btn btn-block"><?= e($payload['t']['violation_referral']) ?></a>

            <?php if ($can_see_cases): ?>
              <hr class="divider">
              <a href="<?= e($payload['urls']['cases']) ?>" class="btn btn-block"><?= e($payload['t']['cases_btn']) ?></a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Main Content -->
        <div class="col col-md-19 col-lg-20">
          <div class="content-like">
            <div class="list-head">
              <span class="text-strong"><?= e($payload['t']['inbox']) ?></span>
              <div class="space">
                <span class="badge badge-default"><?= e($payload['t']['showing']) ?>:
                  <?= count($payload['list']) ?></span>
                <span class="badge badge-gold"><?= e($payload['t']['of']) ?>:
                  <?= number_format($payload['pagination']['total']) ?></span>
              </div>
            </div>

            <div class="mail-list">
              <?php foreach ($payload['list'] as $m): ?>
                <?php
                $title = trim($m['subject'] ?? '') ?: '(No subject)';
                $sender = trim($m['sender_name'] ?? '') ?: ('ID#' . $m['sender_id']);
                $dept = trim($m['sender_department_name'] ?? '') ?: '—';
                $isUnread = (string) $m['message_read'] === '0';
                $when = $m['created_at'] ?? '';
                $hasFiles = (string) $m['has_files'] === '1';
                $initials = strtoupper(substr(trim($sender), 0, 1)) ?: 'U';
                ?>
                <div class="mail-item"
                  onclick="window.location.href='<?= e($payload['urls']['open'] . urlencode($m['message_id'])) ?>'">
                  <div class="mail-item-avatar">
                    <div class="avatar"><?= e($initials) ?></div>
                  </div>
                  <div class="mail-item-content">
                    <div class="mail-item-title">
                      <span class="ellipsis-1 <?= $isUnread ? 'is-unread' : '' ?>"><?= e($title) ?></span>
                      <?php if ($isUnread): ?>
                        <span class="badge badge-gold"><?= e($payload['t']['new']) ?></span>
                      <?php endif; ?>
                      <?php if ($hasFiles): ?>
                        <span style="font-size: 16px;">📎</span>
                      <?php endif; ?>
                    </div>
                    <div class="mail-item-meta">
                      <span class="mono ellipsis-1"><?= e($sender) ?></span>
                      <span class="text-secondary"><?= e($dept) ?></span>
                      <?php if ($when): ?>
                        <span class="text-secondary"><?= e($when) ?></span>
                      <?php endif; ?>
                      <span><?= e(t('classification')) ?>: <?= getClassification($m['message_id']) ?></span>

                    </div>
                  </div>
                </div>
              <?php endforeach; ?>

              <?php if (empty($payload['list'])): ?>
                <div style="padding: 40px; text-align: center; color: rgba(255, 255, 255, 0.6);">
                  <div style="font-size: 48px; margin-bottom: 16px;">📭</div>
                  <div>No messages found</div>
                </div>
              <?php endif; ?>
            </div>

            <!-- Pagination -->
            <div class="pagination">
              <?php if ($payload['pagination']['page'] > 1): ?>
                <a href="<?= e($base . $sep . 'page=' . ($payload['pagination']['page'] - 1) . '&per=' . $payload['pagination']['per']) ?>"
                  class="btn">
                  ← <?= e($payload['t']['prev']) ?>
                </a>
              <?php endif; ?>

              <span class="badge badge-default">
                <?= e($payload['pagination']['page']) ?> / <?= e($payload['pagination']['pages']) ?>
              </span>

              <?php if ($payload['pagination']['page'] < $payload['pagination']['pages']): ?>
                <a href="<?= e($base . $sep . 'page=' . ($payload['pagination']['page'] + 1) . '&per=' . $payload['pagination']['per']) ?>"
                  class="btn">
                  <?= e($payload['t']['next']) ?> →
                </a>
              <?php endif; ?>

              <div class="pagination-info">
                <?= e($payload['t']['showing']) ?> <?= count($payload['list']) ?> <?= e($payload['t']['of']) ?>
                <?= number_format($payload['pagination']['total']) ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Mobile Drawer -->
  <div class="drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>
  <div class="drawer" id="drawer">
    <div class="drawer-header">
      <span class="text-strong"><?= e($payload['t']['folders']) ?></span>
      <button class="drawer-close" onclick="closeDrawer()">✕</button>
    </div>

    <a href="<?= e($payload['urls']['home']) ?>" class="btn btn-block btn-text" style="margin-bottom: 8px;">
      🏠 <?= e($payload['t']['home']) ?>
    </a>

    <a href="<?= e($payload['urls']['inbox']) ?>" class="btn btn-block btn-text"
      style="justify-content: space-between; margin-bottom: 8px;">
      <span><?= e($payload['t']['inbox']) ?></span>
      <span class="badge badge-gold"><?= count($payload['list']) ?></span>
    </a>

    <a href="<?= e($payload['urls']['sent']) ?>" class="btn btn-block btn-text" style="margin-bottom: 8px;">
      <span><?= e($payload['t']['sent']) ?></span>
    </a>

    <hr class="divider">
    <a href="<?= e($payload['urls']['compose']) ?>" class="btn btn-block"
      style="margin-bottom: 8px;"><?= e($payload['t']['compose']) ?></a>
    <a href="<?= e($payload['urls']['problem_report']) ?>" class="btn btn-block"
      style="margin-bottom: 8px;"><?= e($payload['t']['problem_report']) ?></a>
    <a href="<?= e($payload['urls']['violation_referral']) ?>" class="btn btn-block"
      style="margin-bottom: 8px;"><?= e($payload['t']['violation_referral']) ?></a>

    <?php if ($can_see_cases): ?>
      <hr class="divider">
      <a href="<?= e($payload['urls']['cases']) ?>" class="btn btn-block"
        style="margin-bottom: 8px;"><?= e($payload['t']['cases_btn']) ?></a>
    <?php endif; ?>

    <hr class="divider">
    <a href="<?= e($payload['urls']['logout']) ?>"
      class="btn btn-danger btn-block"><?= e($payload['t']['logout']) ?></a>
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

    function changeLanguage(url) {
      window.location.href = url;
    }

    // Handle responsive behavior
    function handleResize() {
      const sidebar = document.getElementById('sidebar');
      if (window.innerWidth >= 769) {
        sidebar.style.display = 'block';
        closeDrawer();
      } else {
        sidebar.style.display = 'none';
      }
    }

    window.addEventListener('resize', handleResize);
    handleResize(); // Initial call

    // Handle escape key to close drawer
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeDrawer();
      }
    });
  </script>
</body>

</html>