<?php
// pages/sent.php

use MODELS\USER;

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Configuration inherited from index.php

$u = USER::getById($_SESSION['user']['id'] ?? 0);
if(isset($_GET['uid']) && in_array($u->role, ['CEO', 'CTO','SEC'], true)) {
  $u = USER::getById((int)$_GET['uid']);
}
/** HTML escape */
if (!function_exists('e')) {
  function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

/*
  Filters:
    - to_id (receiver user id)
    - dept_id (messages.department_id)
    - has_files (1/0)
    - date_from, date_to (YYYY-MM-DD or full datetime)
  Pagination:
    - per (10..100), page (>=1)
*/

/** Pagination */
$per   = min(100, max(10, (int)($_GET['per']  ?? 25)));
$page  = max(1, (int)($_GET['page'] ?? 1));
$off   = ($page - 1) * $per;

/** Filters */
$to_id      = isset($_GET['to_id'])      && $_GET['to_id']      !== '' ? (int)$_GET['to_id'] : null;
$dept_id    = isset($_GET['dept_id'])    && $_GET['dept_id']    !== '' ? (int)$_GET['dept_id'] : null;
$has_files  = (isset($_GET['has_files']) && $_GET['has_files'] !== '') ? (int)$_GET['has_files'] : null;
$date_from  = trim($_GET['date_from'] ?? '');
$date_to    = trim($_GET['date_to'] ?? '');

/** WHERE builder */
$where = ["(m.sender_id = ? or m.send_as = ?)"];
$types = "ii";
$args  = [$u->id, $u->id];

$where[] = "(m.hide = 0 OR m.hide IS NULL)"; // only non-hidden messages


if ($to_id !== null) { $where[] = "m.main_receiver_id = ?"; $types.="i"; $args[] = $to_id; }
if ($dept_id !== null) { $where[] = "m.department_id = ?"; $types.="i"; $args[] = $dept_id; }
if ($has_files !== null) {
  $where[] = $has_files === 1
    ? "EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.message_id)"
    : "NOT EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.message_id)";
}
if ($date_from !== '') { $where[] = "m.created_at >= ?"; $types.="s"; $args[] = preg_match('/^\d{4}-\d{2}-\d{2}$/',$date_from) ? ($date_from." 00:00:00") : $date_from; }
if ($date_to   !== '') { $where[] = "m.created_at <= ?"; $types.="s"; $args[] = preg_match('/^\d{4}-\d{2}-\d{2}$/',$date_to)   ? ($date_to  ." 23:59:59") : $date_to; }

$whereSql = implode(" AND ", $where);

/** Total count */
$sqlTotal = "SELECT COUNT(*) AS c FROM view_messages_full m WHERE $whereSql";
$stmt = $conn->prepare($sqlTotal);
$stmt->bind_param($types, ...$args);
$stmt->execute();
$total = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$pages = max(1, (int)ceil($total / $per));
if ($page > $pages) { $page = $pages; $off = ($page - 1) * $per; }

/** Paged list */
$sql = "
SELECT
  m.message_id,
  m.subject,
  m.created_at,
  u.pic,
  u.fullname AS receiver_name,
  d.name AS receiver_department_name,
  EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.message_id) AS has_files
FROM view_messages_full m
JOIN users u ON u.id = m.main_receiver_id
LEFT JOIN departments d ON d.id = m.department_id
WHERE $whereSql
GROUP BY m.message_id
ORDER BY m.created_at DESC
LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$types_list = $types . "ii";
$args_list  = array_merge($args, [$per, $off]);
$stmt->bind_param($types_list, ...$args_list);
$stmt->execute();
$list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/** Distinct filters data */
$sqlReceivers = "
SELECT DISTINCT u.id, u.fullname
FROM messages m
JOIN users u ON u.id = m.receiver_id
WHERE m.sender_id = ?
ORDER BY u.fullname ASC
";
$rx = $conn->prepare($sqlReceivers);
$rx->bind_param('i', $u->id);
$rx->execute();
$receivers = $rx->get_result()->fetch_all(MYSQLI_ASSOC);
$rx->close();

$sqlDepts = "
SELECT DISTINCT d.id, d.name
FROM messages m
LEFT JOIN departments d ON d.id = m.department_id
WHERE m.sender_id = ?
ORDER BY d.name ASC
";
$dx = $conn->prepare($sqlDepts);
$dx->bind_param('i', $u->id);
$dx->execute();
$departments = $dx->get_result()->fetch_all(MYSQLI_ASSOC);
$dx->close();

/** Helpers for pager links (base URL without page/per) */
function url_wo(array $keys){
  $q = $_GET;
  foreach ($keys as $k) unset($q[$k]);
  return (empty($q) ? 'index.php?page=sent' : ('index.php?page=sent&' . http_build_query($q)));
}
$base = url_wo(['page','per']);
$sep  = (strpos($base,'?')!==false) ? '&' : '?';
$prev = max(1, $page-1);
$next = min($pages, $page+1);

/** Language options for Select */
$labels = ['ar'=>'العربية','en'=>'English','ur'=>'اردو','bn'=>'বাংলা'];
$langOptions = [];
foreach ($GLOBALS['_LANGS'] as $l) {
  $langOptions[] = ['value'=>$l,'label'=>$labels[$l] ?? $l,'url'=>_url_with_lang($l)];
}

/** Payload for vanilla implementation */
$payload = [
  'dir' => html_dir(),
  'lang' => html_lang(),
  'langOptions' => $langOptions,
  'user' => ['fullname'=>$u->fullname, 'pic'=>$u->pic],
  'filters' => ['to_id'=>$to_id,'dept_id'=>$dept_id,'has_files'=>$has_files,'date_from'=>$date_from,'date_to'=>$date_to],
  'receivers'=>$receivers, 'departments'=>$departments, 'list'=>$list,
  'pagination'=>['total'=>$total,'page'=>$page,'per'=>$per,'pages'=>$pages,'base'=>$base,'sep'=>$sep],
  'perOptions'=>[10,25,50,100],
  't' => [
    'app_name' => t('app_name'),
    'sent'=>t('sent'),'home'=>t('home'),'inbox'=>t('inbox'),'compose'=>t('compose'),'logout'=>t('logout'),
    'filters'=>t('filters') ?: 'Filters','to'=>t('to'),'dept'=>t('dept'),'files_q'=>t('files_q'),
    'fromDate'=>t('fromDate'),'toDate'=>t('toDate'),'apply'=>t('apply'),'reset'=>t('reset'),
    'subject'=>t('subject'),'date'=>t('date'),'perPage'=>t('perPage') ?: 'Per page',
    'showing'=>t('showing') ?: 'Showing','of'=>t('of') ?: 'of','prev'=>t('prev'),'next'=>t('next'),
    'folders' => t('folders') ?: 'Folders',
    'yes' => t('yes') ?: 'Yes', 'no' => t('no') ?: 'No',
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
    <title><?= e(t('sent')) ?></title>
    <?php include __DIR__ . '/../assets/STYLES/SENT.php' ?>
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
            <a href="<?= e($payload['urls']['compose']) ?>" class="btn btn-primary hide-xs"><?= e($payload['t']['compose']) ?></a>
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
            <a href="<?= e($payload['urls']['logout']) ?>" class="btn btn-danger hide-xs"><?= e($payload['t']['logout']) ?></a>
            
            <button class="btn btn-text profile-btn" onclick="window.location.href='<?= e($payload['urls']['profile']) ?>'">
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
          
          <form method="GET" action="index.php">
            <input type="hidden" name="page" value="sent">
            
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label"><?= e($payload['t']['to']) ?></label>
                <select name="to_id" class="form-select">
                  <option value=""><?= e($payload['t']['to']) ?></option>
                  <?php foreach ($payload['receivers'] as $receiver): ?>
                    <option value="<?= e($receiver['id']) ?>" <?= $payload['filters']['to_id'] == $receiver['id'] ? 'selected' : '' ?>>
                      <?= e($receiver['fullname']) ?>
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
                <label class="form-label"><?= e($payload['t']['files_q']) ?></label>
                <select name="has_files" class="form-select">
                  <option value=""><?= e($payload['t']['files_q']) ?></option>
                  <option value="1" <?= $payload['filters']['has_files'] === 1 ? 'selected' : '' ?>><?= e($payload['t']['yes']) ?></option>
                  <option value="0" <?= $payload['filters']['has_files'] === 0 ? 'selected' : '' ?>><?= e($payload['t']['no']) ?></option>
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
              
              <div class="form-group">
                <label class="form-label"><?= e($payload['t']['perPage']) ?></label>
                <select name="per" class="form-select">
                  <?php foreach ($payload['perOptions'] as $perOption): ?>
                    <option value="<?= e($perOption) ?>" <?= $payload['pagination']['per'] == $perOption ? 'selected' : '' ?>>
                      <?= e($perOption) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            
            <div class="space">
              <button type="submit" class="btn btn-primary"><?= e($payload['t']['apply']) ?></button>
              <a href="index.php?page=sent" class="btn"><?= e($payload['t']['reset']) ?></a>
            </div>
          </form>
        </div>

        <div class="row main-row">
        <!-- Sidebar -->
        <div class="col col-md-5 col-lg-4" id="sidebar">
          <div class="sider-like">
            <div class="text-secondary"><?= e($payload['t']['folders']) ?></div>
            <hr class="divider">
            
            <a href="<?= e($payload['urls']['home']) ?>" class="btn btn-block btn-text"><?= e($payload['t']['home']) ?></a>
            <a href="<?= e($payload['urls']['inbox']) ?>" class="btn btn-block btn-text"><?= e($payload['t']['inbox']) ?></a>
            <a href="<?= e($payload['urls']['sent']) ?>" class="btn btn-block btn-text" style="justify-content: space-between;">
              <span><?= e($payload['t']['sent']) ?></span>
              <span class="badge badge-blue"><?= count($payload['list']) ?></span>
            </a>
            
            <hr class="divider">
            <a href="<?= e($payload['urls']['compose']) ?>" class="btn btn-block"><?= e($payload['t']['compose']) ?></a>
            
            <hr class="divider">
            <a href="<?= e($payload['urls']['problem_report']) ?>" class="btn btn-block"><?= e($payload['t']['problem_report']) ?></a>
            
            <hr class="divider">
            <a href="<?= e($payload['urls']['violation_referral']) ?>" class="btn btn-block"><?= e($payload['t']['violation_referral']) ?></a>
            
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
              <span class="text-strong"><?= e($payload['t']['sent']) ?></span>
              <div class="space">
                <span class="badge badge-default"><?= e($payload['t']['showing']) ?>: <?= count($payload['list']) ?></span>
                <span class="badge badge-blue"><?= e($payload['t']['of']) ?>: <?= number_format($payload['pagination']['total']) ?></span>
              </div>
            </div>
            
            <div class="mail-list">
              <?php foreach ($payload['list'] as $m): ?>
                <?php 
                  $title = trim($m['subject'] ?? '') ?: '(No subject)';
                  $receiver = trim($m['receiver_name'] ?? '') ?: ('ID#' . $m['receiver_id']);
                  $dept = trim($m['receiver_department_name'] ?? '') ?: '—';
                  $when = $m['created_at'] ?? '';
                  $hasFiles = (string)$m['has_files'] === '1';
                  $initials = strtoupper(substr(trim($receiver), 0, 1)) ?: 'U';
                ?>
                <div class="mail-item" onclick="window.location.href='<?= e($payload['urls']['open'] . urlencode($m['message_id'])) ?>'">
                  <div class="mail-item-avatar">
                    <div class="avatar"><?= e($initials) ?></div>
                  </div>
                  <div class="mail-item-content">
                    <div class="mail-item-title">
                      <span class="ellipsis-1"><?= e($title) ?></span>
                      <?php if ($hasFiles): ?>
                        <span style="font-size: 16px;">📎</span>
                      <?php endif; ?>
                    </div>
                    <div class="mail-item-meta">
                      <span class="mono ellipsis-1"><?= e($payload['t']['to']) ?>: <?= e($receiver) ?></span>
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
                  <div style="font-size: 48px; margin-bottom: 16px;">📤</div>
                  <div>No sent messages found</div>
                </div>
              <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <div class="pagination">
              <?php if ($payload['pagination']['page'] > 1): ?>
                <a href="<?= e($base . $sep . 'page=' . ($payload['pagination']['page'] - 1) . '&per=' . $payload['pagination']['per']) ?>" class="btn">
                  ← <?= e($payload['t']['prev']) ?>
                </a>
              <?php endif; ?>
              
              <span class="badge badge-default">
                <?= e($payload['pagination']['page']) ?> / <?= e($payload['pagination']['pages']) ?>
              </span>
              
              <?php if ($payload['pagination']['page'] < $payload['pagination']['pages']): ?>
                <a href="<?= e($base . $sep . 'page=' . ($payload['pagination']['page'] + 1) . '&per=' . $payload['pagination']['per']) ?>" class="btn">
                  <?= e($payload['t']['next']) ?> →
                </a>
              <?php endif; ?>
              
              <div class="pagination-info">
                <?= e($payload['t']['showing']) ?> <?= count($payload['list']) ?> <?= e($payload['t']['of']) ?> <?= number_format($payload['pagination']['total']) ?>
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
      
      <a href="<?= e($payload['urls']['inbox']) ?>" class="btn btn-block btn-text" style="margin-bottom: 8px;">
        <span><?= e($payload['t']['inbox']) ?></span>
      </a>
      
      <a href="<?= e($payload['urls']['sent']) ?>" class="btn btn-block btn-text" style="justify-content: space-between; margin-bottom: 8px;">
        <span><?= e($payload['t']['sent']) ?></span>
        <span class="badge badge-blue"><?= count($payload['list']) ?></span>
      </a>
      
      <hr class="divider">
      <a href="<?= e($payload['urls']['compose']) ?>" class="btn btn-block" style="margin-bottom: 8px;"><?= e($payload['t']['compose']) ?></a>
      <a href="<?= e($payload['urls']['problem_report']) ?>" class="btn btn-block" style="margin-bottom: 8px;"><?= e($payload['t']['problem_report']) ?></a>
      <a href="<?= e($payload['urls']['violation_referral']) ?>" class="btn btn-block" style="margin-bottom: 8px;"><?= e($payload['t']['violation_referral']) ?></a>
      
      <?php if ($can_see_cases): ?>
        <hr class="divider">
        <a href="<?= e($payload['urls']['cases']) ?>" class="btn btn-block" style="margin-bottom: 8px;"><?= e($payload['t']['cases_btn']) ?></a>
      <?php endif; ?>
      
      <hr class="divider">
      <a href="<?= e($payload['urls']['logout']) ?>" class="btn btn-danger btn-block"><?= e($payload['t']['logout']) ?></a>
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
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          closeDrawer();
        }
      });
    </script>
  </body>

</html>
