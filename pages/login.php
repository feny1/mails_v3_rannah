<?php
// Configuration inherited from index.php - no need to include here

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

/* ---------- tiny throttle (per session) ---------- */
$_SESSION['_login_attempts'] = $_SESSION['_login_attempts'] ?? 0;
$_SESSION['_login_last']     = $_SESSION['_login_last']     ?? 0;
$too_many = false;
$LOCK_SECS = 60;            // lock for 60s after too many attempts
$MAX_ATTEMPTS = 5;
if ($_SESSION['_login_attempts'] >= $MAX_ATTEMPTS && (time() - $_SESSION['_login_last']) < $LOCK_SECS) {
  $too_many = true;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' || (isset($_GET['user'] ) && isset($_GET['pass']))) {
    check_csrf();

    // If currently locked, bail early (do a tiny sleep to equalize timing).
    if ($too_many) {
      usleep(150000); // 150ms
      $error = t('too_many_attempts') ?: 'Too many attempts. Please try again shortly.';
    } else {
      $email = trim($_POST['email'] ?? ($_GET['user'] ?? ''));
      $password = (string)($_POST['password'] ?? ($_GET['pass'] ?? ''));

      if ($email !== '' && $password !== '') {
          // Use indexed lookup by email
          $stmt = $conn->prepare("SELECT * FROM users WHERE email=? Or username=? Or id_number=? LIMIT 1");
          $stmt->bind_param('sss', $email, $email, $email);
          $stmt->execute();
          $u = $stmt->get_result()->fetch_assoc();
          $stmt->close();

          // Generic error to avoid username probing
          $generic_err = t('invalid_credentials') ?: 'Invalid email or password.';

          if (!$u) {
              $_SESSION['_login_attempts'] += 1;
              $_SESSION['_login_last'] = time();
              // small constant sleep to reduce oracle timing
              usleep(150000);
              $error = $generic_err;
          } else {
              $ok = password_verify($password, $u['password']) || ($password === $u['password']);

              if ($ok) {
                  // reset throttle on success
                  $_SESSION['_login_attempts'] = 0;
                  $_SESSION['_login_last'] = 0;

                  // minimal session payload
                  $_SESSION['user'] = $u;

                  // OPTIONAL: if legacy plaintext, upgrade to hash silently
                  

                  // Redirect to dashboard through centralized routing
                  if(isset($current_url["id"])){
                    $page = $current_url["page"];
                    $action = $current_url["action"] !== "" ? '&action='.$current_url["action"] : "";
                    $type = $current_url["type"] !== "" ? '&type='.$current_url["type"] : "";
                    $id = $current_url["id"] !== "" ? '&id='.$current_url["id"] : "";
                    redirect("?page=$page$action$type$id");
                  }
                  redirect('../index.php?page=dashboard');
              } else {
                  $_SESSION['_login_attempts'] += 1;
                  $_SESSION['_login_last'] = time();
                  usleep(150000);
                  $error = $generic_err;
              }
          }
      } else {
          $error = t('enter_user_pass') ?: 'Enter email and password.';
      }
    }
}

/* ---------- language options (same pattern you use elsewhere) ---------- */
$labels = ['ar'=>'العربية','en'=>'English','ur'=>'اردو','bn'=>'বাংলা'];
$langOptions = [];
foreach ($GLOBALS['_LANGS'] as $l) {
  $langOptions[] = ['value'=>$l, 'label'=>$labels[$l] ?? $l, 'url'=>_url_with_lang($l)];
}
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">
<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
   <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e(t('login_title') ?: 'Login') ?></title>
  <style>
    .wrap { min-height: 100dvh; display:flex; align-items:center; justify-content:center; padding: 16px; }
    .card-login {
      width: 100%; max-width: 420px;
      border: 1px solid #1b1f27;
      border-radius: 14px;
      padding: 18px;
      box-shadow: 0 6px 24px rgba(0,0,0,.25);
    }
    .heading { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px; }
    .brand { font-weight: 700; color: var(--ink); font-size: 18px; }
    .lang { display:flex; gap:8px; align-items:center; }
    .lang select { background:#0f1117; color:var(--ink); border:1px solid #262b36; border-radius:10px; padding:8px 10px; }
    .muted { color: var(--muted); font-size: 12px; }
    .error { color: var(--danger); margin-bottom: 8px; }
    .ok { color: var(--ok); }
    .row { display:flex; flex-direction:column; gap:6px; margin-top:10px; }
    label { font-size: 12px; color: var(--muted); }
    .actions { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top: 12px; }
    .help a { color: var(--brand); font-size: 12px; }
    .center { text-align:center; }
    .small { font-size:12px; }
    @media (max-width: 480px) {
      .card-login { padding: 14px; border-radius: 12px; }
      .brand { font-size: 16px; }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card-login">
      <div class="heading">
        <div class="brand"><?= e(t('app_name') ?: 'Administrative Mail') ?></div>
        <div class="lang">
          <select onchange="(function(sel){var url=sel.selectedOptions[0].getAttribute('data-url'); if(url) location.href=url;})(this)">
            <?php foreach ($langOptions as $opt): ?>
              <option value="<?= e($opt['value']) ?>" data-url="<?= e($opt['url']) ?>" <?= html_lang()===$opt['value']?'selected':'' ?>>
                <?= e($opt['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <p class="muted center"><?= e(t('signin_hint') ?: 'Please sign in to continue.') ?></p>

      <?php if (!empty($error)): ?>
        <p class="error"><?= e($error) ?></p>
      <?php elseif (isset($_GET['signed_out'])): ?>
        <p class="ok"><?= e(t('signed_out') ?: 'Signed out successfully.') ?></p>
      <?php endif; ?>

      <?php if ($too_many): ?>
        <p class="error small"><?= e(t('too_many_attempts_note') ?: 'You have reached the limit. Please wait a moment and try again.') ?></p>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="row">
          <label for="email"><?= e(t('email') ?: 'Email') ?></label>
          <input
            id="email"
            class="input"
            name="email"
            type="email"
            inputmode="email"
            autocomplete="username"
            placeholder="name@example.com"
            required
          >
        </div>

        <div class="row">
          <label for="password"><?= e(t('password') ?: 'Password') ?></label>
          <input
            id="password"
            class="input"
            name="password"
            type="password"
            autocomplete="current-password"
            required
          >
        </div>

        <div class="actions">
          <button class="btn primary" type="submit"><?= e(t('sign_in') ?: 'Sign in') ?></button>
          <div class="help">
            <a href="#" title="<?= e(t('need_access_hint') ?: 'Ask the admin to create your account') ?>">
              <?= e(t('need_access') ?: 'Need access?') ?>
            </a>
          </div>
        </div>
      </form>

      <div class="center small" style="margin-top:12px;">
        <!-- <a href="forgot.php"><?= e(t('forgot_password') ?: 'Forgot your password?') ?></a> -->
      </div>
    </div>
  </div>
</body>
</html>
