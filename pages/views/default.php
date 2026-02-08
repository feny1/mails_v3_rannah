<?php
// views/default.php

use MODELS\MESSAGE;
use MODELS\USER;
$u = USER::getById($_SESSION['user']['id'] ?? 0);

// Fallbacks if helpers aren't loaded for any reason
if (!function_exists('csrf_token')) {
  if (session_status() !== PHP_SESSION_ACTIVE)
    session_start();
  if (empty($_SESSION['csrf']))
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  function csrf_token()
  {
    if (isset($_SESSION['csrf'])) {
      return $_SESSION['csrf'];
    } else {
      $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
  }
}
if (!function_exists('list_users')) {
  function list_users()
  {
    global $conn;
    $r = $conn->query("SELECT id, fullname, email, username, pic, role FROM users ORDER BY fullname ASC");
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
  }
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0)
  redirect('../../index.php?page=inbox&error=Invalid+message+ID');

$users = list_users(); // id, fullname, email, username, pic, role

// Optional mapping (role code -> Arabic title)
$convertENjobTitleToAR = $convertENjobTitleToAR ?? [
  'CEO' => 'الرئيس التنفيذي لمؤسسة شعاع الشروق المتميزة',
  'COAO' => 'العمليات الإدارية',
  'SEC' => 'السكرتارية',
  'QM' => 'ضمان الجودة',
  'CMO' => 'الرئيس التسويقي',
  'CTO' => 'الرئيس التقني',
  'HR' => 'الموارد البشرية',
  'DFA' => 'المالية'
];

$msg = MESSAGE::getMessageByID($id);


// count lines by letters of note or visible lines even if there's no \n
$lines = 0;
if (!empty($msg->note)) {
  $note_text = $msg->note;
  $note_lines = explode("\n", $note_text);
  foreach ($note_lines as $line) {
    $line_length = mb_strlen($line, 'UTF-8');
    // assuming average of 50 characters per line
    $lines += max(1, ceil($line_length / 50));
  }
}

$is_multi = (int) ($msg->is_multi ?? 0) === 1;
$is_case = $msg->case_id !== null;

$sender_id = (int) ($msg->send_as > 0 ? $msg->send_as : $msg->sender_id);
if ($is_multi) {
  $stmt = $conn->prepare(
    "SELECT mr.receiver_id, u.fullname
     FROM channel_receiver mr
     JOIN users u ON u.id = mr.receiver_id
     WHERE mr.channel_id = ?"
  );
  $stmt->bind_param('i', $msg->channel_id);
  $stmt->execute();
  $receivers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  $toJobs = [];
  $count_of_receivers = count($receivers);
  foreach ($receivers as $receiver) {
    $role = USER::getById($receiver['receiver_id'])->role;
    $toJobs[] = getJobArabicTitle($role);
  }
}


$note = $msg->note;
$sender_sign = USER::getById($sender_id)->signure ?? '';
$is_receiver = $msg->main_receiver_id == ($u->id ?? 0) || $msg->channel_receiver_id == ($u->id ?? 0);
// echo $is_receiver ? 'receiver' : 'not receiver';
if (!$msg) {
  // Not found
  redirect('../../index.php?page=inbox&error=Message+not+found');
}
// Mark read when receiver opens
if ($is_receiver)
  MESSAGE::read($msg->message_id, $u->id ?? 0);

// Serial codes (SARGable by year)
$ts = strtotime($msg->created_at);
$yearStart = date('Y-01-01 00:00:00', $ts);
$nextYearStart = date('Y-01-01 00:00:00', strtotime('+1 year', $ts));
$currId = (int) $msg->message_id;



// 2) Public serial (all messages from this sender same year)
$stmt = $conn->prepare(
  "SELECT COUNT(*) AS serial
   FROM messages
   WHERE ((send_as > 0 and send_as = ?) OR (send_as <= 0 and sender_id = ?))
     AND created_at >= ?
     AND id <= ?"
);
$stmt->bind_param(
  'iisi',
  $sender_id,
  $sender_id,
  $yearStart,
  $currId
);
$stmt->execute();
$public_serial = (int) ($stmt->get_result()->fetch_assoc()['serial'] ?? 0);
$stmt->close();
$public_serial = str_pad($public_serial, 4, '0', STR_PAD_LEFT);

// 3) Company-wide serial (same year)
$stmt = $conn->prepare(
  "SELECT COUNT(*) AS serial
   FROM messages
   WHERE created_at >= ? AND created_at < ?
     AND (created_at < ? OR (created_at = ? AND id <= ?))"
);
$stmt->bind_param(
  'ssssi',
  $yearStart,
  $nextYearStart,
  $msg->created_at,
  $msg->created_at,
  $currId
);
$stmt->execute();
$company_serial = (int) ($stmt->get_result()->fetch_assoc()['serial'] ?? 0);
$stmt->close();
$company_serial = str_pad($company_serial, 4, '0', STR_PAD_LEFT);

// get all messages serial_line
$stmt = $conn->prepare("SELECT serial_line FROM messages WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$serial_line = $stmt->get_result()->fetch_assoc()['serial_line'] ?? '';
$stmt->close();
// if the message body contains a serial line, replace it with a link (<a href="https://mails.alrannah.sa/index.php?page=view&id=CEO-0001/2025">MSG-2024-0123</a>)
$msg->bodyURL = $msg->body;
foreach (explode("\n", $msg->body) as $line) {
  if (preg_match('/([A-Z]{2,5}-\d{4}\/\d{4})/', $line, $matches)) {
    foreach ($matches as $match) {
      $found_serial = $match;
      // var_dump($matches);
      // check if serial_line exists in database
      $stmt = $conn->prepare("SELECT id FROM messages WHERE serial_line = ?");
      $stmt->bind_param('s', $found_serial);
      $stmt->execute();
      $found_msg = $stmt->get_result()->fetch_assoc();
      // echo $stmt->error;
      $stmt->close();
      if ($found_msg) {
        $link = '<a href="https://mails.alrannah.sa/index.php?page=view&id=' . e($found_msg['id']) . '">' . e($found_serial) . '</a>';
        $msg->bodyURL = str_replace($found_serial, $link, $msg->bodyURL);
      }
    }
  }
  // if match e.g. ت.م/4
  if (preg_match('/ت\.م\/(\d{1,4})/', $line, $matches2)) {
    foreach ($matches2 as $match2) {
      $found_serial2 = $match2;
      $found_id = (int) filter_var($found_serial2, FILTER_SANITIZE_NUMBER_INT);
      // check if serial_line exists in database
      $stmt = $conn->prepare("SELECT id FROM problem_analyses WHERE id = ?");
      $stmt->bind_param('i', $found_id);
      $stmt->execute();
      $found_msg2 = $stmt->get_result()->fetch_assoc();
      // echo $stmt->error;
      $stmt->close();
      if ($found_msg2) {
        $link2 = '<a href="https://mails.alrannah.sa/index.php?page=view&type=1&id=' . e($found_msg2['id']) . '">ت.م/' . e($found_serial2) . '</a>';
        $msg->bodyURL = str_replace('ت.م/' . $found_serial2, $link2, $msg->bodyURL);
      }
    }
  }
}

$status = (string) ($msg->status ?? '');
$msgYEAR = (int) date('Y', $ts);
$msgMONTH = (int) date('m', $ts);
$msgDAY = (int) date('d', $ts);

$FROMjobTitle = $convertENjobTitleToAR[USER::getById($sender_id)->role] ?? (USER::getById($sender_id)->role ?? '');
$TOjobTitle = $convertENjobTitleToAR[USER::getById($msg->receiver_id)->role] ?? (USER::getById($msg->receiver_id)->role ?? '');

$title_safe = e((USER::getById($sender_id)->role ?? '') . '-' .
  //  $company_serial . '-' . $private_serial . '-' .
  $public_serial . '/' . $msgYEAR);

// Load attachments
$att_stmt = $conn->prepare("SELECT id, filename, filepath FROM message_attachments WHERE message_id=?");
$att_stmt->bind_param('i', $id);
$att_stmt->execute();
$attachments = $att_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$att_stmt->close();



// PHP helper: detect RTL if Arabic letters exist
// function detect_dir($text)
// {
//   return preg_match('/\p{Arabic}/u', (string)$text) ? 'rtl' : 'ltr';
// }
$serialLine = (USER::getById($sender_id)->role ?? '') . '-' . $public_serial;
$s = $serialLine . '/' . $msgYEAR;
$stmtupdate = $conn->prepare("UPDATE messages SET serial_line = ? WHERE id = ?");
$stmtupdate->bind_param('si', $s, $id);
$stmtupdate->execute();
$stmtupdate->close();

$classification_result = getClassification($msg->message_id);
?>

<script>
  const serialLine = <?= json_encode($serialLine, JSON_UNESCAPED_UNICODE) ?>;
  const classificationResult = <?= json_encode($classification_result, JSON_UNESCAPED_UNICODE) ?>;
</script>

<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="<?= e(ASSETS_URL . '/logo.ico') ?>">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <!-- favicon -->
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= $title_safe ?></title>
  <?php include __DIR__ . '/../../assets/STYLES/DEFAULT_VIEW.php' ?>

</head>

<body>

  <!-- Print pages mount -->
  <div id="print-root"></div>

  <div class="container no-print">
    <div class="topbar">
      <div><strong><?= e(t('message')) ?></strong></div>
      <nav>
        <a href="../../index.php?page=dashboard"><?= e(t('home')) ?></a>
        <a href="../../index.php?page=inbox"><?= e(t('inbox')) ?></a>
        <a href="../../index.php?page=sent"><?= e(t('sent')) ?></a>
        <a class="btn" href="../../index.php?action=logout"><?= e(t('logout')) ?></a>
        <button class="btn" type="button" onclick="window.print()"><?= e(t('print')) ?></button>
        <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
      </nav>
    </div>

    <div class="card not-print" id="mail-card">
      <h2 dir="<?= detect_dir($msg->subject) ?>"><?= e($msg->subject) ?></h2>
      <p class="small">
        <span><?= e(t('from')) ?></span>: <b><a href="../../index.php?page=profile&user_id=<?= (int) $sender_id ?>"
            target="_blank"><?= e(USER::getById($sender_id)->fullname ?? '') ?></a></b> ·
        <?php if ($is_multi): ?>
          <span><?= e(t('to')) ?></span>: <b>
            <?php foreach ($receivers as $index => $receiver): ?>
              <a href="../../index.php?page=profile&user_id=<?= (int) $receiver['receiver_id'] ?>"
                target="_blank"><?= e($receiver['fullname']) ?></a><?= $index < $count_of_receivers - 1 ? ',' : '' ?>
            <?php endforeach; ?>
          </b> ·
        <?php else: ?>
          <span><?= e(t('to')) ?></span>: <b><a
              href="../../index.php?page=profile&user_id=<?= (int) $msg->main_receiver_id ?>"
              target="_blank"><?= e($msg->receiver_name) ?></a></b> ·
        <?php endif; ?>
        <span><?= e($msg->created_at) ?></span><br>
        <span>
          <?= e(t('classification')) ?>:
          <?php if ($classification_result): ?>
            <?= e($classification_result) ?>

          <?php else: ?>
            <small style="color: #666;">Not classified</small>
          <?php endif; ?>
        </span>
        <br>
        <span><?= e(t('serial_code')) ?> <?= $title_safe ?></span>
        <?php if ((int) $msg->message_read === 0 && (int) $msg->main_receiver_id != (int) $u->id): ?>
          · <span class="badge"><?= e(t('unread')) ?></span>
        <?php endif; ?>
      </p>
      <div style="white-space:pre-wrap;line-height:1.6;margin-top:10px; width:100%; word-wrap: break-word;"
        dir="<?= detect_dir($msg->bodyURL) ?>"><?= $msg->bodyURL ?>
      </div>


      <div class="line"></div>
      <!-- $note -->
      <?php if (!empty($msg->note)): ?>
        <strong><?= e(t('ceo_note')) ?>:</strong>
        <div style="white-space:pre-wrap;line-height:1.6;margin-top:10px; width:100%; word-wrap: break-word;"
          dir="<?= detect_dir($msg->note) ?>"><?= e($msg->note) ?>
        </div>
      <?php endif; ?>
      <!-- can edit if ceo -->
      <?php $can_edit_note = in_array($u->role, ['CEO', 'CTO'], true); ?>
      <?php if ($can_edit_note): ?>
        <form id="noteForm" method="post" action="functions/edit_note.php" style="margin-top:10px;">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="message_id" value="<?= (int) $msg->message_id ?>">
          <label for="note">
            <strong><?= e(t('edit_ceo_note')) ?>:</strong>
          </label>
          <textarea name="note" rows="6" style="width:100%; min-height:120px; resize:vertical;"
            placeholder="<?= e(t('add_ceo_note')) ?>"><?= e($msg->note) ?></textarea>
          <div style="font-size:12px; color:#666; margin-top:4px;">
            <span id="charCount">0</span> حرف
          </div>
          <button type="submit" class="btn" style="margin-top:5px;"><?= e(t('save_note')) ?></button>
          <span id="noteMsg" style="margin-left:10px;"></span>
        </form>
        <script>
          document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('noteForm');
            const noteMsg = document.getElementById('noteMsg');
            const textarea = document.querySelector('textarea[name="note"]');
            const charCount = document.getElementById('charCount');

            // Character counter
            function updateCharCount() {
              if (textarea && charCount) {
                charCount.textContent = textarea.value.length;
              }
            }

            // Auto-resize textarea based on content
            function autoResize() {
              if (textarea) {
                textarea.style.height = 'auto';
                textarea.style.height = Math.max(120, textarea.scrollHeight) + 'px';
              }
            }

            if (textarea) {
              // Initial setup
              updateCharCount();
              autoResize();

              // Event listeners
              textarea.addEventListener('input', function () {
                updateCharCount();
                autoResize();
              });

              textarea.addEventListener('paste', function () {
                // Give paste time to complete, then update
                setTimeout(() => {
                  updateCharCount();
                  autoResize();
                }, 10);
              });
            }

            if (form) {
              // if CTRL+S is pressed inside the textarea, submit the form
              textarea.addEventListener('keydown', function (e) {
                if (e.ctrlKey && e.key === 's') {
                  e.preventDefault();
                  form.requestSubmit();
                }
              });
              form.addEventListener('submit', function (e) {
                e.preventDefault(); // Stop the default form submission (page reload)

                noteMsg.textContent = 'جاري الحفظ...'; // Arabic for "Saving..."
                noteMsg.style.color = 'orange';

                const formData = new FormData(form);

                // Debug: Log the text length before sending
                const noteText = formData.get('note');
                console.log('Sending note with length:', noteText ? noteText.length : 0);
                console.log('Note preview:', noteText ? noteText.substring(0, 100) + '...' : 'empty');

                if (noteText && noteText.length > 255) {
                  noteMsg.textContent = 'خطأ: الملاحظة يجب أن تكون أقل من 255 حرف.'; // Error: Note must be under 255 characters
                  noteMsg.style.color = 'red';
                  return;
                }
                fetch(form.action, {
                  method: 'POST',
                  body: formData
                })
                  .then(response => {
                    if (!response.ok) {
                      throw new Error('HTTP ' + response.status);
                    }
                    return response.text().then(text => {
                      console.log('Raw response:', text);
                      try {
                        return JSON.parse(text);
                      } catch (e) {
                        throw new Error('Invalid JSON response: ' + text.substring(0, 200));
                      }
                    });
                  })
                  .then(data => {
                    if (data.success) {
                      noteMsg.textContent = data.message + ' (' + (data.note_length || 0) + ' حرف)';
                      noteMsg.style.color = 'green';
                      // after 4 seconds reload the page
                      setTimeout(() => {
                        window.location.href = window.location.href;
                      }, 2000);

                      // Optional: Update the textarea value if the note was saved/trimmed on the server
                      // document.querySelector('textarea[name="note"]').value = data.note_content;
                    } else {
                      noteMsg.textContent = 'خطأ: ' + (data.error || 'فشل غير معروف.'); // Error: Unknown failure
                      noteMsg.style.color = 'red';
                    }
                  })
                  .catch(error => {
                    console.error('Error during fetch:', error);
                    noteMsg.textContent = 'خطأ في الاتصال بالخادم: ' + error.message; // Error connecting to the server
                    noteMsg.style.color = 'red';
                  });
              });
            }
          });
        </script>
      <?php endif; ?>

      <div class="line"></div>

      <!-- approve/reject -->
      <div style="margin-top:20px;">
        <?php
        $can_change_status =
          (($msg->main_receiver_id == $u->id))
          && ($msg->status === 'قيد المراجعة'); ?>
        <?php if ($can_change_status): ?>
          <div class="line"></div>
          <span><?= e(t('changeStatus')) ?></span>
          <button class="btn status-accepted" id="statusApproved" data-status="مقبول"><?= e(t('accepted')) ?></button>
          <button class="btn status-rejected" id="statusRejected" data-status="مرفوض"><?= e(t('rejected')) ?></button>
          <span id="statusMsg" style="margin-left:10px;"></span>

          <script>
            (function () {
              const btnApprove = document.getElementById('statusApproved');
              const btnReject = document.getElementById('statusRejected');
              const statusMsg = document.getElementById('statusMsg');

              function setStatusMessage(msg, isError) {
                statusMsg.textContent = msg;
                statusMsg.style.color = isError ? 'red' : 'green';
                if (!isError) {
                  statusMsg.classList.add('shake');
                  setTimeout(() => statusMsg.classList.remove('shake'), 400);
                }
              }

              function changeStatus(newStatus) {
                const ask = newStatus === 'مقبول' ?
                  '<?= e(t('confirm_accept')) ?>' :
                  '<?= e(t('confirm_reject')) ?>';
                if (!confirm(ask)) return;

                btnApprove.disabled = true;
                btnReject.disabled = true;
                setStatusMessage('<?= e(t('processing')) ?>', false);

                fetch('/functions/change_msg_status.php', {
                  method: 'POST',
                  headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                  },
                  body: new URLSearchParams({
                    csrf: '<?= e(csrf_token()) ?>',
                    msg_id: '<?= (int) $msg->message_id ?>',
                    status: newStatus
                  })
                })
                  .then(async (res) => {
                    let data = null;
                    try {
                      data = await res.json();
                    } catch (_) { }
                    if (!res.ok || !data || !data.success) {
                      throw new Error((data && data.error) || '<?= e(t('status_update_failed')) ?>');
                    }
                    return data;
                  })
                  .then((data) => {
                    setStatusMessage('<?= e(t('status_updated_to')) ?> ' + data.new_status, false);
                    btnApprove.disabled = true;
                    btnReject.disabled = true;
                    btnApprove.style.display = 'none';
                    btnReject.style.display = 'none';
                    document.querySelectorAll('.print-status').forEach(el => {
                      el.textContent = data.new_status;
                      el.classList.remove('status-pending', 'status-accepted', 'status-rejected');
                      if (data.new_status === 'مقبول') el.classList.add('status-accepted');
                      else if (data.new_status === 'مرفوض') el.classList.add('status-rejected');
                      else el.classList.add('status-pending');
                    });
                  })
                  .catch((err) => {
                    setStatusMessage(err.message || '<?= e(t('try_again')) ?>', true);
                    btnApprove.disabled = false;
                    btnReject.disabled = false;
                  });
              }

              btnApprove.addEventListener('click', () => changeStatus('مقبول'));
              btnReject.addEventListener('click', () => changeStatus('مرفوض'));
            })();
          </script>
        <?php endif; ?>
        <!-- can hide/show msg -->


        <?php
        $can_hide_msg = in_array($u->role, ['CTO'], true);
        ?>
        <?php if ($can_hide_msg): ?>
          <div class="line"></div>
          <span><?= e(t('changeVisibility')) ?></span>
          <?php if ((int) $msg->hide === 0): ?>
            <button class="btn" id="hideMsgBtn"><?= e(t('hideMessage')) ?></button>
          <?php else: ?>
            <button class="btn" id="showMsgBtn"><?= e(t('showMessage')) ?></button>
          <?php endif; ?>
          <span id="hideShowMsg" style="margin-left:10px;"></span>
          <script>
            (function () {
              const hideShowMsg = document.getElementById('hideShowMsg');

              // if click CTRL+Enter, trigger the button
              document.addEventListener('keydown', function (e) {
                if (e.ctrlKey && e.key === 'Enter') {
                  const hideBtn = document.getElementById('hideMsgBtn');
                  const showBtn = document.getElementById('showMsgBtn');
                  if (hideBtn) hideBtn.click();
                  if (showBtn) showBtn.click();
                }
              });

              // مساعد لعرض الرسالة بلون مناسب + اهتزاز بسيط
              function setHideShowMessage(msg, isError) {
                hideShowMsg.textContent = msg;
                hideShowMsg.style.color = isError ? 'red' : 'green';
                if (!isError) {
                  hideShowMsg.classList.add('shake');
                  setTimeout(() => hideShowMsg.classList.remove('shake'), 400);
                }
              }

              // نحذف أي زرَيـن موجودين ثم نرسم الزر الصحيح حسب الحالة
              function renderButton(isHidden) {
                // أزل الأزرار القديمة إن وجدت
                const oldHide = document.getElementById('hideMsgBtn');
                const oldShow = document.getElementById('showMsgBtn');
                if (oldHide) oldHide.remove();
                if (oldShow) oldShow.remove();

                // كوّن زر جديد حسب الحالة
                const btn = document.createElement('button');
                btn.className = 'btn';
                if (isHidden) {
                  btn.id = 'showMsgBtn';
                  btn.textContent = '<?= e(t('showMessage')) ?>';
                  btn.addEventListener('click', () => changeVisibility(false));
                } else {
                  btn.id = 'hideMsgBtn';
                  btn.textContent = '<?= e(t('hideMessage')) ?>';
                  btn.addEventListener('click', () => changeVisibility(true));
                }

                // أدخل الزر قبل سبان الرسالة (hideShowMsg)
                hideShowMsg.parentNode.insertBefore(btn, hideShowMsg);
              }

              async function changeVisibility(hide) {
                const ask = hide ? '<?= e(t('confirm_hide')) ?>' : '<?= e(t('confirm_show')) ?>';
                if (!confirm(ask)) return;

                // عطّل الأزرار مؤقتًا (لو فيه زر ظاهر الآن)
                const curHide = document.getElementById('hideMsgBtn');
                const curShow = document.getElementById('showMsgBtn');
                if (curHide) curHide.disabled = true;
                if (curShow) curShow.disabled = true;

                setHideShowMessage('<?= e(t('processing')) ?>', false);
                console.log('Changing visibility to', hide);
                console.log(<?= (int) $msg->message_id ?>);

                try {
                  const res = await fetch('../functions/change_msg_vis.php', {
                    method: 'POST',
                    credentials: 'same-origin', // مهم لإرسال كوكي/سِشن
                    headers: {
                      'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                      csrf: '<?= e(csrf_token()) ?>',
                      msg_id: '<?= (int) $msg->message_id ?>',
                      hide: hide ? '1' : '0'
                    })
                  });


                  const text = await res.text();
                  let data = null;
                  try {
                    data = JSON.parse(text);
                  } catch (e) {
                    throw new Error('Non-JSON response: ' + text.slice(0, 200));
                  }

                  if (!res.ok || !data || !data.success) {
                    throw new Error((data && (data.error || data.details)) || `HTTP ${res.status}`);
                  }

                  // نجاح
                  setHideShowMessage(data.message || 'OK', false);
                  // بدّل الزر بحسب الحالة الجديدة
                  renderButton(!!data.hide);
                  // go back
                  window.history.back();

                } catch (err) {
                  setHideShowMessage(err.message || '<?= e(t('visibility_update_failed')) ?>', true);
                  // أعد تفعيل الزر الحالي لو فيه
                  const curHide2 = document.getElementById('hideMsgBtn');
                  const curShow2 = document.getElementById('showMsgBtn');
                  if (curHide2) curHide2.disabled = false;
                  if (curShow2) curShow2.disabled = false;
                }
              }

              // ربط الأزرار المبدئية إن وُجدت (إنت بالـ PHP تعرض واحد فقط)
              const initialHideBtn = document.getElementById('hideMsgBtn');
              const initialShowBtn = document.getElementById('showMsgBtn');
              if (initialHideBtn) initialHideBtn.addEventListener('click', () => changeVisibility(true));
              if (initialShowBtn) initialShowBtn.addEventListener('click', () => changeVisibility(false));

              // لو حاب تضيف أنيميشن بسيطة للرسالة (اختياري):
              const style = document.createElement('style');
              style.textContent = `
    .shake { animation: shake .4s; }
    @keyframes shake {
      10%, 90% { transform: translateX(-1px); }
      20%, 80% { transform: translateX(2px); }
      30%, 50%, 70% { transform: translateX(-4px); }
      40%, 60% { transform: translateX(4px); }
    }
  `;
              document.head.appendChild(style);
            })();
          </script>

        <?php endif; ?>
      </div>
    </div>


    <?php if ($attachments): ?>
      <?php
      // Consistent paths
      $UPLOADS_BASE_REL = "/uploads/";
      $UPLOADS_BASE_URL = UPLOADS_BASE_URL . '/';
      $UPLOADS_FS_DIR = realpath(__DIR__ . '/../uploads');

      $toRelUrl = function (string $rel): string {

        $UPLOADS_BASE_REL = "/uploads/";
        return $UPLOADS_BASE_REL . ltrim($rel, '/');
      };
      $toAbsUrl = function (string $rel) use ($UPLOADS_BASE_URL): string {
        $rel = ltrim($rel, '/');
        $parts = array_map('rawurlencode', explode('/', $rel));
        return $UPLOADS_BASE_URL . implode('/', $parts);
      };
      $toFsPath = function (string $rel) use ($UPLOADS_FS_DIR): string {
        return $UPLOADS_FS_DIR . DIRECTORY_SEPARATOR . basename($rel);
      };
      ?>
      <div class="not-print" style="margin-top:20px;">
        <h3><?= e(t('attachments')) ?></h3>
        <ul style="list-style:none;padding-left:0;">
            <?php foreach ($attachments as $att):
              $relPath = (string) $att['filepath'];
              $fileName = (string) $att['filename'];
              $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
              $ext = preg_replace('/[^a-z0-9]+/i', '', $ext); // sanitize extension
              $hrefAbs = $toAbsUrl($relPath);
              $srcRel = $toRelUrl($relPath);
              ?>
            <li style="margin-bottom:15px;">
              <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'])): ?>
                <div><a href="<?= e($hrefAbs) ?>" target="_blank" rel="noopener"><?= e($fileName) ?></a></div>
                <div style="margin-top:5px;">
                  <img src="<?= e($srcRel) ?>" alt="<?= e($fileName) ?>"
                    style="max-width:100%;border:1px solid #ccc;border-radius:6px;">
                </div>

              <?php elseif ($ext === 'pdf'): ?>
                <div><a href="<?= e($hrefAbs) ?>" target="_blank" rel="noopener"><?= e($fileName) ?></a></div>

              <?php elseif (in_array($ext, ['txt', 'md', 'log'])): ?>
                <?php
                // Read file and autolink plain URLs
                $rawPath = UPLOADS_BASE_URL . '/' . ltrim($relPath, '/');
                $raw = @file_get_contents($rawPath);
                // $safe = htmlspecialchars((string)$raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $safe = $raw;
                if ($safe === false) {
                  $safe = 'Error reading file: ' . htmlspecialchars($rawPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                }
                // Turn bare URLs into clickable <a class="fetch-title">…</a>
                $pattern = '~(?<!["\'>])(https?://[^\s<]+)~i';
                $linked = preg_replace_callback($pattern, function ($m) {
                  $url = $m[1];
                  $urlEsc = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                  // placeholder text is kept as URL; script will replace with page title
                  $urlEsc = str_replace('"', '&quot;', $urlEsc); // Escape quotes for HTML
                  return '<a href="' . $urlEsc . '" target="_blank" rel="noopener" class="fetch-title" data-url="' . $urlEsc . '">' . $urlEsc . '</a>';
                }, $safe);
                ?>

                <!-- <div><a href="<?= e($hrefAbs) ?>" target="_blank" rel="noopener"><?= e($fileName) ?></a></div> -->
                <div style="margin-top:6px;white-space:pre-wrap;line-height:1.5;"><?= nl2br($linked) ?></div>

              <?php else: ?>
                <div><a href="<?= e($hrefAbs) ?>" target="_blank" rel="noopener"><?= e($fileName) ?></a></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Your exact script for replacing link text with fetched titles -->
      <script>
        (function () {
          document.addEventListener('click', function (ev) {
            const a = ev.target.closest('a.fetch-title');
            if (!a) return;
            const url = a.getAttribute('href');
            setTimeout(function () {
              fetch(<?= json_encode(BASE_URL) ?> + '/functions/title_proxy.php?u=' + encodeURIComponent(url), {
                credentials: 'same-origin'
              })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                  if (data && data.title) a.textContent = data.title;
                })
                .catch(() => { });
            }, 0);
          }, {
            passive: true
          });

          window.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('a.fetch-title').forEach(function (a) {
              const url = a.getAttribute('href');
              fetch(<?= json_encode(BASE_URL) ?> + '/functions/title_proxy.php?u=' + encodeURIComponent(url), {
                credentials: 'same-origin'
              })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                  if (data && data.title) a.textContent = data.title;
                })
                .catch(() => { });
            });
          });
        })();
      </script>
    <?php endif; ?>


    <!-- Reply -->
    <div class="card not-print" style="margin-top:20px;">
      <?php if ($msg->is_case): ?> ️
        <a
          href="../../index.php?page=compose&case=1&to=<?= $sender_id ?>&subject=رد: <?= $msg->subject ?>&case_id=<?= $msg->case_id ?? $msg->message_id ?>&msg_serial=<?= urlencode($title_safe) ?>">
        <?php else: ?>
          <a
            href="../../index.php?page=compose&to=<?= $sender_id ?>&subject=رد: <?= $msg->subject ?>&msg_serial=<?= urlencode($title_safe) ?>">
          <?php endif; ?>
          <h3><?= e(t('reply')) ?></h3>
        </a>
    </div>

  </div>

  <!-- JS: visual line split + page rendering -->
  <script>
    function isArabicText(s) {
      return /[\u0600-\u06FF]/.test((s || ""));
    }

    function splitIntoVisualLines(text, options) {
      const meas = document.createElement('div');
      meas.style.position = 'absolute';
      meas.style.visibility = 'hidden';
      meas.style.left = '-9999px';
      meas.style.whiteSpace = 'pre-wrap';
      meas.style.wordWrap = 'break-word';
      meas.style.wordBreak = 'break-word';
      meas.style.fontFamily = options.fontFamily || 'Calibri, Arial, sans-serif';
      meas.style.fontSize = (options.fontSize || 16) + 'px';
      meas.style.lineHeight = options.lineHeight || '1.5';
      meas.style.direction = options.direction || 'rtl';
      meas.style.width = options.width || '170mm';
      document.body.appendChild(meas);
      const node = document.createTextNode(text || "");
      meas.appendChild(node);
      const range = document.createRange();
      const lines = [];
      let curr = '';
      let prevTop = null;

      for (let i = 0; i < (text || "").length; i++) {
        const ch = text[i];
        if (ch === '\n') {
          lines.push(curr);
          curr = '';
          prevTop = null;
          continue;
        }
        // if (ch === '\r') continue;
        range.setStart(node, i);
        range.setEnd(node, i + 1);
        const rects = range.getClientRects();
        const top = rects.length ? rects[0].top : prevTop;
        if (prevTop === null) {
          prevTop = top;
          curr += ch;
        } else if (top !== prevTop) {
          lines.push(curr);
          curr = ch;
          prevTop = top;
        } else {
          curr += ch;
        }
      }
      if (curr.length) lines.push(curr);
      document.body.removeChild(meas);
      return lines;
    }

    function chunkLines(lines, n) {
      const chunks = [];
      const lastPageMax = Math.floor(n * 0.75);
      for (let i = 0; i < lines.length; i += n) chunks.push(lines.slice(i, i + n).join('\n'));
      if (chunks.length > 0) {
        const lastIndex = chunks.length - 1;
        const lastLines = chunks[lastIndex].split('\n');
        if (lastLines.length > lastPageMax) {
          const first_part = lastLines.slice(0, lastPageMax).join('\n');
          const overflow = lastLines.slice(lastPageMax).join('\n');
          chunks[lastIndex] = first_part;

          if (overflow.length) chunks.push(overflow);
        }
      }
      return chunks;
    }

    function renderPrintPages(chunks, opts) {
      const root = document.getElementById('print-root');
      root.innerHTML = '';
      chunks.forEach((chunk, idx) => {
        const isFirst = idx === 0,
          isLast = idx === chunks.length - 1;
        const page = document.createElement('div');
        page.className = 'print';

        const header = document.createElement('div');
        header.className = 'print-header';
        header.innerHTML = `
          <img src="https://alrannah.sa/manage/images/header.png" alt="">
          <p class="print-year">${opts.serialLine} ${opts.year}</p>
          <p class="print-month">${opts.month}</p>
          <p class="print-day">${opts.day}</p>
        `;
        page.appendChild(header);

        if (isFirst) {

          const lineCount = <?= $count_of_receivers ?? 0 ?>;
          let lines = '';
          for (let i = 0; i < lineCount; i++) {
            lines += '<br>';
          }

          const subj = document.createElement('div');
          subj.className = 'print-subject';
          subj.innerHTML = `<h1>${lines}الموضوع/${opts.subject}</h1>`;
          page.appendChild(subj);

          let to = document.createElement('p');
          let to_ap = document.createElement('p');

          <?php if ($is_multi): ?>
            to.className = 'print-to';
            to.innerHTML = `<?php foreach ($toJobs as $job)
              echo '${opts.toNick} ' . $job . '<br>' ?> السلام عليكم ورحمة الله وبركاته<br>`;
              page.appendChild(to);
              to_ap.className = 'print-to_appricate';
              to_ap.innerHTML = `<?php foreach ($toJobs as $to)
              echo '${opts.toAppricate}' . '<br>' ?>`;
              page.appendChild(to_ap);

          <?php else: ?>
            to.className = 'print-to';
            to.innerHTML = `${opts.toNick} ${opts.toJob}<br> السلام عليكم ورحمة الله وبركاته<br>`;
            page.appendChild(to);
            to_ap = document.createElement('p');
            to_ap.className = 'print-to_appricate';
            to_ap.textContent = `${opts.toAppricate}`;
            page.appendChild(to_ap);
          <?php endif; ?>

        }

        function escapeHtml(s) {
          return String(s).replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
          }[ch]));
        }

        function preserveLeadingSpacesForHTML(text) {
          const escaped = escapeHtml(text || '');
          return escaped.replace(/^ +/gm, m => '&nbsp;'.repeat(m.length));
        }

        const body = document.createElement('p');
        body.className = `print-content ${isFirst ? "first" : ""}`;
        body.innerHTML = preserveLeadingSpacesForHTML(chunk);
        page.appendChild(body);


        const statusDiv = document.createElement('div');
        statusDiv.className = 'print-status';
        (function (st) {
          if (st === 'مقبول') statusDiv.classList.add('status-accepted');
          else if (st === 'مرفوض') statusDiv.classList.add('status-rejected');
          else statusDiv.classList.add('status-pending');
          statusDiv.textContent = st || 'قيد المراجعة';
        })('<?= e($status) ?>');
        document.getElementById('mail-card').appendChild(statusDiv);

        if (isLast) {
          const sender = document.createElement('p');
          sender.className = 'print-sender';
          sender.innerHTML = `<span>${opts.ending}</span><br>إدارة مطاعم و مطابخ الرنة المتميزة<br>${opts.fromJob}<br><br><br><span>${opts.fromName}</span>`;

          page.appendChild(sender);

          <?php if (USER::getById($sender_id)->role === 'CEO'): ?>
            const CEOStamp = document.createElement('img');
            CEOStamp.src = 'https://alrannah.sa/manage/images/stamp/main_stamp.png';
            CEOStamp.classList.add('print-ceo-stamp');
            page.appendChild(CEOStamp);
          <?php endif; ?>

          // signature image by $sender_sign
          <?php if ($sender_sign): ?>
            const signImg = document.createElement('img');
            signImg.src = '<?= e($sender_sign) ?>';
            signImg.classList.add('print-signature');
            sender.insertBefore(signImg, sender.children[2]); // before fromJob
          <?php endif; ?>
          <?php if ($note): ?>
            const note = document.createElement('div');
            note.innerHTML = `${opts.note.replace(/(?:\r\n|\r|\n)/g, '<br>')} `;
            note.classList.add('print-note');
            if (opts.note.trim() !== '') {
              const noteSign = document.createElement('img');
              noteSign.src = 'https://alrannah.sa/manage/images/sign/sulaiman.png';
              noteSign.classList.add('print-note-signature');
              note.appendChild(noteSign);
              const noteStamp = document.createElement('img');
              noteStamp.src = 'https://alrannah.sa/manage/images/stamp/main_stamp.png';
              noteStamp.classList.add('print-note-stamp');
              note.appendChild(noteStamp);
            }
            sender.appendChild(note); // before fromJob
          <?php endif; ?>


          // date of message at bottom in the done by
          // done by
          <?php if ($sender_id !== $msg->sender_id): ?>
            const doneSign = document.createElement('img');
            doneSign.src = '<?= e(USER::getById($msg->sender_id)->signure ?? '') ?>';
            doneSign.classList.add('print-done-signature');
            const lastLines = chunk.split('\n').length;
            // alert(lastLines);
            doneSign.style.bottom = (20 + (22 - lastLines) * 8) + 'mm';
            page.appendChild(doneSign);
          <?php endif; ?>
          const doneBy = document.createElement('div');
          doneBy.textContent = `حرر ${opts.createdat} ${opts.writerfirstname} `;
          doneBy.classList.add('print-doneby');
          page.appendChild(doneBy);

        }

        const footer = document.createElement('div');
        footer.className = 'print-footer';
        footer.innerHTML = `<img src="https://alrannah.sa/manage/images/footer.png" alt="">`;
        page.appendChild(footer);

        root.appendChild(page);
        if (!isLast) {
          const br = document.createElement('div');
          br.className = 'page-break';
          root.appendChild(br);
        }
      });
    }

    document.addEventListener('DOMContentLoaded', () => {
      const rawBody = <?= json_encode($msg->body, JSON_UNESCAPED_UNICODE) ?>;
      const arabic = <?= preg_match('/\p{Arabic}/u', $msg->body) ? 'true' : 'false' ?>;
      const direction = arabic ? 'rtl' : 'ltr';
      const lines = splitIntoVisualLines(rawBody, {
        fontFamily: 'Calibri, Arial, sans-serif',
        fontSize: 18,
        lineHeight: '1.5',
        direction,
        width: '170mm'
      });
      // add empty lines depenging on $count of lines
      const lineCount = <?= $count_of_receivers ?? 0 ?>;
      for (let i = 0; i < lineCount; i++) {
        lines.unshift('');
      }
      const chunks = chunkLines(lines, 22);


      // get only yyyy/mm/dd from created_at (assumed format: 2023-08-15 14:30:00)


      const opts = {
        serialLine: serialLine,
        year: <?= json_encode($msgYEAR) ?>,
        month: <?= json_encode($msgMONTH) ?>,
        day: <?= json_encode($msgDAY) ?>,
        subject: <?= json_encode($msg->subject, JSON_UNESCAPED_UNICODE) ?>,
        toNick: <?= json_encode($msg->to_nickname ?? '', JSON_UNESCAPED_UNICODE) ?>,
        toJob: <?= json_encode(($TOjobTitle ?: ''), JSON_UNESCAPED_UNICODE) ?>,
        toName: <?= json_encode($msg->receiver_name ?? '', JSON_UNESCAPED_UNICODE) ?>,
        toAppricate: <?= json_encode($msg->to_appreciate ?? '', JSON_UNESCAPED_UNICODE) ?>,
        ending: <?= json_encode($msg->ending ?? '', JSON_UNESCAPED_UNICODE) ?>,
        fromJob: <?= json_encode(($FROMjobTitle ?: ''), JSON_UNESCAPED_UNICODE) ?>,
        fromName: <?= json_encode(USER::getById($sender_id)->fullname ?? '', JSON_UNESCAPED_UNICODE) ?>,
        fromfirstname: <?= json_encode(USER::getById($sender_id)->first_name ?? '', JSON_UNESCAPED_UNICODE) ?>,
        writerfirstname: <?= json_encode(USER::getById($msg->sender_id)->first_name ?? '', JSON_UNESCAPED_UNICODE) ?>,
        note: <?= json_encode($msg->note ?? '', JSON_UNESCAPED_UNICODE) ?>,
        createdat: <?= json_encode(explode(" ", $msg->created_at)[0], JSON_UNESCAPED_UNICODE) ?>
      };
      renderPrintPages(chunks, opts);
    });

    // Multi-recipient helpers (same as your version)
    function autoDir(el) {
      const setD = (txt) => {
        const ar = /[\u0600-\u06FF]/.test(txt);
        el.style.direction = ar ? "rtl" : "ltr";
        el.style.textAlign = ar ? "right" : "left";
      };
      const v = (el.value ?? el.textContent ?? "") + "";
      setD(v);
      if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
        el.addEventListener('input', () => setD(el.value || ""));
      }
    }

    function initRecipients({
      searchId,
      selectId,
      chipsId,
      hiddenId,
      preselectedIds = []
    }) {
      const $search = document.getElementById(searchId);
      const $select = document.getElementById(selectId);
      const $chips = document.getElementById(chipsId);
      const $hidden = document.getElementById(hiddenId);

      const selected = new Map();

      function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, m => ({
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#39;'
        }[m]));
      }

      function initials(name) {
        const parts = (name || '').trim().split(/\s+/, 2);
        return parts.map(p => (p[0] || '').toUpperCase()).join('') || 'U';
      }

      function syncHidden() {
        $hidden.innerHTML = '';
        for (const [id] of selected) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'receiver_ids[]';
          input.value = id;
          $hidden.appendChild(input);
        }
      }

      function addChip(user) {
        if (selected.has(user.id)) return;
        selected.set(user.id, user);
        const chip = document.createElement('span');
        chip.className = 'chip';
        const ava = user.pic ? `<img class="chip-ava" src="${user.pic}" alt="">` : `<span class="chip-ava">${initials(user.fullname)}</span>`;
        chip.innerHTML = `${ava} ${escapeHtml(user.fullname)} <small>(${escapeHtml(user.email)})</small> <button type="button" class="chip-x" aria-label="Remove">×</button>`;
        chip.querySelector('.chip-x').onclick = () => {
          selected.delete(user.id);
          const opt = [...$select.options].find(o => o.value === user.id);
          if (opt) opt.style.display = '';
          chip.remove();
          syncHidden();
        };
        $chips.appendChild(chip);
        syncHidden();
      }

      function optionToUser(opt) {
        return {
          id: opt.value,
          fullname: opt.getAttribute('data-fullname') || opt.textContent,
          email: opt.getAttribute('data-email') || '',
          pic: opt.getAttribute('data-pic') || ''
        };
      }

      $search && $search.addEventListener('input', () => {
        const term = ($search.value || '').trim().toLowerCase();
        $select.selectedIndex = 0;
        for (const opt of $select.options) {
          if (!opt.value) continue;
          const txt = (opt.textContent || '').toLowerCase();
          const taken = selected.has(opt.value);
          opt.style.display = (txt.includes(term) && !taken) ? '' : 'none';
        }
        try {
          $select.focus();
        } catch (e) { }
      });

      $select && $select.addEventListener('change', () => {
        const id = $select.value;
        if (!id) return;
        const opt = $select.selectedOptions[0];
        addChip(optionToUser(opt));
        opt.style.display = 'none';
        $select.selectedIndex = 0;
        $search && $search.focus();
      });

      preselectedIds.forEach(pid => {
        const opt = [...$select.options].find(o => o.value == pid);
        if (opt) {
          addChip(optionToUser(opt));
          opt.style.display = 'none';
        }
      });

      return {
        addChip
      };
    }

    document.addEventListener("DOMContentLoaded", () => {
      const rplPre = [<?= (int) $sender_id ?>];
      const rpl = initRecipients({
        searchId: 'rplSearch',
        selectId: 'rplSelect',
        chipsId: 'rplChips',
        hiddenId: 'rplHidden',
        preselectedIds: rplPre
      });
      const rSub = document.getElementById("replySubject");
      const rBody = document.getElementById("replyBody");
      if (rSub) {
        const s = (rSub.value || '').trim();
        if (!(s.toLowerCase().startsWith('re:') || s.startsWith('رد:'))) {
          rSub.value = (document.documentElement.getAttribute('dir') === 'rtl' ? 'رد: ' : 'Re: ') + s;
        }
        autoDir(rSub);
      }
      if (rBody) autoDir(rBody);

      // Guard reply submit
      const form = document.getElementById('replyForm');
      form && form.addEventListener('submit', (e) => {
        if (!document.querySelector('#rplChips .chip')) {
          e.preventDefault();
          const s = document.getElementById('rplSearch');
          s && (s.classList.add('shake'), s.focus(), setTimeout(() => s.classList.remove('shake'), 450));
        }
      });
    });
  </script>
</body>

</html>