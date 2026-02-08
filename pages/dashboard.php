<?php
// pages/dashboard.php

use MODELS\MESSAGE;
use MODELS\USER;

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Configuration inherited from index.php

// Include theme system
require_once __DIR__ . '/../assets/STATICS/statics.php';
require_once __DIR__ . '/../functions/theme_switcher.php';
require_once __DIR__ . '/../functions/configuration/functions.php';

if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

$u = current_user();
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
  $q = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
} else {
  $q = '';
}
// quick counts

$stmt = $conn->prepare("SELECT 
  (SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0 and hide = 0) AS unread,
  (SELECT COUNT(*) FROM messages WHERE receiver_id=? and hide = 0 ) AS inbox_count,
  (SELECT COUNT(*) FROM view_messages_full WHERE sender_id=? and hide = 0 and case_id IS NULL) AS sent_count,
  (SELECT COUNT(*) FROM view_messages_full WHERE channel_receiver_user_id=? AND channel_receiver_read=0  and hide = 0) AS channel_unread,
  (SELECT COUNT(*) FROM view_messages_full WHERE channel_receiver_user_id=?  and hide = 0) AS channel_inbox_count
");
$stmt->bind_param('iiiii', $u['id'], $u['id'], $u['id'], $u['id'], $u['id']);
$stmt->execute();
$counts = $stmt->get_result()->fetch_assoc();

// latest messages for preview
$latest = MESSAGE::getInbox($u['id'], $q, 12, 0);


$can_see_cases = in_array($u['role'], ['SEC', 'CEO', 'CTO'], true);

// === Language options for the Select ===
$labels = ['ar' => 'العربية', 'en' => 'English', 'ur' => 'اردو', 'bn' => 'বাংলা'];
$langOptions = [];
foreach ($GLOBALS['_LANGS'] as $l) {
  $langOptions[] = ['value' => $l, 'label' => $labels[$l] ?? $l, 'url' => _url_with_lang($l)];
}

// var_dump($counts);

$payload = [
  'q' => $q,
  'dir' => html_dir(),
  'lang' => html_lang(),
  'langOptions' => $langOptions,
  'user' => ['fullname' => $u['fullname'], 'pic' => $u['pic']],
  'counts' => [
    'unread' => (int) $counts['unread'] + (int) $counts['channel_unread'],
    'inbox' => (int) $counts['inbox_count'] + (int) $counts['channel_inbox_count'],
    'sent' => (int) $counts['sent_count'],
  ],
  'latest' => $latest,
  'canSeeCases' => $can_see_cases,
  't' => [
    'app_name' => t('app_name'),
    'dashboard' => t('dashboard'),
    'home' => t('home'),
    'inbox' => t('inbox'),
    'outbox' => t('outbox'),
    'external_inbox' => t('external_inbox'),
    'external_outbox' => t('external_outbox'),
    'open_inbox' => t('open_inbox'),
    'open_sent' => t('open_sent'),
    'compose' => t('compose'),
    'logout' => t('logout'),
    'toggle_lang' => t('toggle_lang'),
    'welcome_fmt' => sprintf(t('welcome_fmt'), $u['fullname']),
    'unread' => t('unread'),
    'total' => t('total'),
    'total_sent' => t('total_sent'),
    'search_mail' => 'XXX-0001/2025' ?: 'Search mail',
    'folders' => t('folders') ?: 'Folders',
    'recent' => t('recent') ?: 'Recent',
    'cases_title' => t('cases_title'),
    'cases_desc' => t('cases_desc'),
    'cases_btn' => t('cases_btn'),
    'view' => t('view') ?: 'View',
    'problem_report' => t('problem_analysis') ?: 'Report a Problem',
    'violation_referral' => t('violation_referral') ?: 'Violation Referral',
    'project_implementation' => t('project_implementation') ?: 'وثيقة تنفيذ مشروع',
    'help_compose' => t('help_compose_title') ?: 'Message Writing Help',
    'documents' => t('documents') ?: 'المستندات',
    'case' => t('case') ?: 'مراسلة إدارية',
  ],
  'urls' => [
    'home' => '../index.php?page=dashboard',
    'inbox' => '../index.php?page=inbox',
    'sent' => '../index.php?page=sent',
    'compose' => '../index.php?page=compose',
    'logout' => '../index.php?action=logout',
    'profile' => '../index.php?page=profile',
    'cases' => '../index.php?page=cases',
    'externalInbox' => '../index.php?page=ex_inbox',
    'externalOut' => '../index.php?page=sent',
    'openMessage' => '../index.php?page=view&id=',
    'problem_report' => '../index.php?page=problem_analysis',
    'violation_referral' => '../index.php?page=violation_referral',
    'project_implementation' => '../index.php?page=project_implementation',
    'help_compose' => '../index.php?page=help_compose',
    'all_messages' => '../index.php?page=all_messages',
    'documents' => '../index.php?page=documents',
  ],
];
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="shortcut icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <link rel="stylesheet" href="assets/css/main.css">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e(t('dashboard')) ?></title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(180deg, var(--theme-primary_bg) 0%, var(--theme-secondary_bg) 100%);
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      min-height: 100vh;
      color: var(--theme-text_primary);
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
      background: var(--theme-backdrop_blur);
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
      /* Handle content overflow gracefully */
      /* Grid ensures no collision - no margins needed */
    }

    .content-like {
      padding: 0;
      min-height: 600px;
      overflow: auto;
      /* Handle content overflow gracefully */
      width: 100%;
      box-sizing: border-box;
      position: relative;
      /* Grid ensures no collision - no margins needed */
    }

    .main-content-wrapper {
      display: flex;
      flex-direction: column;
      gap: 20px;
      flex: 1;
    }

    .meta-cards {
      margin-top: 0;
      /* Remove margin since we're using gap in flex */
    }

    .meta-cards .row {
      margin: 0 -8px;
      gap: 12px;
    }

    .meta-cards .col {
      padding: 0 6px;
      min-width: 200px;
      /* Ensure cards have minimum width */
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
      /* Increased height for better ratio */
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
      /* Reserve space for name text */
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

    /* Card styles */
    .card {
      background: rgba(30, 41, 59, 0.8);
      border: 1px solid rgba(71, 85, 105, 0.3);
      border-radius: 8px;
      padding: 24px;
      margin-bottom: 0;
      cursor: pointer;
      transition: all 0.2s ease;
      position: relative;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
      opacity: 0;
      transition: opacity 0.4s ease;
    }

    .card:hover {
      border-color: rgba(59, 130, 246, 0.5);
      background: rgba(51, 65, 85, 0.9);
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3);
    }

    .card-title {
      margin: 0 0 12px 0;
      font-size: 24px;
      font-weight: 700;
      color: #ffffff;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.2;
    }

    .card-text {
      margin: 0;
      color: rgba(148, 163, 184, 0.9);
      font-size: 14px;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Section Layouts */
    .dashboard-section {
      width: 100%;
      margin-bottom: 32px;
    }

    .section-title {
      font-size: 18px;
      font-weight: 600;
      color: #ffffff;
      margin-bottom: 16px;
      padding-bottom: 8px;
      border-bottom: 2px solid rgba(59, 130, 246, 0.3);
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
      margin-bottom: 32px;
    }

    .actions-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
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

    /* Bulletproof Grid System - No Collisions Possible */
    .row {
      display: grid;
      grid-template-columns: minmax(320px, 28%) 1fr;
      /* Sidebar: min 320px, max 28% | Content: remaining space */
      grid-gap: 24px;
      /* Fixed gap between sections */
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
      /* Prevent content from breaking out */
    }

    /* Grid-based column system - No collision possible */
    .col.col-md-5.col-lg-4 {
      grid-column: 1;
      /* Always first column (sidebar) */
      min-width: 320px;
      max-width: 100%;
    }

    .col.col-md-19.col-lg-20 {
      grid-column: 2;
      /* Always second column (content) */
      min-width: 0;
      /* Allow shrinking */
      width: 100%;
    }

    /* Grid system overrides legacy width classes */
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
      /* Let grid handle sizing */
    }

    /* Divider */
    .divider {
      border: none;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      margin: 16px 0;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      height: 1px;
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

    /* Space utility */
    .space {
      display: flex;
      align-items: center;
      gap: 8px;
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

      /* Mobile: Stack vertically - impossible to collide */
      .row {
        grid-template-columns: 1fr;
        /* Single column layout */
        grid-template-rows: auto auto;
        /* Two rows */
        gap: 16px;
      }

      .col.col-md-5.col-lg-4 {
        grid-column: 1;
        grid-row: 1;
        /* Sidebar first */
      }

      .col.col-md-19.col-lg-20 {
        grid-column: 1;
        grid-row: 2;
        /* Content second */
      }

      .stats-grid,
      .actions-grid {
        grid-template-columns: 1fr;
        gap: 16px;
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
        /* Better touch targets */
      }

      .row {
        margin: 0 -4px;
        gap: 8px;
      }

      .col {
        padding: 0 4px;
        margin-bottom: 8px;
      }

      .main-content-wrapper {
        gap: 16px;
      }

      .meta-cards .row {
        gap: 8px;
      }

      .meta-cards .col {
        min-width: unset;
      }
    }

    @media (min-width: 769px) and (max-width: 1024px) {

      /* Tablet: Adjust grid for better proportions */
      .row {
        grid-template-columns: minmax(300px, 32%) 1fr;
        /* Wider sidebar on tablets */
        gap: 20px;
      }
    }

    @media (min-width: 1400px) {

      /* Large desktop: Optimize grid for large screens */
      .mail-shell {
        max-width: 1400px;
      }

      .row {
        grid-template-columns: minmax(320px, 25%) 1fr;
        /* Optimal proportions for large screens */
        gap: 32px;
        /* More spacing on large screens */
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
  <!-- Theme Switcher -->
  <?= renderThemeSwitcher() ?>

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
      <div class="row main-row">
        <!-- Sidebar -->
        <div class="col col-md-5 col-lg-4" id="sidebar">
          <div class="sider-like">
            <div class="text-secondary"><?= e($payload['t']['folders']) ?></div>
            <hr class="divider">

            <a href="<?= e($payload['urls']['inbox']) ?>" class="btn btn-block btn-text"
              style="justify-content: space-between;">
              <span><?= e($payload['t']['inbox']) ?></span>
              <span class="badge badge-gold"><?= e($payload['counts']['inbox']) ?></span>
            </a>

            <a href="<?= e($payload['urls']['sent']) ?>" class="btn btn-block btn-text"
              style="justify-content: space-between;">
              <span><?= e($payload['t']['outbox']) ?></span>
              <span class="badge badge-blue"><?= e($payload['counts']['sent']) ?></span>
            </a>

            <a href="<?= e($payload['urls']['documents']) ?>" class="btn btn-block btn-text">
              <span>📁 <?= e($payload['t']['documents']) ?></span>
            </a>

            <hr class="divider">
            <a href="<?= e($payload['urls']['compose']) ?>" class="btn btn-block"><?= e($payload['t']['compose']) ?></a>

            <hr class="divider">
            <a href="<?= e($payload['urls']['problem_report']) ?>"
              class="btn btn-block"><?= e($payload['t']['problem_report']) ?></a>

            <hr class="divider">
            <a href="<?= e($payload['urls']['violation_referral']) ?>"
              class="btn btn-block"><?= e($payload['t']['violation_referral']) ?></a>

            <?php if ($payload['canSeeCases']): ?>
              <hr class="divider">
              <a href="<?= e($payload['urls']['cases']) ?>" class="btn btn-block"><?= e($payload['t']['cases_btn']) ?></a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Main Content -->
        <div class="col col-md-19 col-lg-20">
          <div class="main-content-wrapper">
            <!-- Mail List -->
            <div class="content-like">
              <div class="list-head">
                <span class="text-strong"><?= e($payload['t']['recent']) ?></span>
                <div class="space">
                  <span class="badge badge-gold"><?= e($payload['t']['unread']) ?>:
                    <?= e($payload['counts']['unread']) ?></span>
                  <span class="badge badge-default"><?= e($payload['t']['total']) ?>:
                    <?= e($payload['counts']['inbox']) ?></span>
                </div>
              </div>

              <div class="mail-list">
                <?php foreach ($payload['latest'] as $m): ?>
                  <?php
                  $title = trim($m->subject ?? '') ?: '(No subject)';
                  $sender = trim($m->sender_name ?? '') ?: ('ID#' . $m->sender_id);
                  if ($m->send_as != 0) {
                    $sender_user = USER::getById($m->send_as);
                    $sender = $sender_user->fullname ?? $sender;
                  }
                  $isUnread = !$m->is_read;
                  $when = $m->created_at ?? '';
                  $isCase = $m->case_id !== NULL;
                  $channel_receiver_read = (string) $m->channel_receiver_read === '0';
                  if ($m->channel_id !== NULL && $channel_receiver_read) {
                    $isUnread = true;
                  } elseif ($m->channel_id !== NULL && !$channel_receiver_read) {
                    $isUnread = false;
                  }
                  $initials = strtoupper(substr(trim($sender), 0, 1)) ?: 'U';
                  ?>
                  <div class="mail-item"
                    onclick="window.location.href='<?= e($payload['urls']['openMessage'] . urlencode($m->id)) ?>'">
                    <div class="mail-item-avatar">
                      <div class="avatar"><?= e($initials) ?></div>
                    </div>
                    <div class="mail-item-content">
                      <div class="mail-item-title">
                        <span class="ellipsis-1 <?= $isUnread ? 'is-unread' : '' ?>"><?= e($title) ?></span>
                        <?php if ($isUnread): ?>
                          <span class="badge badge-gold"><?= e($payload['t']['unread']) ?></span>
                        <?php endif; ?>
                        <?php if ($isCase): ?>
                          <span class="badge badge-default"><?= e($payload['t']['case']) ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="mail-item-meta">
                        <span class="mono ellipsis-1"><?= e($sender) ?></span>
                        <?php if ($when): ?>
                          <span class="text-secondary"><?= e($when) ?></span>
                        <?php endif; ?>
                        <span><?= e(t('classification')) ?>: <?= getClassification($m->id) ?></span>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Meta Cards -->
            <div class="meta-cards">
              <div class="row">
                <div class="col col-xs-12 col-sm-6 col-md-6 col-lg-8">
                  <div class="card">
                    <div class="card-text"><?= e($payload['t']['inbox']) ?></div>
                    <div class="card-title"><?= e($payload['counts']['inbox']) ?></div>
                  </div>
                </div>

                <div class="col col-xs-12 col-sm-6 col-md-6 col-lg-8">
                  <div class="card">
                    <div class="card-text"><?= e($payload['t']['unread']) ?></div>
                    <div class="card-title" style="color: #faad14;"><?= e($payload['counts']['unread']) ?></div>
                  </div>
                </div>

                <div class="col col-xs-12 col-sm-12 col-md-12 col-lg-8">
                  <div class="card">
                    <div class="card-text"><?= e($payload['t']['total_sent']) ?></div>
                    <div class="card-title"><?= e($payload['counts']['sent']) ?></div>
                  </div>
                </div>

                <?php if ($payload['canSeeCases']): ?>
                  <div class="col col-xs-24 col-sm-12 col-md-12">
                    <div class="card">
                      <div class="card-title"><?= e($payload['t']['cases_title']) ?></div>
                      <p style="margin: 8px 0; color: var(--muted);"><?= e($payload['t']['cases_desc']) ?></p>
                      <a href="<?= e($payload['urls']['cases']) ?>" class="btn"><?= e($payload['t']['cases_btn']) ?></a>
                    </div>
                  </div>
                <?php endif; ?>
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

    <a href="<?= e($payload['urls']['inbox']) ?>" class="btn btn-block btn-text"
      style="justify-content: space-between; margin-bottom: 8px;">
      <span><?= e($payload['t']['inbox']) ?></span>
      <span class="badge badge-gold"><?= e($payload['counts']['inbox']) ?></span>
    </a>

    <a href="<?= e($payload['urls']['sent']) ?>" class="btn btn-block btn-text"
      style="justify-content: space-between; margin-bottom: 8px;">
      <span><?= e($payload['t']['outbox']) ?></span>
      <span class="badge badge-blue"><?= e($payload['counts']['sent']) ?></span>
    </a>

    <a href="<?= e($payload['urls']['documents']) ?>" class="btn btn-block btn-text" style="margin-bottom: 8px;">
      <span>📁 <?= e($payload['t']['documents']) ?></span>
    </a>

    <hr class="divider">
    <a href="<?= e($payload['urls']['compose']) ?>" class="btn btn-block"
      style="margin-bottom: 8px;"><?= e($payload['t']['compose']) ?></a>
    <a href="<?= e($payload['urls']['help_compose']) ?>" class="btn btn-block"
      style="margin-bottom: 8px; background-color: #17a2b8; color: white;"
      title="<?= e($payload['t']['help_compose']) ?>">
      <i class="fas fa-question-circle"></i> <?= e($payload['t']['help_compose']) ?>
    </a>
    <a href="<?= e($payload['urls']['problem_report']) ?>" class="btn btn-block"
      style="margin-bottom: 8px;"><?= e($payload['t']['problem_report']) ?></a>
    <a href="<?= e($payload['urls']['violation_referral']) ?>" class="btn btn-block"
      style="margin-bottom: 8px;"><?= e($payload['t']['violation_referral']) ?></a>

    <?php if ($payload['canSeeCases']): ?>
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