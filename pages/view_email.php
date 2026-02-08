<?php
// /pages/view_email.php — render a single email by UID with alias guard + attachments download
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
if (!function_exists('str_ends_with')) {
  function str_ends_with(string $h, string $n): bool
  {
    $nl = strlen($n);
    return $nl === 0 || (substr($h, -$nl) === $n);
  }
}

/* ===================== INPUTS ===================== */
$uid = (int) ($_GET['uid'] ?? 0);
$domain = trim($_GET['domain'] ?? 'alrannah.sa');
$aliasWant = strtolower(trim((string) $u['username'])); // alias == username

if ($uid <= 0 || $domain === '' || !preg_match('/^[A-Za-z0-9._%+\-]+$/', $aliasWant)) {
  http_response_code(400);
  exit('Bad request.');
}

/* ===================== IMAP CONFIG ===================== *
 * NOTE: move these to env/config in production.
 */
$user = getenv('IMAP_USER') ?: 'rannah.emails.public@gmail.com';
$pass = getenv('IMAP_PASS') ?: 'oatmgjppkygyjmzf'; // ⛔ rotate & move to ENV in prod
$imap_mailbox = getenv('IMAP_MAILBOX_STRING') ?: '{imap.gmail.com:993/imap/ssl/novalidate-cert}INBOX';

/* ===================== HELPERS ===================== */
function imap_open_or_fail(string $mailbox, string $user, string $pass)
{
  $mbox = @imap_open($mailbox, $user, $pass);
  if (!$mbox) {
    http_response_code(502);
    exit('IMAP connect failed: ' . imap_last_error());
  }
  return $mbox;
}
function decode_imap_body(string $body, int $encoding): string
{
  switch ($encoding) {
    case 3:
      return base64_decode($body) ?: '';
    case 4:
      return quoted_printable_decode($body);
    default:
      return $body;
  }
}
function fetch_part($mbox, int $msgno, string $partNum, int $encoding): string
{
  $body = @imap_fetchbody($mbox, $msgno, $partNum);
  if ($body === false)
    return '';
  return decode_imap_body($body, $encoding);
}
function find_alias_for_domain($mbox, int $msgno, string $domain): ?string
{
  $h = @imap_headerinfo($mbox, $msgno);
  $raw = @imap_fetchheader($mbox, $msgno) ?: '';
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
function part_filename($part): ?string
{
  $name = null;
  if (!empty($part->dparameters)) {
    foreach ($part->dparameters as $dp) {
      if (strtolower($dp->attribute) === 'filename') {
        $name = $dp->value;
        break;
      }
    }
  }
  if (!$name && !empty($part->parameters)) {
    foreach ($part->parameters as $p) {
      if (strtolower($p->attribute) === 'name') {
        $name = $p->value;
        break;
      }
    }
  }
  if ($name) {
    $name = imap_utf8($name);
    if (function_exists('iconv_mime_decode')) {
      $dec = @iconv_mime_decode($name, 0, 'UTF-8');
      if ($dec !== false)
        $name = $dec;
    }
  }
  return $name;
}
/* walk structure; collect bodies & attachments */
function collect_message_parts($mbox, int $msgno): array
{
  $s = @imap_fetchstructure($mbox, $msgno);
  $out = ['text' => null, 'html' => null, 'attachments' => []];
  if (!$s)
    return $out;

  $stack = [[$s, '']];
  while ($stack) {
    [$part, $num] = array_shift($stack);
    if (isset($part->parts) && is_array($part->parts)) {
      foreach ($part->parts as $i => $p)
        $stack[] = [$p, $num === '' ? (string) ($i + 1) : $num . '.' . ($i + 1)];
    }

    $typeMap = [0 => 'text', 1 => 'multipart', 2 => 'message', 3 => 'application', 4 => 'audio', 5 => 'image', 6 => 'video', 7 => 'other'];
    $ptype = $typeMap[$part->type ?? 7] ?? 'other';
    $sub = strtolower($part->subtype ?? '');

    $fname = part_filename($part);
    if ($fname) {
      $mime = ($ptype === 'other' ? 'application/octet-stream' : $ptype . '/' . $sub);
      $out['attachments'][] = [
        'part' => ($num === '' ? '1' : $num),
        'encoding' => (int) ($part->encoding ?? 0),
        'filename' => $fname,
        'mime' => $mime,
      ];
      continue;
    }

    if ($ptype === 'text') {
      if ($sub === 'plain' && !$out['text']) {
        $out['text'] = ['part' => ($num === '' ? '1' : $num), 'encoding' => (int) ($part->encoding ?? 0)];
      } elseif ($sub === 'html' && !$out['html']) {
        $out['html'] = ['part' => ($num === '' ? '1' : $num), 'encoding' => (int) ($part->encoding ?? 0)];
      }
    }
  }
  return $out;
}

/* ===== Encoding helpers ===== */
function safe_mb_detect(string $str): string
{
  $preferred = ['UTF-8', 'ISO-8859-1', 'Windows-1252', 'ASCII'];
  $pool = $preferred;
  if (function_exists('mb_list_encodings')) {
    $avail = array_map('strtoupper', mb_list_encodings());
    $tmp = [];
    foreach ($preferred as $e)
      if (in_array(strtoupper($e), $avail, true))
        $tmp[] = $e;
    if ($tmp)
      $pool = $tmp;
  }
  try {
    $enc = mb_detect_encoding($str, $pool, true);
  } catch (ValueError $e) {
    $enc = false;
  }
  return $enc ?: 'UTF-8';
}
function normalize_to_utf8(string $s): string
{
  if ($s === '')
    return $s;
  $enc = safe_mb_detect($s);
  if (strtoupper($enc) === 'UTF-8' && @mb_check_encoding($s, 'UTF-8'))
    return $s;
  return @mb_convert_encoding($s, 'UTF-8', $enc) ?: $s;
}

/* ===================== OPEN + RESOLVE ===================== */
$mbox = imap_open_or_fail($imap_mailbox, $user, $pass);
$msgno = @imap_msgno($mbox, $uid);
if (!$msgno) {
  imap_close($mbox);
  http_response_code(404);
  exit('Message not found.');
}

/* ===================== ALIAS GUARD ===================== */
$aliasFound = find_alias_for_domain($mbox, $msgno, $domain);
if ($aliasFound !== $aliasWant) {
  imap_close($mbox);
  http_response_code(403);
  exit('Forbidden for this alias.');
}

/* ===================== ATTACHMENT DOWNLOAD ===================== */
$action = $_GET['action'] ?? '';
if ($action === 'download') {
  $partNum = (string) ($_GET['part'] ?? '');
  $fname = (string) ($_GET['filename'] ?? 'file');
  $enc = (int) ($_GET['enc'] ?? 0);
  $mime = (string) ($_GET['mime'] ?? 'application/octet-stream');

  if ($partNum === '') {
    imap_close($mbox);
    http_response_code(400);
    exit('Bad part.');
  }

  $body = fetch_part($mbox, $msgno, $partNum, $enc);
  imap_close($mbox);

  // Safer download headers
  $safeName = basename($fname);
  header('X-Content-Type-Options: nosniff');
  header('Content-Type: ' . $mime);
  header('Content-Disposition: attachment; filename="' . str_replace('"', '', $safeName) . '"; filename*=UTF-8\'\'' . rawurlencode($safeName));
  header('Content-Length: ' . strlen($body));
  echo $body;
  exit;
}

/* ===================== FETCH META + BODIES ===================== */
$h = @imap_headerinfo($mbox, $msgno);
$subject = normalize_to_utf8(imap_utf8($h->subject ?? '') ?: '(no subject)');
$from = normalize_to_utf8(imap_utf8($h->fromaddress ?? ''));
$to = normalize_to_utf8(imap_utf8($h->toaddress ?? ''));
$cc = normalize_to_utf8(imap_utf8($h->ccaddress ?? ''));
$dateStr = $h->date ?? '';
$ts = strtotime($dateStr);
$niceDate = $ts ? date('Y-m-d H:i:s', $ts) : $dateStr;

$parts = collect_message_parts($mbox, (int) $msgno);

$plain = '';
$html = '';
if ($parts['text']) {
  $plain = fetch_part($mbox, $msgno, $parts['text']['part'], $parts['text']['encoding']);
  $plain = normalize_to_utf8($plain);
}
if ($parts['html']) {
  $html = fetch_part($mbox, $msgno, $parts['html']['part'], $parts['html']['encoding']);
  $html = normalize_to_utf8($html);

  // strip scripts + obvious event handlers + javascript: URLs
  $html = preg_replace('#<\s*script\b[^>]*>.*?<\s*/\s*script\s*>#is', '', $html);
  $html = preg_replace('/\son\w+=(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
  $html = preg_replace('/\b(href|src)\s*=\s*([\'"])\s*javascript:[^\\2]*\\2/i', '$1="#"', $html);
}

$attachments = $parts['attachments'];
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <!-- also one level up for the stylesheet -->
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e($subject) ?> — <?= e(t('inbox')) ?></title>
  <style>
    .meta {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: .5rem 1.25rem;
      margin-bottom: .75rem;
    }

    .meta div {
      padding: .35rem .5rem;
      border: 1px solid rgba(0, 0, 0, .08);
      border-radius: .5rem;
    }

    .aliaspill {
      font-size: .85em;
      padding: .1rem .4rem;
      border: 1px solid rgba(0, 0, 0, .15);
      border-radius: .5rem;
      background: #fafafa;
    }

    .tabs {
      display: flex;
      gap: .5rem;
      margin: .75rem 0;
    }

    .tabs a {
      padding: .35rem .6rem;
      border: 1px solid rgba(0, 0, 0, .1);
      border-radius: .5rem;
      text-decoration: none;
    }

    .tabs a.active {
      background: rgba(0, 0, 0, .06);
      font-weight: 600;
    }

    .card-inner {
      padding: .75rem;
      border: 1px solid rgba(0, 0, 0, .08);
      border-radius: .5rem;
      background: #ffffff;
    }

    pre.plain {
      white-space: pre-wrap;
      word-wrap: break-word;
      margin: 0;
    }

    .att {
      margin-top: .75rem;
    }

    .att ul {
      margin: .25rem 0 0;
      padding-left: 1rem;
    }
  </style>
  <script>
    function showTab(id) {
      document.querySelectorAll('.tab-pane').forEach(el => el.style.display = 'none');
      document.getElementById(id).style.display = 'block';
      document.querySelectorAll('.tabs a').forEach(a => a.classList.remove('active'));
      document.querySelector('[data-tab="' + id + '"]').classList.add('active');
    }
    document.addEventListener('DOMContentLoaded', () => {
      <?php if ($html !== ''): ?>
        showTab('tab-html');
      <?php else: ?>
        showTab('tab-text');
      <?php endif; ?>
    });
  </script>
</head>

<body>
  <div class="container">
    <div class="topbar">
      <div>
        <strong><?= e(t('inbox')) ?></strong>
        · <a href="../index.php?page=ex_inbox&domain=<?= e(urlencode($domain)) ?>"><?= e(t('back')) ?></a>
      </div>
      <nav>
        <a href="../index.php?page=dashboard"><?= e(t('home')) ?></a>
        <a href="../index.php?page=inbox"><?= e(t('inbox')) ?></a>
        <a href="../index.php?page=sent"><?= e(t('sent')) ?></a>
        <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
      </nav>
    </div>

    <div class="card">
      <h2 style="margin:0 0 .5rem;"><?= e($subject) ?></h2>
      <div class="meta">
        <div><strong><?= e(t('from')) ?>:</strong> <?= e($from) ?></div>
        <div><strong><?= e(t('to')) ?>:</strong> <?= e($to) ?></div>
        <?php if ($cc): ?>
          <div><strong><?= e(t('cc')) ?>:</strong> <?= e($cc) ?></div><?php endif; ?>
        <div><strong><?= e(t('date')) ?>:</strong> <?= e($niceDate) ?></div>
        <div><strong><?= e(t('alias')) ?>:</strong> <span class="aliaspill"><?= e($aliasWant . '@' . $domain) ?></span>
        </div>
        <div><strong>UID:</strong> <?= (int) $uid ?></div>
      </div>

      <div class="tabs">
        <a href="javascript:void(0)" data-tab="tab-html" onclick="showTab('tab-html')"
          class="<?= $html !== '' ? 'active' : '' ?>">HTML</a>
        <a href="javascript:void(0)" data-tab="tab-text" onclick="showTab('tab-text')"
          class="<?= $html === '' ? 'active' : '' ?>"><?= e(t('plain')) ?></a>
      </div>

      <div id="tab-html" class="tab-pane card-inner" style="display:none;">
        <?php if ($html !== ''): ?>
          <div><?= $html /* sanitized above */ ?></div>
        <?php else: ?>
          <em><?= e(t('no_html')) ?></em>
        <?php endif; ?>
      </div>

      <div id="tab-text" class="tab-pane card-inner" style="display:none;">
        <?php if (trim($plain) !== ''): ?>
          <pre class="plain"><?= e($plain) ?></pre>
        <?php else: ?>
          <em><?= e(t('no_text')) ?></em>
        <?php endif; ?>
      </div>

      <div class="att">
        <strong><?= e(t('attachments')) ?>:</strong>
        <?php if (!$attachments): ?>
          <span class="smallmuted">—</span>
        <?php else: ?>
          <ul>
            <?php foreach ($attachments as $a):
              $dl = 'view_email.php?' . http_build_query([
                'uid' => $uid,
                'domain' => $domain,
                'action' => 'download',
                'part' => $a['part'],
                'enc' => $a['encoding'],
                'filename' => $a['filename'],
                'mime' => $a['mime'],
              ]);
              ?>
              <li>
                <a href="<?= e($dl) ?>"><?= e($a['filename'] ?: 'file') ?></a>
                <small style="opacity:.7;">(<?= e($a['mime']) ?>)</small>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>

</html>
<?php imap_close($mbox); ?>