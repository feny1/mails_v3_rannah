<?php
include_once __DIR__ . '/../../../../../web/api/mails_classification/check.php';

function getClassification($mail_id)
{
  static $cache = [];

  // Check cache first
  if (isset($cache[$mail_id])) {
    return $cache[$mail_id];
  }

  global $conn;
  // Only fetch required fields for speed
  $stmt = $conn->prepare("SELECT subject, body FROM messages WHERE id = ? LIMIT 1");
  $stmt->bind_param('i', $mail_id);
  $stmt->execute();
  $msg = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$msg) {
    $cache[$mail_id] = null;
    return null;
  }

  // Fast classification
  if (!function_exists('getClass')) {
    function getClass($subject, $body)
    {
      // Default stub function if the actual classification function is not available
      return 'Unclassified';
    }
  }
  $classification_result = getClass($msg['subject'] ?? '', $msg['body'] ?? '');

  // Cache result
  $cache[$mail_id] = $classification_result ?? null;

  return $cache[$mail_id];
  // return null;
}

function getUserSwToken($user_id)
{
  global $conn;
  $stmt = $conn->prepare("SELECT sw_token FROM users WHERE id = ?");
  $stmt->bind_param('i', $user_id);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  return $res['sw_token'] ?? '';
}


function redirect(string $path, array $params = []): void
{
  // Build query safely
  if ($params) {
    $sep = (strpos($path, '?') !== false) ? '&' : '?';
    $path = $path . $sep . http_build_query($params);
  }

  // Remove CRLF to prevent header injection
  $path = str_replace(["\r", "\n"], '', $path);

  header('Location: ' . $path, true, 303); // 303 for POST→GET
  exit;
}

function is_logged_in()
{
  return !empty($_SESSION['user']);
}

/**
 * Get the current logged-in user data.
 * @return array|null User data from session or null if not logged in.
 */
function current_user()
{
  return $_SESSION['user'] ?? null;
}
// change to full title
function getFullJobTitle($shortTitle)
{
  global $convertENjobTitleToAR;
  return $convertENjobTitleToAR[$shortTitle] ?? $shortTitle;
}


function getDepartment_From_ID($id)
{
  global $conn;
  $stmt = $conn->prepare("SELECT name FROM departments WHERE id=?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  return $res['name'] ?? '';
}


function getSign($id)
{
  global $conn;
  $stmt = $conn->prepare("SELECT signure FROM users WHERE id=?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  return $res['signure'] ?? '';
}
function getUnreadMailsCount($uid)
{
  global $conn;
  $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM messages WHERE is_read=0 AND receiver_id=?");
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  return (int) ($res['cnt'] ?? 0);
}
function getUnreadCasesCount()
{
  global $conn;
  $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM messages WHERE approved_by_transactions_officer = 0 AND is_case=1");
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  return (int) ($res['cnt'] ?? 0);
}
function getUsersIDs()
{
  global $conn;
  $stmt = $conn->prepare("SELECT id FROM users");
  $stmt->execute();
  $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  return array_column($res, 'id');
}



function can_request_available($token): bool
{
  global $conn;

  $stmt = $conn->prepare("SELECT COUNT(*) FROM message_send_locks WHERE token = ?");
  $stmt->bind_param('s', $token);
  $stmt->execute();
  $count = $stmt->fetch();
  $stmt->close();

  return (int) $count == 0;
}
function detect_dir($text)
{
  return preg_match('/\p{Arabic}/u', (string) $text) ? 'rtl' : 'ltr';
}




/**
 * Try to acquire the "send" lock atomically.
 * Returns true iff we flipped 1→0 (i.e., we won the lock).
 */
function request_available_off(string $token): bool
{
  global $conn;

  if (empty($token)) {
    return false; // ما في توكن نشتغل عليه
  }

  $stmt = $conn->prepare("INSERT INTO message_send_locks (token) VALUES (?) on duplicate key update token=token");
  $stmt->bind_param('s', $token);
  $ok = $stmt->execute();
  $stmt->close();

  return $ok; // true إذا تم الإدخال بنجاح، false إذا فشل (مثلاً توكن مكرر)
}
function uploadSW($sw_token, $user_id)
{
  global $conn;
  $stmt = $conn->prepare("UPDATE users SET sw_token = ? WHERE id = ?");
  $stmt->bind_param('si', $sw_token, $user_id);
  $stmt->execute();
  $stmt->close();
}

function clearUserSwToken($user_id)
{
  global $conn;
  $stmt = $conn->prepare("UPDATE users SET sw_token = NULL WHERE id = ?");
  $stmt->bind_param('i', $user_id);
  $stmt->execute();
  $stmt->close();
}

/** Optional: keep $_SESSION['user'] fresh after toggles. */
function refresh_current_user(): void
{
  global $conn;
  $uid = (int) $_SESSION['user']['id'];
  $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $_SESSION['user'] = $stmt->get_result()->fetch_assoc() ?: $_SESSION['user'];
  $stmt->close();
}




function e($str)
{
  return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token()
{
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf'];
}

function check_csrf()
{
  if (empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    http_response_code(400);
    die('Invalid CSRF token.');
  }
}

function find_user_by_id($id)
{
  global $conn;
  $stmt = $conn->prepare("SELECT id, username, fullname, email, role FROM users WHERE id=?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  return $stmt->get_result()->fetch_assoc();
}

function list_users()
{
  global $conn;
  $rs = $conn->query("SELECT * FROM users ORDER BY fullname ASC");
  return $rs->fetch_all(MYSQLI_ASSOC);
}
