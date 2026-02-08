<?php
// pages/tutorial.php
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Configuration inherited from index.php

if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

$u = current_user();

$labels = ['ar' => 'العربية', 'en' => 'English', 'ur' => 'اردو', 'bn' => 'বাংলা'];
$langOptions = [];
foreach ($GLOBALS['_LANGS'] as $l) {
  $langOptions[] = ['value' => $l, 'label' => $labels[$l] ?? $l, 'url' => _url_with_lang($l, /*keep_path*/ true)];
}

$t = [
  'app_name' => t('app_name') ?: 'Mail Center',
  'dashboard' => t('dashboard') ?: 'Dashboard',
  'tutorial' => t('tutorial') ?: 'Tutorial',
  'help' => t('help') ?: 'Help',
  'home' => t('home') ?: 'Home',
  'compose' => t('compose') ?: 'Compose',
  'logout' => t('logout') ?: 'Logout',
  'folders' => t('folders') ?: 'Folders',
  'inbox' => t('inbox') ?: 'Inbox',
  'outbox' => t('outbox') ?: 'Outbox',
  'recent' => t('recent') ?: 'Recent',
  'unread' => t('unread') ?: 'Unread',
  'total' => t('total') ?: 'Total',
  'total_sent' => t('total_sent') ?: 'Total Sent',
  'search_mail' => t('search_mail') ?: 'Search mail',
  'cases_title' => t('cases_title') ?: 'Cases',
  'cases_desc' => t('cases_desc') ?: 'View and manage cases assigned to you.',
  'view' => t('view') ?: 'View',
  'toggle_lang' => t('toggle_lang') ?: 'Language',
  'welcome_fmt' => sprintf(t('welcome_fmt') ?: 'Welcome, %s', $u['fullname']),

  // Tutorial text
  'page_title' => t('tutorial_page_title') ?: 'Dashboard Tutorial',
  'intro' => t('tutorial_intro') ?: 'This guide explains how to use the dashboard effectively.',
  'toc' => t('toc') ?: 'Contents',
  'sec_layout' => t('sec_layout') ?: 'Layout Overview',
  'sec_search' => t('sec_search') ?: 'Searching Mail',
  'sec_folders' => t('sec_folders') ?: 'Folders & Counters',
  'sec_recent' => t('sec_recent') ?: 'Recent Messages List',
  'sec_meta' => t('sec_meta') ?: 'Stats Cards',
  'sec_cases' => t('sec_cases') ?: 'Cases (if enabled)',
  'sec_shortcuts' => t('sec_shortcuts') ?: 'Keyboard Shortcuts',
  'sec_faq' => t('sec_faq') ?: 'FAQ',
  'sec_troubleshoot' => t('sec_troubleshoot') ?: 'Troubleshooting',
  'sec_privacy' => t('sec_privacy') ?: 'Privacy & Security',

  'desc_layout' => t('desc_layout') ?: 'The header provides quick search, language switch, and profile access. The left panel holds folders; the main area shows recent messages and stats.',
  'desc_search' => t('desc_search') ?: 'Use the top search to filter inbox by subject/sender. Press “/” to focus search (if enabled).',
  'desc_folders' => t('desc_folders') ?: 'Inbox/Outbox show quick counters; click to open full lists.',
  'desc_recent' => t('desc_recent') ?: 'Preview your latest mail. Unread items are highlighted. Click any item to open.',
  'desc_meta' => t('desc_meta') ?: 'Cards summarize Inbox total, Unread, and Sent.',
  'desc_cases' => t('desc_cases') ?: 'If your role allows (SEC/CEO/CTO), you’ll see a Cases card linking to cases.php.',
  'desc_shortcuts' => t('desc_shortcuts') ?: 'Helpful keys to speed up common actions.',
  'desc_privacy' => t('desc_privacy') ?: 'We store only what’s needed for functionality. CSRF defenses and role checks protect your account.',

  'back_to_dash' => t('back_to_dash') ?: 'Back to Dashboard',
  'start_tour' => t('start_tour') ?: 'Start On-Page Tour',
  'note_tour' => t('note_tour') ?: 'To start the interactive tour on the dashboard, use the button there or append ?startTour=1 to the URL.',
  'faq_q_lang' => t('faq_q_lang') ?: 'How do I switch language?',
  'faq_a_lang' => t('faq_a_lang') ?: 'Use the language select in the header. URLs retain your current page.',
  'faq_q_missing' => t('faq_q_missing') ?: 'I don’t see Cases — why?',
  'faq_a_missing' => t('faq_a_missing') ?: 'Cases appear only for roles SEC/CEO/CTO.',
  'faq_q_counters' => t('faq_q_counters') ?: 'Counters look wrong?',
  'faq_a_counters' => t('faq_a_counters') ?: 'Refresh the page. If still wrong, sync/cron or DB state may be out of date.',
  'ts_1' => t('ts_1') ?: '“Headers already sent” error',
  'ts_1_desc' => t('ts_1_desc') ?: 'Ensure no output occurs before header() calls. Remove stray whitespace/echo and keep includes clean.',
  'ts_2' => t('ts_2') ?: '“Cannot redeclare function”',
  'ts_2_desc' => t('ts_2_desc') ?: 'Wrap helpers with function_exists checks and avoid multiple includes of the same file.',
  'ts_3' => t('ts_3') ?: 'DB issues',
  'ts_3_desc' => t('ts_3_desc') ?: 'Verify credentials and indexes. Check error logs for failing queries.',
  'shortcuts' => t('shortcuts') ?: 'Shortcuts',
  'sc_focus' => t('kb_focus_search') ?: 'Focus search',
  'sc_compose' => t('kb_open_compose') ?: 'Open compose',
];

$payload = [
  'dir' => html_dir(),
  'lang' => html_lang(),
  'langOptions' => $langOptions,
  't' => $t,
  'user' => ['fullname' => $u['fullname'], 'pic' => $u['pic']],
  'urls' => [
    'dashboard' => '../index.php?page=dashboard',
    'compose' => '../index.php?page=compose',
    'logout' => '../index.php?action=logout',
  ],
];

?><!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <link rel="stylesheet" href="https://unpkg.com/antd@5/dist/reset.css">
  <title><?= e($t['tutorial']) ?></title>
  <style>
    body {
      background: var(--bg);
      color: var(--ink);
    }

    .wrap {
      max-width: 1000px;
      margin: 12px auto;
      padding: 0 14px;
    }

    .card {
      background: var(--panel);
      border: 1px solid #1b1f27;
      border-radius: 12px;
      padding: 16px;
      margin-bottom: 12px;
    }

    .header {
      position: sticky;
      top: 0;
      z-index: 10;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      margin-bottom: 10px;
      background: var(--panel);
      border: 1px solid #1b1f27;
      border-radius: 12px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 8px;
      font-weight: 600;
    }

    .spacer {
      flex: 1;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 12px;
      border-radius: 10px;
      border: 1px solid #2a3140;
      background: #0f1218;
      color: var(--ink);
      text-decoration: none;
    }

    .btn:hover {
      background: #131825;
    }

    .toc a {
      color: #7dc1ff;
      text-decoration: none;
    }

    .toc a:hover {
      text-decoration: underline;
    }

    .k {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      background: #0e1520;
      border: 1px solid #1b1f27;
      padding: 2px 6px;
      border-radius: 6px;
    }

    h1,
    h2,
    h3 {
      margin: 0 0 8px;
    }

    h1 {
      font-size: 22px;
    }

    h2 {
      font-size: 18px;
      margin-top: 6px;
    }

    h3 {
      font-size: 16px;
    }

    p {
      margin: 6px 0 10px;
      line-height: 1.6;
    }

    ul {
      margin: 6px 0 10px 22px;
    }

    code,
    pre {
      background: #0e1520;
      border: 1px solid #1b1f27;
      border-radius: 8px;
    }

    pre {
      padding: 10px;
      overflow: auto;
    }

    .meta {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      color: var(--muted);
    }

    .lang {
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .lang select {
      background: #0f1218;
      border: 1px solid #2a3140;
      color: var(--ink);
      padding: 6px 8px;
      border-radius: 8px;
    }

    .avatar {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      object-fit: cover;
    }

    @supports(padding:max(0px)) {
      .header {
        padding-inline-start: max(8px, env(safe-area-inset-left));
        padding-inline-end: max(8px, env(safe-area-inset-right));
      }
    }
  </style>
</head>

<body>
  <div class="wrap">
    <div class="header">
      <div class="brand"><?= e($t['app_name']) ?> · <?= e($t['tutorial']) ?></div>
      <div class="spacer"></div>
      <div class="lang">
        <span><?= e($t['toggle_lang']) ?>:</span>
        <select onchange="if(this.value){location.href=this.value}">
          <?php foreach ($langOptions as $opt): ?>
            <option value="<?= e($opt['url']) ?>" <?= $opt['value'] === html_lang() ? 'selected' : '' ?>>
              <?= e($opt['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <a class="btn" href="<?= e($payload['urls']['dashboard']) ?>">← <?= e($t['back_to_dash']) ?></a>
      <img class="avatar" src="<?= e($u['pic']) ?>" alt="avatar">
    </div>

    <div class="card">
      <h1><?= e($t['page_title']) ?></h1>
      <p><?= e($t['intro']) ?></p>
      <div class="meta">
        <div><?= e($t['welcome_fmt']) ?></div>
      </div>
    </div>

    <div class="card">
      <h2 id="toc"><?= e($t['toc']) ?></h2>
      <ul class="toc">
        <li><a href="#layout"><?= e($t['sec_layout']) ?></a></li>
        <li><a href="#search"><?= e($t['sec_search']) ?></a></li>
        <li><a href="#folders"><?= e($t['sec_folders']) ?></a></li>
        <li><a href="#recent"><?= e($t['sec_recent']) ?></a></li>
        <li><a href="#meta"><?= e($t['sec_meta']) ?></a></li>
        <li><a href="#cases"><?= e($t['sec_cases']) ?></a></li>
        <li><a href="#shortcuts"><?= e($t['sec_shortcuts']) ?></a></li>
        <li><a href="#faq"><?= e($t['sec_faq']) ?></a></li>
        <li><a href="#troubleshoot"><?= e($t['sec_troubleshoot']) ?></a></li>
        <li><a href="#privacy"><?= e($t['sec_privacy']) ?></a></li>
      </ul>
    </div>

    <div class="card" id="layout">
      <h2><?= e($t['sec_layout']) ?></h2>
      <p><?= e($t['desc_layout']) ?></p>
      <p><a class="btn" href="<?= e($payload['urls']['dashboard']) ?>?startTour=1">🔎 <?= e($t['start_tour']) ?></a>
        <small style="opacity:.7;margin-inline-start:8px;"><?= e($t['note_tour']) ?></small></p>
    </div>

    <div class="card" id="search">
      <h2><?= e($t['sec_search']) ?></h2>
      <p><?= e($t['desc_search']) ?></p>
      <pre><code>// Search usage
Type a query (subject/sender). Press Enter to jump to Inbox with ?q=... </code></pre>
    </div>

    <div class="card" id="folders">
      <h2><?= e($t['sec_folders']) ?></h2>
      <p><?= e($t['desc_folders']) ?></p>
      <ul>
        <li><strong><?= e($t['inbox']) ?>:</strong> <?= e($t['unread']) ?> / <?= e($t['total']) ?></li>
        <li><strong><?= e($t['outbox']) ?>:</strong> <?= e($t['total_sent']) ?></li>
      </ul>
    </div>

    <div class="card" id="recent">
      <h2><?= e($t['sec_recent']) ?></h2>
      <p><?= e($t['desc_recent']) ?></p>
    </div>

    <div class="card" id="meta">
      <h2><?= e($t['sec_meta']) ?></h2>
      <p><?= e($t['desc_meta']) ?></p>
    </div>

    <div class="card" id="cases">
      <h2><?= e($t['sec_cases']) ?></h2>
      <p><?= e($t['desc_cases']) ?></p>
    </div>

    <div class="card" id="shortcuts">
      <h2><?= e($t['sec_shortcuts']) ?></h2>
      <p><?= e($t['desc_shortcuts']) ?></p>
      <table style="width:100%;border-collapse:collapse;border:1px solid #1b1f27;">
        <thead>
          <tr style="background:#0e1520">
            <th
              style="text-align:<?= e(html_dir() === 'rtl' ? 'right' : 'left') ?>;padding:8px;border-bottom:1px solid #1b1f27;">
              <?= e($t['shortcuts']) ?></th>
            <th
              style="text-align:<?= e(html_dir() === 'rtl' ? 'right' : 'left') ?>;padding:8px;border-bottom:1px solid #1b1f27;">
              Action</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td style="padding:8px;border-top:1px solid #1b1f27;"><span class="k">/</span></td>
            <td style="padding:8px;border-top:1px solid #1b1f27;"><?= e($t['sc_focus']) ?></td>
          </tr>
          <tr>
            <td style="padding:8px;border-top:1px solid #1b1f27;"><span class="k">c</span></td>
            <td style="padding:8px;border-top:1px solid #1b1f27;"><?= e($t['sc_compose']) ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="card" id="faq">
      <h2><?= e($t['sec_faq']) ?></h2>
      <h3>Q: <?= e($t['faq_q_lang']) ?></h3>
      <p>A: <?= e($t['faq_a_lang']) ?></p>
      <h3>Q: <?= e($t['faq_q_missing']) ?></h3>
      <p>A: <?= e($t['faq_a_missing']) ?></p>
      <h3>Q: <?= e($t['faq_q_counters']) ?></h3>
      <p>A: <?= e($t['faq_a_counters']) ?></p>
    </div>

    <div class="card" id="troubleshoot">
      <h2><?= e($t['sec_troubleshoot']) ?></h2>
      <h3>• <?= e($t['ts_1']) ?></h3>
      <p><?= e($t['ts_1_desc']) ?></p>
      <h3>• <?= e($t['ts_2']) ?></h3>
      <p><?= e($t['ts_2_desc']) ?></p>
      <h3>• <?= e($t['ts_3']) ?></h3>
      <p><?= e($t['ts_3_desc']) ?></p>
    </div>

    <div class="card" id="privacy">
      <h2><?= e($t['sec_privacy']) ?></h2>
      <p><?= e($t['desc_privacy']) ?></p>
      <ul>
        <li>CSRF: جميع النماذج تُرفق توكن جلسة.</li>
        <li>Roles: إظهار عناصر حساسة حسب الدور.</li>
        <li>Output Escaping: استخدم الدالة <code>e()</code> دائمًا مع القيم النصية.</li>
      </ul>
      <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn" href="<?= e($payload['urls']['dashboard']) ?>">← <?= e($t['back_to_dash']) ?></a>
        <a class="btn" href="<?= e($payload['urls']['dashboard']) ?>?startTour=1">🧭 <?= e($t['start_tour']) ?></a>
        <a class="btn" href="<?= e($payload['urls']['compose']) ?>">✉️ <?= e($t['compose']) ?></a>
      </div>
    </div>

    <p style="opacity:.6;text-align:center;margin:10px 0 20px;">
      © <?= date('Y') ?> · <?= e($t['app_name']) ?>
    </p>
  </div>

  <script>
    // (اختياري) تمرير اتجاه الصفحة للفواصل التفاعلية مستقبلًا
    window.__APP__ = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
  </script>
</body>

</html>