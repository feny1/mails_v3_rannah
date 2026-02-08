<?php
// /pages/profile.php (no external JS; mobile-friendly)

use MODELS\USER;

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Configuration inherited from index.php

$u = USER::getById($_SESSION['user']['id'] ?? 0);
$users = getUsersIDs();
$can_view_other_mailboxes = in_array($u->role, ['CEO', 'CTO', 'SEC'], true);
// $_GET['user_id'] to view other profiles (if CEO)
if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
  $view_user_id = (int) $_GET['user_id'];
  $u = USER::getById($view_user_id);
} else {
  $can_view_other_mailboxes = true; // can always view own mailboxes
}

/** Helpers */
if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}
if (!function_exists('tt')) {
  function tt($key, $fallback)
  {
    return function_exists('t') ? t($key) : $fallback;
  }
}

/* Language dropdown options (from lang.php) */
$labels = ['ar' => 'العربية', 'en' => 'English', 'ur' => 'اردو', 'bn' => 'বাংলা'];
$langOptions = [];
foreach ($GLOBALS['_LANGS'] as $l) {
  $langOptions[] = ['value' => $l, 'label' => $labels[$l] ?? $l, 'url' => _url_with_lang($l)];
}
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="shortcut icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e(tt('profile', 'Profile')) ?></title>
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
    }

    .brand::before {
      content: '■';
      font-size: 16px;
      margin-right: 4px;
      color: #3b82f6;
      font-weight: 900;
    }

    .brand span {
      background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .content-like {
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
      transition: all 0.3s ease;
      padding: 32px;
      min-height: 600px;
      width: 100%;
      box-sizing: border-box;
      position: relative;
      overflow: auto;
      margin-bottom: 24px;
    }

    .content-like:hover {
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
      border-color: rgba(255, 255, 255, 0.15);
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

    /* Profile Specific Styles */
    .profile-container {
      display: grid;
      grid-template-columns: 240px 1fr;
      gap: 40px;
      align-items: start;
      width: 100%;
    }

    .profile-avatar {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 20px;
      padding: 20px;
      background: rgba(255, 255, 255, 0.03);
      border-radius: 16px;
      border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .avatar {
      width: 180px;
      height: 180px;
      border-radius: 50%;
      object-fit: cover;
      border: 4px solid rgba(255, 255, 255, 0.2);
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
      transition: all 0.3s ease;
    }

    .avatar:hover {
      transform: scale(1.05);
      border-color: rgba(59, 130, 246, 0.5);
      box-shadow: 0 12px 40px rgba(59, 130, 246, 0.2);
    }

    .profile-avatar h2 {
      color: white;
      margin: 8px 0 4px 0;
      font-size: 20px;
      text-align: center;
      font-weight: 600;
    }

    .profile-avatar p {
      color: rgba(255, 255, 255, 0.7);
      margin: 0;
      font-size: 14px;
      text-align: center;
      font-weight: 500;
    }

    .profile-info {
      display: grid;
      gap: 20px;
    }

    .info-row {
      display: grid;
      grid-template-columns: 200px 1fr;
      gap: 16px;
      align-items: center;
      padding: 16px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .info-row:last-child {
      border-bottom: none;
    }

    .info-label {
      color: rgba(255, 255, 255, 0.7);
      font-weight: 500;
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .info-value {
      color: white;
      font-weight: 600;
      font-size: 16px;
    }

    .info-value.muted {
      color: rgba(255, 255, 255, 0.6);
      font-weight: 400;
    }

    .language-selector {
      padding: 8px 12px;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 8px;
      color: white;
      font-size: 14px;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .language-selector:hover {
      background: rgba(255, 255, 255, 0.2);
    }

    .language-selector option {
      background: #1e293b;
      color: white;
    }

    .profile-hint {
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 12px;
      padding: 20px;
      margin-top: 24px;
    }

    .profile-hint p {
      color: rgba(255, 255, 255, 0.7);
      margin: 0;
      font-size: 14px;
      line-height: 1.6;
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
        padding: 20px;
      }

      .profile-container {
        grid-template-columns: 1fr;
        gap: 24px;
        text-align: left;
      }

      .profile-avatar {
        align-items: center;
        padding: 16px;
        margin-bottom: 16px;
      }

      .avatar {
        width: 120px;
        height: 120px;
      }

      .profile-avatar h2 {
        font-size: 18px;
      }

      .profile-avatar p {
        font-size: 13px;
      }

      .info-row {
        grid-template-columns: 1fr;
        gap: 8px;
        text-align: left;
        padding: 12px 0;
      }

      .info-label {
        font-size: 12px;
      }

      .info-value {
        font-size: 14px;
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
  <div class="mail-shell">
    <div class="mail-header">
      <div class="navbar-container">
        <!-- Mobile Menu Button -->
        <button class="mobile-menu-btn" onclick="toggleDrawer()" aria-label="Menu">☰</button>

        <!-- Brand Section -->
        <div class="navbar-section navbar-left">
          <div class="brand" onclick="window.location.href='index.php?page=dashboard'">
            <span><?= e(tt('al_rannah_sa', 'Al Rannah SA')) ?></span>
          </div>
        </div>

        <!-- Center Navigation (Desktop) -->
        <div class="navbar-section navbar-center">
          <a href="index.php?page=dashboard" class="nav-link">
            🏠 <?= e(tt('dashboard', 'Dashboard')) ?>
          </a>
          <a href="index.php?page=inbox" class="nav-link">
            📥 <?= e(tt('inbox', 'Inbox')) ?>
          </a>
          <a href="index.php?page=sent" class="nav-link">
            📤 <?= e(tt('sent', 'Sent')) ?>
          </a>
          <a href="index.php?page=cases" class="nav-link">
            📋 <?= e(tt('cases', 'Cases')) ?>
          </a>
        </div>

        <!-- Right Section -->
        <div class="navbar-section navbar-right">
          <span style="color: rgba(255,255,255,0.8); font-size: 14px; margin-right: 16px;">
            <?= e($u->username) ?>
          </span>
          <a href="index.php?action=logout" class="btn btn-secondary">
            🚪 <?= e(tt('logout', 'Logout')) ?>
          </a>
        </div>
      </div>
    </div>

    <div class="main-content">
      <div class="content-like">
        <div class="profile-container">
          <div class="profile-avatar">
            <img src="<?= e($u->pic ?? 'https://mails.alrannah.sa/assets/user_pics/default.png') ?>"
              alt="<?= e($u->fullname ?? $u->username) ?>" class="avatar">
            <h2><?= e($u->fullname ?? $u->username) ?></h2>
            <p><?= e(getJobArabicTitle($u->role ?? '')) ?></p>
          </div>

          <div class="profile-info">

            <?php if ($can_view_other_mailboxes): ?>
              <!-- User Selection -->
              <div class="info-row">
                <div class="info-label">اختر مستخدم لعرض بياناته</div>
                <div class="info-value">
                  <select id="user-select" onchange="location.href='?page=profile&user_id='+this.value"
                    class="language-selector" style="width: 100%; max-width: 300px;">
                    <option value="">
                      << اختر مستخدمًا>>
                    </option>
                    <?php
                    $all_users = list_users();
                    foreach ($all_users as $user): ?>
                      <option value="<?= e($user['id']) ?>" <?= (isset($view_user_id) && $view_user_id == $user['id']) ? 'selected' : '' ?>>
                        <?= e($user['fullname'] ?? $user['username']) ?> (<?= e($user['username']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            <?php endif; ?>

            <div class="info-row">
              <div class="info-label"><?= e(tt('name', 'Name')) ?></div>
              <div class="info-value"><?= e($u->fullname ?? $u->username) ?></div>
            </div>

            <div class="info-row">
              <div class="info-label"><?= e(tt('email', 'Email')) ?></div>
              <div class="info-value"><?= e($u->email ?? ($u->username ?? '')) ?></div>
            </div>

            <div class="info-row">
              <div class="info-label"><?= e(tt('pmail', 'Personal Email')) ?></div>
              <div class="info-value muted">
                <?= e($u->pmail ?? 'Contact IT to receive notifications by your personal email') ?></div>
            </div>

            <div class="info-row">
              <div class="info-label"><?= e(tt('job_title', 'Job title')) ?></div>
              <div class="info-value"><?= e(getJobArabicTitle($u->role ?? '')) ?></div>
            </div>

            <div class="info-row">
              <div class="info-label"><?= e(tt('dept', 'Department')) ?></div>
              <div class="info-value"><?= e($u->getDepartmentName() ?? '') ?></div>
            </div>

            <div class="info-row">
              <div class="info-label"><?= e(tt('role', 'Role')) ?></div>
              <div class="info-value"><?= e($u->role ?? '') ?></div>
            </div>

          </div>
        </div>

        <?php if ($can_view_other_mailboxes && isset($view_user_id)): ?>
          <div class="profile-hint">
            <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-top: 16px;">
              <a href="index.php?page=inbox&uid=<?= (int) $u->id ?>" class="btn btn-primary">
                📥 <?= e(tt('view_inbox', 'View Inbox')) ?>
              </a>
              <a href="index.php?page=sent&uid=<?= (int) $u->id ?>" class="btn btn-secondary">
                📤 <?= e(tt('view_outbox', 'View Outbox')) ?>
              </a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Mobile Drawer Overlay -->
  <div class="drawer-overlay" onclick="closeDrawer()"></div>

  <!-- Mobile Navigation Drawer -->
  <div class="mobile-drawer">
    <div class="drawer-header">
      <div class="brand">
        <span><?= e(tt('navigation', 'Navigation')) ?></span>
      </div>
      <button class="drawer-close" onclick="closeDrawer()">×</button>
    </div>

    <ul class="drawer-nav">
      <li class="drawer-nav-item">
        <a href="index.php?page=dashboard" class="drawer-nav-link">
          <span class="drawer-nav-icon">🏠</span>
          <?= e(tt('dashboard', 'Dashboard')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="index.php?page=inbox" class="drawer-nav-link">
          <span class="drawer-nav-icon">📥</span>
          <?= e(tt('inbox', 'Inbox')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="index.php?page=sent" class="drawer-nav-link">
          <span class="drawer-nav-icon">📤</span>
          <?= e(tt('sent', 'Sent')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="index.php?page=cases" class="drawer-nav-link">
          <span class="drawer-nav-icon">📋</span>
          <?= e(tt('cases', 'Cases')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="index.php?page=profile" class="drawer-nav-link active">
          <span class="drawer-nav-icon">👤</span>
          <?= e(tt('profile', 'Profile')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="index.php?action=logout" class="drawer-nav-link">
          <span class="drawer-nav-icon">🚪</span>
          <?= e(tt('logout', 'Logout')) ?>
        </a>
      </li>
    </ul>
  </div>

  <script>
    function toggleDrawer() {
      const overlay = document.querySelector('.drawer-overlay');
      const drawer = document.querySelector('.mobile-drawer');

      overlay.classList.toggle('active');
      drawer.classList.toggle('active');

      if (overlay.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
      } else {
        document.body.style.overflow = '';
      }
    }

    function closeDrawer() {
      const overlay = document.querySelector('.drawer-overlay');
      const drawer = document.querySelector('.mobile-drawer');

      overlay.classList.remove('active');
      drawer.classList.remove('active');
      document.body.style.overflow = '';
    }

    // Close drawer on escape key
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeDrawer();
      }
    });
  </script>
</body>

</html>