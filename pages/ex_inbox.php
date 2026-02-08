<?php
// /pages/ex_inbox.php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Configuration inherited from index.php

$u = current_user();
if (!$u || empty($u['username'])) {
  http_response_code(401);
  exit('Unauthorized or username missing');
}

/** HTML escape */
if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}
/** translate with fallback */
if (!function_exists('tt')) {
  function tt(string $key, string $fallback)
  {
    return function_exists('t') ? (t($key) ?? $fallback) : $fallback;
  }
}

/* ===================== IMAP CONFIG ===================== *
 * ❗ IMPORTANT: do NOT hard-code secrets. Use environment variables
 * or a config array ($CONFIG['imap']). Rotate the app password you posted.
 */
$imapUser = getenv('IMAP_USER') ?: ($CONFIG['imap']['user'] ?? '');
$imapPass = getenv('IMAP_PASS') ?: ($CONFIG['imap']['pass'] ?? '');
$imapHost = getenv('IMAP_MAILBOX_STRING') ?: ($CONFIG['imap']['mailbox'] ?? '{imap.gmail.com:993/imap/ssl/novalidate-cert}INBOX');

if ($imapUser === '' || $imapPass === '') {
  http_response_code(500);
  exit('IMAP credentials missing. Set IMAP_USER / IMAP_PASS (and optionally IMAP_MAILBOX_STRING).');
}

/* ===================== INPUTS / FILTERS ===================== */
// alias = username
$aliasLocal = strtolower(trim((string) $u['username']));

// domain/filter/paging
$domain = trim($_GET['domain'] ?? 'alrannah.sa');
$per = min(100, max(10, (int) ($_GET['per'] ?? 25)));
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $per;

// scan cap to avoid traversing entire mailbox (tune as needed)
$maxScan = max($per + $offset, (int) ($_GET['max_scan'] ?? 800));

// optional light filters
$q_subj = trim($_GET['q_subj'] ?? '');
$q_from = trim($_GET['q_from'] ?? '');
$date_from = trim($_GET['date_from'] ?? ''); // YYYY-MM-DD
$date_to = trim($_GET['date_to'] ?? ''); // YYYY-MM-DD

/* ===================== HELPERS ===================== */
if (!function_exists('str_ends_with')) {
  function str_ends_with(string $haystack, string $needle): bool
  {
    $nlen = strlen($needle);
    return $nlen === 0 || (substr($haystack, -$nlen) === $needle);
  }
}

function findAliasLocalPart($mbox, int $mid, string $domain): ?string
{
  $h = @imap_headerinfo($mbox, $mid);
  $raw = @imap_fetchheader($mbox, $mid) ?: '';
  $cands = [];

  foreach (['to', 'cc', 'bcc'] as $f) {
    if (!empty($h->$f))
      foreach ($h->$f as $a) {
        if (!empty($a->mailbox) && !empty($a->host)) {
          $email = strtolower($a->mailbox . '@' . $a->host);
          if (str_ends_with($email, '@' . $domain))
            $cands[] = $email;
        }
      }
  }

  if (preg_match_all('/^(Delivered-To|X-Original-To|X-Envelope-To|Original-Recipient|Envelope-To):\s*(.+)$/mi', $raw, $m)) {
    foreach ($m[2] as $val) {
      if (preg_match_all('/[A-Z0-9._%+\-]+@' . preg_quote($domain, '/') . '/i', $val, $em)) {
        foreach ($em[0] as $e)
          $cands[] = strtolower($e);
      }
    }
  }

  if (empty($cands) && preg_match_all('/[A-Z0-9._%+\-]+@' . preg_quote($domain, '/') . '/i', $raw, $em)) {
    foreach ($em[0] as $e)
      $cands[] = strtolower($e);
  }

  if ($cands) {
    [$local] = explode('@', $cands[0], 2);
    return $local;
  }
  return null;
}

function headerValue($v): string
{
  return $v !== null ? imap_utf8((string) $v) : '';
}

function parse_gmdate_string(?string $s): ?string
{
  if (!$s)
    return null;
  $ts = strtotime($s);
  if ($ts === false)
    return null;
  return date('Y-m-d H:i:s', $ts);
}

/* ===================== IMAP CONNECT ===================== */
$mbox = @imap_open($imapHost, $imapUser, $imapPass);
if (!$mbox) {
  http_response_code(502);
  $detail = imap_last_error();
  ?>
  <!doctype html>
  <html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
    <title><?= e(t('external_inbox') ?? t('inbox')) ?></title>
  </head>

  <body>
    <div class="container">
      <div class="topbar">
        <div><strong><?= e(t('external_inbox') ?? t('inbox')) ?></strong></div>
        <nav>
          <a href="../index.php?page=dashboard"><?= e(t('home')) ?></a>
          <a href="../index.php?page=inbox"><?= e(t('inbox')) ?></a>
          <a href="../index.php?page=sent"><?= e(t('sent')) ?></a>
          <a class="btn primary" href="../index.php?page=compose"><?= e(t('compose')) ?></a>
          <a class="btn" href="../index.php?action=logout"><?= e(t('logout')) ?></a>
          <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
        </nav>
      </div>
      <div class="card">
        <p class="error">IMAP connect failed. <?= e($detail ?? '') ?></p>
      </div>
    </div>
  </body>

  </html>
  <?php
  exit;
}

/* ===================== FETCH + FILTER (by alias) ===================== */
$ids = @imap_search($mbox, 'ALL') ?: [];
rsort($ids); // newest first
$ids = array_slice($ids, 0, $maxScan);

$matched = [];
foreach ($ids as $mid) {
  $local = findAliasLocalPart($mbox, (int) $mid, $domain);
  if ($local === $aliasLocal) {
    $h = @imap_headerinfo($mbox, (int) $mid);
    $uid = @imap_uid($mbox, (int) $mid);
    $dateStr = parse_gmdate_string($h->date ?? '') ?? '';

    $item = [
      'uid' => $uid,
      'date' => $dateStr,
      'from' => headerValue($h->fromaddress ?? ''),
      'subject' => headerValue($h->subject ?? ''),
      'alias' => $local,
    ];

    // light filters (subject / from / date range)
    $ok = true;
    if ($q_subj !== '')
      $ok = $ok && (mb_stripos($item['subject'], $q_subj) !== false);
    if ($q_from !== '')
      $ok = $ok && (mb_stripos($item['from'], $q_from) !== false);
    if ($date_from !== '') {
      $cmpFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from) ? ($date_from . ' 00:00:00') : $date_from;
      $ok = $ok && ($item['date'] >= $cmpFrom);
    }
    if ($date_to !== '') {
      $cmpTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to) ? ($date_to . ' 23:59:59') : $date_to;
      $ok = $ok && ($item['date'] <= $cmpTo);
    }

    if ($ok)
      $matched[] = $item;
  }
}

$total = count($matched);
$pages = max(1, (int) ceil($total / $per));
if ($page > $pages) {
  $page = $pages;
  $offset = ($page - 1) * $per;
}
$items = array_slice($matched, $offset, $per);

/* ===================== Pager Links Helpers ===================== */
function url_wo(array $keys)
{
  $q = $_GET;
  foreach ($keys as $k)
    unset($q[$k]);
  $base = 'ex_inbox.php';
  return (empty($q) ? $base : ($base . '?' . http_build_query($q)));
}
$base = url_wo(['page', 'per']);
$sep = (strpos($base, '?') !== false) ? '&' : '?';
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);

/* ===================== RENDER ===================== */
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e(t('external_inbox') ?? t('inbox')) ?></title>
  <style>
    .toolbar {
      display: flex;
      gap: .75rem;
      flex-wrap: wrap;
      align-items: end;
      margin-bottom: .75rem;
    }

    .toolbar .field {
      display: flex;
      flex-direction: column;
      gap: .25rem;
    }

    .toolbar input,
    .toolbar select {
      min-height: 36px;
      padding: .35rem .5rem;
    }

    .toolbar .actions {
      margin-left: auto;
      display: flex;
      gap: .5rem;
    }

    .pager {
      display: flex;
      gap: .5rem;
      align-items: center;
      flex-wrap: wrap;
    }

    .pager a,
    .pager span {
      padding: .35rem .6rem;
      border: 1px solid rgba(0, 0, 0, .1);
      border-radius: .5rem;
      text-decoration: none;
    }

    .pager .current {
      font-weight: 600;
      background: rgba(0, 0, 0, .06);
    }

    .pager .disabled {
      opacity: .5;
      pointer-events: none;
    }

    .per-select {
      margin-left: auto;
      display: flex;
      align-items: center;
      gap: .35rem;
    }

    .smallmuted {
      font-size: .9em;
      opacity: .7;
    }

    .fromcell {
      white-space: nowrap;
      max-width: 280px;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .subjectcell {
      max-width: 520px;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .aliaspill {
      font-size: .8em;
      padding: .1rem .4rem;
      border: 1px solid rgba(0, 0, 0, .15);
      border-radius: .5rem;
      background: #fafafa;
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="topbar">
      <div>
        <strong><?= e(t('external_inbox') ?? t('inbox')) ?></strong>
        · <span class="small"><?= e(sprintf(t('msg_count_fmt'), number_format($total))) ?></span>
        · <span class="aliaspill"><?= e($aliasLocal . '@' . $domain) ?></span>
      </div>
      <nav>
        <a href="../index.php?page=dashboard"><?= e(t('home')) ?></a>
        <a href="../index.php?page=inbox"><?= e(t('inbox')) ?></a>
        <a href="../index.php?page=sent"><?= e(t('sent')) ?></a>
        <a class="btn primary" href="../index.php?page=compose"><?= e(t('compose')) ?></a>
        <a class="btn" href="../index.php?action=logout"><?= e(t('logout')) ?></a>
        <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
      </nav>
    </div>

    <div class="card">
      <!-- Filter / Index Bar -->
      <form class="toolbar" method="get" action="../index.php">
        <input type="hidden" name="page" value="ex_inbox">
        <input type="hidden" name="page" value="1">

        <div class="field">
          <label for="domain"><?= e(tt('domain', 'Domain')) ?></label>
          <input type="text" id="domain" name="domain" value="<?= e($domain) ?>" placeholder="example.com">
        </div>

        <div class="field">
          <label for="q_from"><?= e(t('from')) ?> (text)</label>
          <input type="text" id="q_from" name="q_from" value="<?= e($q_from) ?>" placeholder="sender or email">
        </div>

        <div class="field">
          <label for="q_subj"><?= e(t('subject')) ?> (text)</label>
          <input type="text" id="q_subj" name="q_subj" value="<?= e($q_subj) ?>" placeholder="subject contains">
        </div>

        <div class="field">
          <label for="date_from"><?= e(t('fromDate')) ?></label>
          <input type="date" id="date_from" name="date_from"
            value="<?= e(preg_match('/^\d{4}-\d{2}-\d{2}/', $date_from) ? substr($date_from, 0, 10) : '') ?>">
        </div>

        <div class="field">
          <label for="date_to"><?= e(t('toDate')) ?></label>
          <input type="date" id="date_to" name="date_to"
            value="<?= e(preg_match('/^\d{4}-\d{2}-\d{2}/', $date_to) ? substr($date_to, 0, 10) : '') ?>">
        </div>

        <div class="actions">
          <button class="btn" type="submit"><?= e(t('apply')) ?></button>
          <a class="btn" href="../index.php?page=ex_inbox"><?= e(t('reset')) ?></a>
        </div>
      </form>

      <!-- Top Pager -->
      <div class="pager" style="margin-bottom:.75rem;">
        <?php $perInUrl = (strpos($base, '?') !== false ? '&' : '?') . 'per=' . $per; ?>
        <a class="<?= $page <= 1 ? 'disabled' : '' ?>"
          href="<?= e($base . $sep . 'page=' . $prev . $perInUrl) ?>"><?= e(t('prev')) ?></a>
        <span class="current"><?= e($page) ?> / <?= e($pages) ?></span>
        <a class="<?= $page >= $pages ? 'disabled' : '' ?>"
          href="<?= e($base . $sep . 'page=' . $next . $perInUrl) ?>"><?= e(t('next')) ?></a>
        <div class="per-select">
          <label class="smallmuted" for="perSel"><?= e(t('perPage')) ?></label>
          <select id="perSel" onchange="location.href='<?= e($base . $sep . 'page=1&per=') ?>'+this.value">
            <?php foreach ([10, 25, 50, 100] as $opt): ?>
              <option value="<?= $opt ?>" <?= $per === $opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <table class="table">
        <thead>
          <tr>
            <th style="text-align:center;"><?= e(t('from')) ?></th>
            <th style="text-align:center;"><?= e(t('subject')) ?></th>
            <th style="text-align:center;"><?= e(t('date')) ?></th>
            <th style="text-align:center;">UID</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($items)): ?>
            <tr>
              <td colspan="4" class="smallmuted" style="text-align:center;"><?= e(t('no_results') ?? 'No messages') ?>
              </td>
            </tr>
          <?php else:
            foreach ($items as $row): ?>
              <tr>
                <td class="fromcell" style="text-align:center;"><?= e($row['from']) ?></td>
                <td class="subjectcell">
                  <a href="../index.php?page=view_email&uid=<?= (int) $row['uid'] ?>&domain=<?= e(urlencode($domain)) ?>">
                    <?= e($row['subject'] ?: '(no subject)') ?>
                  </a>
                </td>
                <td class="small" style="text-align:center; white-space:nowrap;"><?= e($row['date']) ?></td>
                <td style="text-align:center;"><?= (int) $row['uid'] ?></td>
              </tr>
            <?php endforeach; endif; ?>
        </tbody>
      </table>

      <!-- Bottom Pager -->
      <div class="pager" style="margin-top:.75rem;">
        <a class="<?= $page <= 1 ? 'disabled' : '' ?>"
          href="<?= e($base . $sep . 'page=' . $prev . $perInUrl) ?>"><?= e(t('prev')) ?></a>
        <span class="current"><?= e($page) ?> / <?= e($pages) ?></span>
        <a class="<?= $page >= $pages ? 'disabled' : '' ?>"
          href="<?= e($base . $sep . 'page=' . $next . $perInUrl) ?>"><?= e(t('next')) ?></a>
        <span class="smallmuted" style="margin-left:auto;">
          <?= e(t('showing')) ?> <?= e(count($items)) ?> <?= e(t('of')) ?> <?= e(number_format($total)) ?>
        </span>
      </div>
    </div>
  </div>
</body>

</html>
<?php imap_close($mbox); ?>