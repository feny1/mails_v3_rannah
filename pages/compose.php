<?php
// pages/compose.php
// Configuration inherited from index.php


use MODELS\USER;
use MODELS\PERMISSION;
// Include theme system
require_once __DIR__ . '/../assets/STATICS/statics.php';
require_once __DIR__ . '/../functions/theme_switcher.php';

$token = bin2hex(random_bytes(10));
$u = USER::getById($_SESSION['user']['id'] ?? 0);
$uid = (int) ($u->id ?? 0);
$users = list_users(); // Expected: id, fullname, email, (pic?) if available

// HTML-escape helper
if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

$sendAs = PERMISSION::getWritersForSender($u->id);

$job_title = getJobArabicTitle($u->role, $u->getBranchName());
$isForceFillCase = hasPermissionForRole($u->role ?? '', 'force_fill_case');
$hideAndDisableFields = $isForceFillCase ? 'style="display:none;" disabled' : '';
$isCase = (isset($_GET['case']) && $_GET['case'] == '1') || !hasPermissionForRole($u->role ?? '', 'can_send_normal_message');
$has_to_url = (isset($_GET['to']) && is_numeric($_GET['to']) && (int) $_GET['to'] > 0) || false;

?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="shortcut icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= e(t('compose')) ?></title>
  <?php include_once __DIR__ . '/../assets/STYLES/COMPOSE.php'; ?>
</head>

<body>
  <!-- Theme Switcher -->
  <?= renderThemeSwitcher() ?>
  <div class="mail-shell">
    <div class="mail-header">
      <div class="navbar-container">
        <!-- Mobile Menu Button -->
        <button class="mobile-menu-btn" onclick="toggleDrawer()" aria-label="Menu">☰</button>

        <!-- Brand Section -->
        <div class="navbar-section navbar-left">
          <div class="brand" onclick="window.location.href='index.php?page=dashboard'">
            <span><?= e(t('al_rannah_sa', 'Al Rannah SA')) ?></span>
          </div>
        </div>

        <!-- Center Navigation (Desktop) -->
        <div class="navbar-section navbar-center">
          <a href="index.php?page=dashboard" class="nav-link">
            🏠 <?= e(t('home')) ?>
          </a>
          <a href="index.php?page=inbox" class="nav-link">
            📥 <?= e(t('inbox')) ?>
          </a>
          <a href="index.php?page=sent" class="nav-link">
            📤 <?= e(t('sent')) ?>
          </a>
          <a href="index.php?page=compose" class="nav-link active">
            ✍️ <?= e(t('compose')) ?>
          </a>
        </div>

        <!-- Right Section -->
        <div class="navbar-section navbar-right">
          <a href="<?= e(toggle_lang_url()) ?>" class="btn btn-secondary">
            🌐 <?= e(t('toggle_lang')) ?>
          </a>
          <a href="index.php?action=logout" class="btn btn-secondary">
            🚪 <?= e(t('logout')) ?>
          </a>
        </div>
      </div>
    </div>

    <div class="main-content">
      <div class="content-like">
        <h1 style="color: white; margin: 0 0 24px 0; font-size: 24px; font-weight: 600;">
          <?= isset($_GET['msg_serial']) ? e(t('replay')) . ' ' . $_GET['msg_serial'] : e(t('compose')) ?>
        </h1>

        <!-- Compose Form -->
        <form method="POST" action="functions/send.php" onsubmit="this.querySelector('button').style.display='none';"
          enctype="multipart/form-data" id="composeForm">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="token" value="<?= $token ?>">

          <!-- Case mode toggle -->
          <label class="small" style="display:block;margin-bottom:8px;" <?= $isCase || $has_to_url ? 'style="display:none;"' : '' ?>>
            <input type="checkbox" id="is_case" name="is_case" value="1">
            <span><?= e(t('cases')) ?></span>
          </label>
          <label class="small" style="display:block;margin-bottom:8px;" <?= $isCase || $has_to_url ? 'style="display:none;"' : '' ?>>
            <input type="checkbox" id="is_multi" name="is_multi" value="0">
            <span><?= e(t('multi')) ?></span>
          </label>

          <script>
            document.addEventListener('DOMContentLoaded', function () {
              const caseCheckbox = document.getElementById('is_case');
              const multiCheckbox = document.getElementById('is_multi');
              if (caseCheckbox && <?= $isCase || $has_to_url ? 'true' : 'false' ?>) {
                caseCheckbox.checked = true;
                multiCheckbox.disabled = true;
                multiCheckbox.style.opacity = '0.3';
                // make it read-only (not toggleable)
                caseCheckbox.disabled = true;
              }

            });

            // on change of caseCheckbox, disable/enable multiCheckbox
            document.getElementById('is_case').addEventListener('change', function () {
              const multiCheckbox = document.getElementById('is_multi');
              if (this.checked) {
                multiCheckbox.disabled = true;
                multiCheckbox.checked = false;
                multiCheckbox.style.opacity = '0.3';
              } else {
                multiCheckbox.disabled = false;
                multiCheckbox.style.opacity = '1';
              }
            });
            // and the opposite
            document.getElementById('is_multi').addEventListener('change', function () {
              const caseCheckbox = document.getElementById('is_case');
              if (this.checked) {
                caseCheckbox.disabled = true;
                caseCheckbox.checked = false;
                caseCheckbox.style.opacity = '0.3';
              } else {
                caseCheckbox.disabled = false;
                caseCheckbox.style.opacity = '1';
              }
            });
          </script>

          <!-- ========================
             Send As (From) selection
            =============================-->
          <label for="send_as"><?= e(t('send_as')) ?></label>
          <select name="send_as" id="send_as" class="input">
            <option value="" selected default><?= e($u->fullname) ?> (<?= e(getFullJobTitle($u->role)) ?>)</option>
            <?php foreach ($sendAs as $sa): ?>
              <option value="<?= (int) $sa->id ?>">
                <?= e($sa->fullname) ?> (<?= e(getFullJobTitle($sa->role)) ?>)
              </option>
            <?php endforeach; ?>
          </select>

          <!-- ===========================
             Recipients (search + select + chips)
             =========================== -->
          <label for="toSearch"><?= e(t('to')) ?>
            <!-- <?= isset($_GET['to']) ? USER::getById($_GET['to'])->fullname : '' ?> -->
          </label>
          <div class="to-wrap">
            <!-- Search input (filters the select below) -->
            <input type="text" id="toSearch" class="input" placeholder="<?= e(t('selectUser')) ?>" autocomplete="off"
              autocapitalize="none" autocorrect="off" />

            <!-- Plain select (no list view) -->
            <select id="toSelect" class="input">
              <option value="" selected><?= e(t('selectUser')) ?></option>
              <?php foreach ($users as $uu):
                if ($uu['id'] == $u->id)
                  continue; ?>
                <option value="<?= (int) $uu['id'] ?>" data-email="<?= e($uu['email']) ?>"
                  data-fullname="<?= e($uu['fullname']) ?>" data-pic="<?= e($uu['pic'] ?? '') ?>">
                  <?= e($uu['fullname']) ?> (<?= e(getFullJobTitle($uu['role'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>

            <!-- Chips (selected recipients) and their hidden inputs -->
            <div class="chips" id="toChips"></div>
            <div id="toHidden"></div>
          </div>

          <!-- Subject (with suggestions) -->
          <label style="margin-top:10px;"><?= e(t('subject')) ?></label>
          <input list="subjectOptions" class="input" name="subject" maxlength="255" required
            placeholder="<?= e(t('subject')) ?>" value="<?= e($_GET['subject'] ?? '') ?>">
          <datalist id="subjectOptions">
            <option value="طلب مراسلة إدارية إدارية">
            <option value="طلب دعم فني">
            <option value="طلب صيانة">
            <option value="طلب إجازة">
            <option value="طلب شراء معدات">
            <option value="طلب تدريب">
            <option value="شكوى موظف">
            <option value="اقتراح تحسين">
            <option value="متابعة طلب سابق">
            <option value="استفسار عام">
            <option value="تنويه هام">
            <option value="إعلان داخلي">
            <option value="تقرير شهري">
            <option value="تقرير أسبوعي">
            <option value="تقرير يومي">
            <option value="دعوة لحضور اجتماع">
            <option value="تأكيد حضور اجتماع">
            <option value="إلغاء اجتماع">
          </datalist>

          <!-- Nickname / Appreciation (note: ids/keys keep “appricate” spelling as in schema) -->
          <label for="to-nickname" <?= $hideAndDisableFields ?>><?= e(t('nickname')) ?></label>
          <select name="to-nickname" id="to-nickname" class="input" <?= $hideAndDisableFields ?>>
            <option value="سعادة" selected>سعادة</option>
            <option value="السيد">السيد</option>
            <option value="السيدة">السيدة</option>
            <option value="السادة">السادة</option>
            <option value="السيدات">السيدات</option>
            <option value="الأستاذ">الأستاذ</option>
            <option value="الأستاذة">الأستاذة</option>
            <option value="الدكتور">الدكتور</option>
            <option value="الدكتورة">الدكتورة</option>
            <option value="المهندس">المهندس</option>
            <option value="المهندسة">المهندسة</option>
            <option value="الزميل">الزميل</option>
            <option value="الزميلة">الزميلة</option>
          </select>

          <label for="to-appricate" <?= $hideAndDisableFields ?>><?= e(t('appricate')) ?></label>
          <select name="to-appreciate" id="to-appricate" class="input" <?= $hideAndDisableFields ?>>
            <option value="الموقر">الموقر</option>
            <option value="المحترم" selected>المحترم</option>
            <option value="المكرم">المكرم</option>
            <option value="المعالي">المعالي</option>
            <option value="الفاضل">الفاضل</option>
            <option value="الفضيلة">الفضيلة</option>
            <option value="الكريم">الكريم</option>
            <option value="العزيز">العزيز</option>
            <option value="الغالي">الغالي</option>
          </select>

          <!-- Message body -->
          <label style="margin-top:10px;">
            <?= e(t('message')) ?>
            <div style="font-size:13px; color:#6b7280; margin:4px 0; line-height:1.4;">
              💡 <strong>نصيحة:</strong> يمكنك الإشارة إلى رسالة سابقة بكتابة رقمها المرجعي في منتصف النص (مثال:
              CTO-0001/2025)
            </div>
            <span class="tooltip-trigger"
              title="نصائح مهمة لكتابة الرسالة:&#10;• لا يحتاج كتابة تحية في بداية الرسالة - يمكنك البدء مباشرة بمحتوى الرسالة&#10;• تأكد من مراجعة الرسالة قبل الإرسال&#10;• تجنب استخدام العبارات العامة وكن محددًا قدر الإمكان&#10;• استخدم لغة واضحة ومباشرة&#10;• تجنب استخدام العبارات المعقدة أو الفنية دون تفسير&#10;• تأكد من أن الرسالة خالية من الأخطاء الإملائية والنحوية&#10;• استخدم تنسيقًا مناسبًا لجعل الرسالة أكثر وضوحًا - ضع 5 مسافات قبل كل فقرة&#10;• تأكد من أن الرسالة تتبع الهيكل المناسب&#10;• للإشارة لرسالة سابقة، اكتب رقمها المرجعي في النص">❓</span>
          </label>
          <textarea class="input" name="body" id="body" rows="10" placeholder="<?= e(t('message')) ?>"></textarea>
          <!-- button to add tap (five spaces) -->

          <!-- Button to add 5 spaces -->
          <!-- <button type="button" id="add-tab" class="btn" <?= $hideAndDisableFields ?>>إضافة فراغ بداية فقرة</button> -->

          <script>
            const textarea = document.getElementById('body');
            const btn = document.getElementById('add-tab');

            btn.addEventListener('click', () => {
              const start = textarea.selectionStart;
              const end = textarea.selectionEnd;

              // Insert 5 spaces at cursor position
              const spaces = '     ';
              textarea.value = textarea.value.substring(0, start) + spaces + textarea.value.substring(end);

              // Move cursor after inserted spaces
              textarea.selectionStart = textarea.selectionEnd = start + spaces.length;
              textarea.focus();
            });
            textarea.addEventListener('keydown', function (e) {
              if (e.key === 'Tab') {
                e.preventDefault(); // prevent default tab behavior (focus change)
                const start = this.selectionStart;
                const end = this.selectionEnd;

                // set textarea value to: text before caret + tab + text after caret
                this.value = this.value.substring(0, start) + "\t" + this.value.substring(end);

                // move caret after the tab
                this.selectionStart = this.selectionEnd = start + 1;
              }
            });
          </script>

          <!-- Live page count meter (prints-like lines) -->
          <div class="meter" id="pageMeter" aria-live="polite" <?= $hideAndDisableFields ?>></div>

          <!-- Optional AI enhancer (kept commented) -->
          <!-- <button type="button" id="aiImprove" class="btn" style="margin-top:8px;">اضغط للتحسين بالذكاء الاصطناعي</button> -->
          <small id="aiStatus" class="small" style="margin-inline-start:8px;color:#6b7280;"></small>

          <!-- Ending/sign-off -->
          <label <?= $hideAndDisableFields ?> style="margin-top:10px;"><?= e(t('ending')) ?></label>
          <input list="endingOptions" type="text" name="ending" id="ending" class="input"
            placeholder="وتقبلوا احترامي وتقديري …" required <?= $hideAndDisableFields ?>
            value="<?= $isForceFillCase ? "وتقبلوا احترامي وتقديري …" : "" ?>">
          <datalist id="endingOptions">
            <option value="وتقبلوا احترامي وتقديري …">
            <option value="وتفضلوا بقبول فائق الاحترام …">
            <option value="وتفضلوا بقبول خالص التحية والتقدير …">
            <option value="وتفضلوا بقبول وافر الاحترام والتقدير …">
            <option value="وتفضلوا بقبول فائق الاحترام والتقدير …">
            <option value="وتفضلوا بقبول أسمى آيات الشكر والتقدير …">
            <option value="وتفضلوا بقبول أسمى آيات الاحترام والتقدير …">
            <option value="وتفضلوا بقبول فائق الشكر والتقدير …">
            <option value="وتفضلوا بقبول وافر الشكر والتقدير …">
            <option value="مع خالص الشكر والتقدير …">
            <option value="مع خالص الاحترام والتقدير …">
            <option value="مع أطيب التحيات …">
          </datalist>

          <!-- From (disabled, for preview/header) -->
          <label for="from"><?= e(t('from')) ?></label>
          <input type="text" name="from" id="from" class="input"
            value="<?= e(($job_title ?? '')) . ' ' . e($u->fullname ?? '') ?>" disabled>

          <!-- ===========================================================
             Attachments UI (Device files + Archive picker)
             =========================================================== -->
          <label style="margin-top:10px;"><?= e(t('attachments')) ?></label>

          <!-- Hidden native file input (stays inside the form) -->
          <input type="file" id="attach_files" name="attachments[]" multiple style="display:none;">

          <!-- Badges/summary for selected files and archive count -->
          <div id="attach_badges" style="display:flex;flex-wrap:wrap;gap:6px;margin:.5rem 0;"></div>

          <!-- Button to open attachments popup -->
          <button type="button" class="btn" id="open_attach_popup">إضافة مرفق</button>

          <!-- Modal Backdrop -->
          <div id="attach_popup_backdrop"
            style="position:fixed;inset:0;background:rgba(0,0,0,.35);display:none;z-index:9998;"></div>

          <!-- Modal Dialog -->
          <div id="attach_popup" role="dialog" aria-modal="true" aria-labelledby="attach_popup_title"
            style="position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);background:#101010;width:min(720px,92vw);max-height:80vh;display:none;z-index:9999;border-radius:10px;box-shadow:0 12px 40px rgba(255, 255, 255, 0.18);">
            <div
              style="padding:14px 16px;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;">
              <strong id="attach_popup_title">إضافة مرفق</strong>
              <button type="button" id="close_attach_popup" class="btn" aria-label="Close">×</button>
            </div>

            <div style="padding:12px 16px;">
              <!-- Tabs -->
              <div style="display:flex;gap:8px;margin-bottom:10px;">
                <button type="button" class="btn primary" id="tab_btn_device">من الجهاز</button>
                <button type="button" class="btn" id="tab_btn_archive">من الأرشيف</button>
              </div>

              <!-- DEVICE TAB -->
              <div id="tab_panel_device">
                <p class="small" style="color:#6b7280;margin:.2rem 0 .6rem;">اختر ملفات من جهازك ليتم رفعها كمرفقات.</p>
                <button type="button" class="btn" id="choose_device_files">اختيار ملفات…</button>
                <ul id="device_files_list" style="margin-top:.6rem;padding-inline-start:18px;font-size:.95em;"></ul>
              </div>

              <!-- ARCHIVE TAB -->
              <div id="tab_panel_archive" style="display:none;">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;flex-wrap:wrap;">
                  <strong>Problem Analyses</strong>
                  <label class="small" title="إرفاق ملف .txt يحوي روابط العناصر المحددة">
                    <input type="checkbox" name="attach_problem_links" value="1" checked style="display: none;">
                    <!-- Toggle kept hidden; always generate .txt links when selected -->
                  </label>
                  <input type="text" id="pa_search" class="input" placeholder="بحث بالعنوان/المعرف…"
                    style="max-width:260px;">
                </div>

                <!-- Archive list (limited to 500, ordered DESC) -->
                <div id="pa_list"
                  style="max-height:320px;overflow:auto;border:1px solid #e5e7eb;border-radius:8px;padding:.5rem;">
                  <?php
                  // Using prepared statement; columns should match your schema
                  $stmt = $conn->prepare("SELECT * FROM `problem_analyses` where user_id = $uid ORDER BY id DESC LIMIT 500");
                  $stmt->execute();
                  $res = $stmt->get_result();
                  if ($res && $res->num_rows > 0):
                    while ($row = $res->fetch_assoc()):
                      $pa_id = (int) $row['id'];
                      $pa_title = trim((string) ($row['title'] ?? ''));
                      $pa_date = e(substr((string) ($row['created_at'] ?? ''), 0, 10));
                      $safe_title = e($pa_title === '' ? "PA #$pa_id" : $pa_title);
                      $url = "https://mails.alrannah.sa/pages/view.php?type=1&id={$pa_id}";
                      ?>
                      <label class="pa-item" data-id="<?= $pa_id ?>" data-title="<?= $safe_title ?>"
                        data-date="<?= $pa_date ?>"
                        style="display:flex;align-items:flex-start;gap:10px;padding:.45rem .3rem;border-bottom:1px solid #f3f4f6;">
                        <input type="checkbox" value="<?= $pa_id ?>" class="pa_check">
                        <div style="flex:1">
                          <div><strong>#<?= $pa_id ?></strong> — <?= $safe_title ?> <small
                              style="opacity:.7;">(<?= $pa_date ?>)</small></div>
                          <!-- Link kept hidden by default:
                      <div><a href="<?= e($url) ?>" target="_blank" style="font-size:12px;"><?= e($url) ?></a></div> -->
                        </div>
                      </label>
                      <?php
                    endwhile;
                  else:
                    ?>
                    <div style="opacity:.7;">لا توجد عناصر</div>
                  <?php endif; ?>
                </div>

                <!-- Holder for chosen archive IDs (hidden inputs get injected here) -->
                <div id="archive_hidden_holder"></div>

                <div style="margin-top:8px;font-size:12px;color:#6b7280;">
                  <span id="pa_count">0 محدد</span>
                </div>
              </div>
            </div>

            <!-- Modal footer actions -->
            <div style="padding:12px 16px;border-top:1px solid #e5e7eb;display:flex;gap:8px;justify-content:flex-end;">
              <button type="button" class="btn" id="attach_popup_save">حفظ</button>
              <button type="button" class="btn" id="attach_popup_cancel">إلغاء</button>
            </div>
          </div>

          <!-- Attachments modal scripts (open/close, tabs, selection) -->
          <script>
            (function () {
              const backdrop = document.getElementById('attach_popup_backdrop');
              const modal = document.getElementById('attach_popup');
              const openBtn = document.getElementById('open_attach_popup');
              const closeBtn = document.getElementById('close_attach_popup'); // X button
              const cancelBtn = document.getElementById('attach_popup_cancel');
              const saveBtn = document.getElementById('attach_popup_save');

              const tabBtnDev = document.getElementById('tab_btn_device');
              const tabBtnArc = document.getElementById('tab_btn_archive');
              const tabDev = document.getElementById('tab_panel_device');
              const tabArc = document.getElementById('tab_panel_archive');

              // keep the real (server) file input but we will *not* rely on the browser to append into it
              const fileInput = document.getElementById('attach_files');
              const filesList = document.getElementById('device_files_list');
              const badges = document.getElementById('attach_badges');

              const paSearch = document.getElementById('pa_search');
              const paList = document.getElementById('pa_list');
              const paCount = document.getElementById('pa_count');
              const hiddenHolder = document.getElementById('archive_hidden_holder');

              // DataTransfer buffer to accumulate selected files across multiple picks (source of truth)
              const dtBuffer = new DataTransfer();

              // Modal open/close helpers
              function openModal() {
                backdrop.style.display = 'block';
                modal.style.display = 'block';
              }

              function closeModal() {
                backdrop.style.display = 'none';
                modal.style.display = 'none';
              }
              openBtn?.addEventListener('click', openModal);

              // Reset only when X pressed and confirmed
              function resetModalState() {
                while (dtBuffer.items.length) dtBuffer.items.remove(0);
                if (fileInput) {
                  try {
                    fileInput.files = dtBuffer.files;
                  } catch (e) {
                    fileInput.value = '';
                  }
                }
                if (filesList) filesList.innerHTML = '';
                if (hiddenHolder) hiddenHolder.innerHTML = '';
                if (paList) {
                  const checks = paList.querySelectorAll('.pa_check');
                  checks.forEach(ch => {
                    ch.checked = false;
                  });
                }
                if (paSearch) paSearch.value = '';
                clearBadgesOf('archive');
                clearBadgesOf('device');
                if (paCount) paCount.textContent = '0 محدد';
              }

              // Close (X) button should ask for confirmation and then reset+close if confirmed
              closeBtn?.addEventListener('click', () => {
                const ok = confirm('هل تريد إغلاق النافذة وإلغاء/حذف الاختيارات؟');
                if (ok) {
                  resetModalState();
                  closeModal();
                }
              });

              // Cancel: just close modal (do NOT reset)
              cancelBtn?.addEventListener('click', () => closeModal());

              // Backdrop click: close modal but DO NOT reset (keeps state)
              backdrop?.addEventListener('click', (e) => {
                if (e.target === backdrop) closeModal();
              });

              // Tabs logic
              function activateTab(which) {
                if (which === 'dev') {
                  tabDev.style.display = 'block';
                  tabArc.style.display = 'none';
                  tabBtnDev.classList.add('primary');
                  tabBtnArc.classList.remove('primary');
                } else {
                  tabDev.style.display = 'none';
                  tabArc.style.display = 'block';
                  tabBtnArc.classList.add('primary');
                  tabBtnDev.classList.remove('primary');
                }
              }
              tabBtnDev?.addEventListener('click', () => activateTab('dev'));
              tabBtnArc?.addEventListener('click', () => activateTab('arc'));
              activateTab('dev');

              // NEW: create a *temporary* file input each time the user wants to pick files.
              // This avoids browser behavior that replaces the existing input's FileList.
              const chooseBtn = document.getElementById('choose_device_files');
              chooseBtn?.addEventListener('click', () => {
                const tmp = document.createElement('input');
                tmp.type = 'file';
                tmp.multiple = true;
                tmp.style.display = 'none';
                // optional: copy accept attribute from your real input if you have one
                if (fileInput && fileInput.hasAttribute('accept')) tmp.setAttribute('accept', fileInput.getAttribute('accept'));
                document.body.appendChild(tmp);

                tmp.addEventListener('change', (ev) => {
                  const newFiles = ev.target.files;
                  if (!newFiles || newFiles.length === 0) {
                    document.body.removeChild(tmp);
                    return;
                  }

                  // Append unique files to dtBuffer (dedupe by name+size+lastModified)
                  for (const f of newFiles) {
                    const exists = Array.from(dtBuffer.files).some(existing =>
                      existing.name === f.name && existing.size === f.size && existing.lastModified === f.lastModified
                    );
                    if (!exists) dtBuffer.items.add(f);
                  }

                  // Try to sync back to the real file input (may throw in some browsers — ignore)
                  try {
                    fileInput.files = dtBuffer.files;
                  } catch (e) { }

                  renderFilesListFromBuffer();
                  document.body.removeChild(tmp);
                });

                // open native picker
                tmp.click();
              });

              // Render selected device files from dtBuffer
              function renderFilesListFromBuffer() {
                filesList.innerHTML = '';
                const files = Array.from(dtBuffer.files || []);
                if (files.length === 0) return;
                files.forEach(f => {
                  const liNode = document.createElement('li');
                  liNode.style.display = 'flex';
                  liNode.style.justifyContent = 'space-between';
                  liNode.style.alignItems = 'center';
                  liNode.style.gap = '8px';

                  const label = document.createElement('span');
                  label.textContent = f.name + ' (' + (Math.round(f.size / 1024)) + ' KB)';

                  const rem = document.createElement('button');
                  rem.type = 'button';
                  rem.textContent = 'إزالة';
                  rem.style.marginLeft = '12px';
                  rem.addEventListener('click', () => {
                    // remove from dtBuffer by matching name+size+lastModified
                    for (let i = 0; i < dtBuffer.items.length; i++) {
                      const it = dtBuffer.items[i];
                      const file = it.getAsFile ? it.getAsFile() : null;
                      if (file && file.name === f.name && file.size === f.size && file.lastModified === f.lastModified) {
                        dtBuffer.items.remove(i);
                        break;
                      }
                    }
                    try {
                      fileInput.files = dtBuffer.files;
                    } catch (e) { }
                    renderFilesListFromBuffer();
                    clearBadgesOf('device');
                    if ((dtBuffer.files && dtBuffer.files.length) > 0) addBadge('device', 'ملفات: ' + dtBuffer.files.length);
                  });

                  liNode.appendChild(label);
                  liNode.appendChild(rem);
                  filesList.appendChild(liNode);
                });

                clearBadgesOf('device');
                if (dtBuffer.files && dtBuffer.files.length > 0) addBadge('device', 'ملفات: ' + dtBuffer.files.length);
              }

              // Archive tab: selection counter + search filter
              function updatePaCount() {
                const n = paList.querySelectorAll('.pa_check:checked').length;
                paCount.textContent = n + ' محدد';
              }
              paList?.addEventListener('change', (e) => {
                if (e.target && e.target.classList.contains('pa_check')) updatePaCount();
              });
              updatePaCount();

              paSearch?.addEventListener('input', () => {
                const term = (paSearch.value || '').trim().toLowerCase();
                const items = paList.querySelectorAll('.pa-item');
                items.forEach(el => {
                  const id = (el.getAttribute('data-id') || '').toLowerCase();
                  const title = (el.getAttribute('data-title') || '').toLowerCase();
                  const date = (el.getAttribute('data-date') || '').toLowerCase();
                  const show = (!term || id.includes(term) || title.includes(term) || date.includes(term));
                  el.style.display = show ? 'flex' : 'none';
                });
              });

              // Helpers for badges summary
              function clearBadgesOf(kind) {
                [...badges.querySelectorAll('.badge-' + kind)].forEach(x => x.remove());
              }

              function addBadge(kind, text) {
                const span = document.createElement('span');
                span.className = 'badge-' + kind;
                span.style.cssText = 'display:inline-flex;align-items:center;gap:6px;background:#f3f4f6;border:1px solid #e5e7eb;border-radius:16px;padding:4px 8px;font-size:12px;color:#111827;';
                span.textContent = text;
                badges.appendChild(span);
              }

              // Save from modal: reflect archive selections (hidden inputs) + device files badges
              saveBtn?.addEventListener('click', () => {
                // Archive -> hidden inputs
                hiddenHolder.innerHTML = '';
                const checked = paList.querySelectorAll('.pa_check:checked');
                clearBadgesOf('archive');
                if (checked.length > 0) addBadge('archive', 'أرشيف: ' + checked.length + ' عنصر/عناصر');

                checked.forEach(ch => {
                  const input = document.createElement('input');
                  input.type = 'hidden';
                  input.name = 'archive_problem_ids[]';
                  input.value = ch.value;
                  hiddenHolder.appendChild(input);
                });

                // Device files -> try to set real input's FileList to dtBuffer (if browser allows)
                try {
                  fileInput.files = dtBuffer.files;
                } catch (e) { }
                clearBadgesOf('device');
                if (dtBuffer.files && dtBuffer.files.length > 0) addBadge('device', 'ملفات: ' + dtBuffer.files.length);

                closeModal();
              });

              // Initialize UI from dtBuffer (nothing initially)
              renderFilesListFromBuffer();

            })();
          </script>


          <!-- Submit / Cancel -->
          <div style="margin-top:12px;display:flex;gap:8px;">
            <button class="btn primary" type="submit"><?= e(t('send')) ?></button>
            <a class="btn" href="../index.php?page=inbox"><?= e(t('cancel')) ?></a>
            <!-- <a class="btn" href="../index.php?page=help_compose" target="_blank" title="<?= e(t('help_compose_title')) ?>" style="background-color: #17a2b8; color: white;">
              <i class="fas fa-question-circle"></i> <?= e(t('help')) ?>
            </a> -->
          </div>
      </div>
      </form>
    </div> <!-- Close content-like -->
  </div> <!-- Close main-content -->

  <!-- Preview Toggle + Container (Outside of glassmorphic container) -->
  <div style="max-width: 1200px; margin: 0 auto; padding: 0 32px;">
    <label class="small" style="display:block;margin-top:20px;color:white;">
      <input type="checkbox" id="togglePreview" style="margin-right: 8px;">
      <span>أظهر المراسلة</span>
    </label>

    <div id="previewWrap" class="screen-preview" hidden>
      <div id="print-root"></div>
    </div>
  </div>
  </div> <!-- Close mail-shell -->

  <!-- ===========================================================
       Recipients Logic (chips/search/select) + Case mode behavior
       =========================================================== -->
  <script>
    /* ---------- Multi-recipient dropdown + search + chips + is_case ---------- */
    (function () {
      const $isCase = document.getElementById('is_case');

      const $search = document.getElementById('toSearch');
      const $select = document.getElementById('toSelect');
      const $chips = document.getElementById('toChips');
      const $hidden = document.getElementById('toHidden');
      const $form = document.getElementById('composeForm');

      const selected = new Map(); // id -> {id, fullname, email, pic}

      // get id from url param
      const urlParams = new URLSearchParams(window.location.search);
      const preselectId = urlParams.get('to');

      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'receiver_ids[]';
      input.value = preselectId || '';
      if (preselectId)
        $hidden.appendChild(input);

      const case_id = urlParams.get('case_id');
      if (case_id) {
        const input2 = document.createElement('input');
        input2.type = 'hidden';
        input2.name = 'case_id';
        input2.value = case_id;
        $form.appendChild(input2);
      }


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
        const parts = (name || '').trim().split(/\s+/).slice(0, 2);
        return parts.map(p => (p[0] || '').toUpperCase()).join('') || 'U';
      }

      // Sync hidden receiver_ids[] with chips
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

      // Create a chip for a selected user
      function addChip(user) {
        if (selected.has(user.id)) return;
        selected.set(user.id, user);
        const chip = document.createElement('span');
        chip.className = 'chip';
        const ava = user.pic ?
          `<img class="chip-ava" src="${user.pic}" alt="">` :
          `<span class="chip-ava">${initials(user.fullname)}</span>`;
        chip.innerHTML = `${ava} ${escapeHtml(user.fullname)} <small>(${escapeHtml(user.email)})</small> <button type="button" class="chip-x" aria-label="Remove">×</button>`;
        chip.querySelector('.chip-x').onclick = () => {
          selected.delete(user.id);
          const opt = [...$select.options].find(o => o.value === user.id);
          if (opt) opt.style.display = '';
          chip.remove();
          syncHidden();
        };
        $chips.appendChild(chip);
      }

      // Filter select options using search term
      $search.addEventListener('input', () => {
        const term = $search.value.trim().toLowerCase();
        $select.selectedIndex = 0;
        for (const opt of $select.options) {
          if (!opt.value) continue;
          const txt = opt.textContent.toLowerCase();
          const match = txt.includes(term);
          const taken = selected.has(opt.value);
          opt.style.display = (match && !taken) ? '' : 'none';
        }
        // Keep focus on search if desired
        // try { $select.focus(); } catch (e) {}
      });

      // Move from select to chips
      $select.addEventListener('change', () => {
        // if (isCaseEnabled()) return; // In case mode, recipients selection is disabled
        const id = $select.value;
        if (!id || selected.has(id)) return;
        const opt = $select.selectedOptions[0];
        const user = {
          id,
          fullname: opt.getAttribute('data-fullname') || opt.textContent,
          email: opt.getAttribute('data-email') || '',
          pic: opt.getAttribute('data-pic') || ''
        };
        addChip(user);
        syncHidden();
        opt.style.display = 'none';
        $select.selectedIndex = 0;
        $search.focus();
      });


      // Validation on submit: require recipients unless case mode
      $form.addEventListener('submit', (e) => {
        // if (!isCaseEnabled()) {
        //   if ($hidden.querySelectorAll('input[name="receiver_ids[]"]').length === 0) {
        //     e.preventDefault();
        //     $search.classList.add('shake');
        //     $search.focus();
        //     setTimeout(() => $search.classList.remove('shake'), 450);
        //   }
        // }
      });

      // Case mode: disable recipients UI and clear selections
      function isCaseEnabled() {
        const getUrlParam = (name) => {
          const params = new URLSearchParams(window.location.search);
          return params.get(name);
        };
        const urlCase = getUrlParam('case');

        if (urlCase === '1') return true;

        return !!($isCase && $isCase.checked);
      }

      function setRecipientsEnabled(enabled) {
        // $search.disabled = !enabled;
        // $select.disabled = !enabled;
        // $search.style.opacity = enabled ? '1' : '.6';
        // $select.style.opacity = enabled ? '1' : '.6';
      }

      function clearRecipients() {
        $chips.innerHTML = '';
        selected.clear();
        for (const opt of $select.options) {
          if (!opt.value) continue;
          opt.style.display = '';
        }
        syncHidden();
      }

      function applyIsCaseState() {
        const getUrlParam = (name) => {
          const params = new URLSearchParams(window.location.search);
          return params.get(name);
        };
        const has_to_id = !!getUrlParam('to');
        if (has_to_id) {
          clearRecipients();
          setRecipientsEnabled(false);
          $isCase.disabled = !!has_to_id;
        } else {
          setRecipientsEnabled(true);
        }
      }
      $isCase && $isCase.addEventListener('change', applyIsCaseState);
      applyIsCaseState();
    })();
  </script>

  <!-- ===========================================================
       Live Page Meter (approximate print pagination by line count)
       =========================================================== -->
  <script>
    /* ---------- Live Page Meter (visual lines like print) ---------- */
    const LINES_PER_PAGE = 20;
    const PRINT_FONT_FAMILY = "Calibri, Arial, sans-serif";
    const PRINT_FONT_SIZE_PX = 18;
    const PRINT_LINE_HEIGHT = "1.5";
    const PRINT_DIRECTION = () => (document.documentElement.getAttribute('dir') || 'ltr');
    const PRINT_CONTENT_WIDTH = "170mm";
    let probeDiv = null;

    const PAGES_LABEL = <?= json_encode(t('pages')) ?>;
    const PAGES_AR_FMT = <?= json_encode('عدد الصفحات: %d صفحة') ?>;

    // Hidden measurement node (reused)
    function ensureProbe() {
      if (probeDiv) return probeDiv;
      probeDiv = document.createElement('div');
      probeDiv.style.position = 'absolute';
      probeDiv.style.visibility = 'hidden';
      probeDiv.style.left = '-9999px';
      probeDiv.style.whiteSpace = 'pre-wrap';
      probeDiv.style.wordWrap = 'break-word';
      probeDiv.style.wordBreak = 'break-word';
      probeDiv.style.fontFamily = PRINT_FONT_FAMILY;
      probeDiv.style.fontSize = PRINT_FONT_SIZE_PX + 'px';
      probeDiv.style.lineHeight = PRINT_LINE_HEIGHT;
      probeDiv.style.width = PRINT_CONTENT_WIDTH;
      probeDiv.style.direction = PRINT_DIRECTION();
      document.body.appendChild(probeDiv);
      return probeDiv;
    }

    // Split text into "visual lines" based on layout metrics
    function splitIntoVisualLines(text) {
      const meas = ensureProbe();
      meas.style.direction = PRINT_DIRECTION();
      meas.textContent = '';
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
        if (ch === '\r') continue;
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
      meas.textContent = '';
      return lines;
    }

    // Debounced meter update
    let meterTimer = null;

    function updatePageMeter() {
      const ta = document.getElementById('body');
      const meter = document.getElementById('pageMeter');
      if (!ta || !meter) return;
      const text = ta.value || "";
      const lines = splitIntoVisualLines(text);
      const totalLines = lines.length || 0;
      const lastPageMax = Math.floor(LINES_PER_PAGE * 0.75);
      let pages = 0;
      if (totalLines > 0) {
        if (totalLines <= lastPageMax) {
          pages = 1;
        } else {
          const remaining = totalLines - lastPageMax;
          pages = 1 + Math.ceil(remaining / LINES_PER_PAGE);
        }
      }
      const isRTL = (document.documentElement.getAttribute('dir') || 'ltr') === 'rtl';
      meter.innerHTML = isRTL ? (PAGES_AR_FMT.replace('%d', pages)) : (PAGES_LABEL + ': ' + pages);
    }

    function scheduleMeterUpdate() {
      if (meterTimer) cancelAnimationFrame(meterTimer);
      meterTimer = requestAnimationFrame(updatePageMeter);
    }
    document.addEventListener('DOMContentLoaded', () => {
      const ta = document.getElementById('body');
      if (!ta) return;
      ta.addEventListener('input', scheduleMeterUpdate);
      ta.addEventListener('change', scheduleMeterUpdate);
      scheduleMeterUpdate();

    });
  </script>

  <!-- ===========================================================
       Print-style Preview Renderer (A4-like page chunks)
       =========================================================== -->
  <script>
    // Preview typography and width match the meter above
    const PREVIEW_FONT_FAMILY = "Calibri, Arial, sans-serif";
    const PREVIEW_FONT_SIZE_PX = 18;
    const PREVIEW_LINE_HEIGHT = "1.5";
    const PREVIEW_CONTENT_WIDTH = "170mm";

    // Chunk lines into pages with reduced capacity on the last page
    function chunkLinesPreview(lines, n) {
      const chunks = [];
      const lastPageMax = Math.floor(n * 0.75);
      for (let i = 0; i < lines.length; i += n) chunks.push(lines.slice(i, i + n).join('\n'));
      if (chunks.length > 0) {
        const lastIndex = chunks.length - 1;
        const lastLines = chunks[lastIndex].split('\n');
        if (lastLines.length > lastPageMax) {
          const keep = lastLines.slice(0, lastPageMax).join('\n');
          const overflow = lastLines.slice(lastPageMax).join('\n');
          chunks[lastIndex] = keep;
          if (overflow.trim()) chunks.push(overflow);
        }
      }
      return chunks;
    }

    // Visual-line splitter for preview (reuses probe if available)
    function splitIntoVisualLinesForPreview(text) {
      const meas = (typeof ensureProbe === 'function') ? ensureProbe() : null;
      if (!meas) return (text || '').split('\n');
      meas.style.direction = (document.documentElement.getAttribute('dir') || 'ltr');
      meas.style.fontFamily = PREVIEW_FONT_FAMILY;
      meas.style.fontSize = PREVIEW_FONT_SIZE_PX + 'px';
      meas.style.lineHeight = PREVIEW_LINE_HEIGHT;
      meas.style.width = PREVIEW_CONTENT_WIDTH;
      meas.textContent = '';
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
        if (ch === '\r') continue;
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
      meas.textContent = '';
      return lines;
    }

    // Render one or more pages into #print-root
    function renderPreviewPages(chunks, opts) {
      const root = document.getElementById('print-root');
      root.innerHTML = '';
      chunks.forEach((chunk, idx) => {
        const isFirst = (idx === 0);
        const isLast = (idx === chunks.length - 1);
        const page = document.createElement('div');
        page.className = 'print';

        // Header (logo + date and serial)
        const header = document.createElement('div');
        header.className = 'print-header';
        header.innerHTML = `
          <img src="https://alrannah.sa/manage/images/header.png" alt="">
          <p class="print-year">${opts.serialLine} ${opts.year}</p>
          <p class="print-month">${opts.month}</p>
          <p class="print-day">${opts.day}</p>
        `;
        page.appendChild(header);

        // First page extras: subject + recipient lines
        if (isFirst) {
          const subj = document.createElement('div');
          subj.className = 'print-subject';
          subj.innerHTML = `<h1>الموضوع/${opts.subject || ''}</h1>`;
          page.appendChild(subj);

          const to = document.createElement('p');
          to.className = 'print-to';
          to.textContent = `${opts.toNick || ''} ${opts.toJob || ''} **المرسل إليه**`.trim();
          page.appendChild(to);

          const to_ap = document.createElement('p');
          to_ap.className = 'print-to_appricate';
          to_ap.textContent = `${opts.toAppricate || ''}`;
          page.appendChild(to_ap);
        }

        // Body (flow text)
        const body = document.createElement('p');
        body.className = `print-content ${isFirst ? 'first' : ''}`;
        body.textContent = chunk || '';
        page.appendChild(body);

        // Last page footer area (sender block)
        if (isLast) {
          const sender = document.createElement('p');
          // get today date YYYY/MM/DD
          const _today = new Date().toLocaleDateString('en-uk', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
          }).replace(/\//g, '/');


          sender.className = 'print-sender';
          sender.innerHTML = `<span>${opts.ending || ''}</span><br><br>إدارة مطاعم و مطابخ الرنة المتميزة<br><br>${opts.fromJob || ''}<br><br><br><span>${opts.fromName || ''}</span>`;
          page.appendChild(sender);
          const signure = document.createElement('div');
          signure.className = 'print-signature';
          signure.innerHTML = `<img src="${opts.signure}" alt="" style="width:100%; height: 100%;" >`;
          page.appendChild(signure);
          const done_by = document.createElement('p');
          done_by.className = 'print-doneby';
          done_by.innerHTML = `حرر ${_today} ${opts.fromName || ''}`;
          page.appendChild(done_by);
        }

        // Footer (image)
        const footer = document.createElement('div');
        footer.className = 'print-footer';
        footer.innerHTML = `<img src="https://alrannah.sa/manage/images/footer.png" alt="">`;
        page.appendChild(footer);

        root.appendChild(page);

        // Spacing between pages
        if (!isLast) {
          const br = document.createElement('div');
          br.className = 'page-break';
          root.appendChild(br);
        }
      });
    }

    // Update preview from current inputs
    function updatePreview() {
      const wrap = document.getElementById('previewWrap');
      if (wrap.hidden) return;

      const bodyEl = document.getElementById('body');
      const subject = (document.querySelector('input[name="subject"]')?.value || '').trim();
      const toNick = (document.getElementById('to-nickname')?.value || '').trim();
      const toAppr = (document.getElementById('to-appricate')?.value || '').trim();
      const ending = (document.getElementById('ending')?.value || '').trim();

      // Recipient name from first chip (best-effort)
      let toName = '';
      const firstChip = document.querySelector('#toChips .chip');
      if (firstChip) {
        const txt = firstChip.textContent || '';
        toName = txt.split('(')[0].replace('×', '').trim();
      }
      const toJob = '';
      const fromJob = <?= json_encode($job_title ?? '', JSON_UNESCAPED_UNICODE) ?>;
      const fromName = <?= json_encode($u->fullname ?? '', JSON_UNESCAPED_UNICODE) ?>;

      const text = bodyEl?.value || '';
      const lines = splitIntoVisualLinesForPreview(text);
      const chunks = chunkLinesPreview(lines, LINES_PER_PAGE);

      const now = new Date();
      const year = now.getFullYear();
      const month = String(now.getMonth() + 1).padStart(2, '0');
      const day = String(now.getDate()).padStart(2, '0');
      const serialLine = 'MSG-XXXX-XXXX-XXXX';
      const signure = <?= json_encode($u->signure ?? '', JSON_UNESCAPED_UNICODE) ?> || 'https://alrannah.sa/manage/images/signure.png';

      renderPreviewPages(chunks, {
        serialLine,
        year,
        month,
        day,
        subject,
        toNick,
        toJob,
        toName,
        toAppricate: toAppr,
        ending,
        fromJob,
        fromName,
        signure
      });
    }

    // Preview toggle + live updates
    document.addEventListener('DOMContentLoaded', () => {
      const toggle = document.getElementById('togglePreview');
      const wrap = document.getElementById('previewWrap');
      const inputsToWatch = ['#body', 'input[name="subject"]', '#to-nickname', '#to-appricate', '#ending', '#from', '#toSelect', '#toSearch'];

      if (toggle) {
        toggle.addEventListener('change', () => {
          wrap.hidden = !toggle.checked;
          if (!wrap.hidden) updatePreview();
        });
      }
      inputsToWatch.forEach(sel => {
        const el = document.querySelector(sel);
        if (!el) return;
        el.addEventListener('input', () => updatePreview());
        el.addEventListener('change', () => updatePreview());
      });
    });
  </script>

  <!-- ===========================================================
       (Optional) AI Improve Button Handler (disabled by default)
       =========================================================== -->
  <script>

    // on back button with sure to prevent data loss


    (function () {
      const btn = document.getElementById('aiImprove');
      const body = document.getElementById('body');
      const subj = document.querySelector('input[name="subject"]');
      const csrf = document.querySelector('input[name="csrf"]');
      const nick = document.getElementById('to-nickname');
      const appr = document.getElementById('to-appricate');
      const statusEl = document.getElementById('aiStatus');

      // Fallback Arabic template if service fails
      const FALLBACK_TEXT =
        `السلام عليكم ورحمة الله وبركاته،

إشارةً إلى موضوعكم، نفيدكم بما يلي:

1- تم الاطلاع على الطلب ودراسته وفق الإجراءات المعمول بها.
2- جرى التحقق من البيانات وتوثيقها لدى الجهة المختصة.
3- سيتم اتخاذ ما يلزم من خطوات لاحقة وفق النظام واللوائح ذات العلاقة.

التفاصيل المالية (إن وُجدت):
- المبلغ المستحق: ———
- المبلغ المسدد: ———
- الرصيد المتبقي: ———

مبررات القرار:
- ضمان سلامة الإجراءات واستيفاء المتطلبات النظامية.
- تحقيق المصلحة العامة والمحافظة على الحقوق.

عليه نأمل منكم التكرم باتخاذ ما ترونه مناسبًا، وتقبلوا خالص التحية والتقدير.`;

      async function callAI() {
        btn.disabled = true;
        statusEl.textContent = '…تحسين المحتوى بالذكاء الاصطناعي';
        try {
          const res = await fetch('ai_improve.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify({
              csrf: csrf?.value || '',
              subject: (subj?.value || '').trim(),
              nickname: (nick?.value || '').trim(),
              appricate: (appr?.value || '').trim(),
              body: (body?.value || '').trim()
            })
          });
          if (!res.ok) throw new Error('HTTP ' + res.status);
          const data = await res.json();
          if (!data || !data.ok || !data.text) throw new Error('Bad response');
          body.value = data.text;
          body.dispatchEvent(new Event('input'));
          body.dispatchEvent(new Event('change'));
          statusEl.textContent = 'تم التحسين ✔︎';
        } catch (e) {
          body.value = FALLBACK_TEXT;
          body.dispatchEvent(new Event('input'));
          body.dispatchEvent(new Event('change'));
          statusEl.textContent = 'تم إدراج النص الافتراضي ✔︎';
        } finally {
          btn.disabled = false;
        }
      }

      // Button is optional and may be hidden in UI
      if (btn) btn.addEventListener('click', callAI);
    })();
  </script>

  <!-- Mobile Drawer Overlay -->
  <div class="drawer-overlay" onclick="closeDrawer()"></div>

  <!-- Mobile Navigation Drawer -->
  <div class="mobile-drawer">
    <div class="drawer-header">
      <div class="brand">
        <span><?= e(t('navigation', 'Navigation')) ?></span>
      </div>
      <button class="drawer-close" onclick="closeDrawer()">×</button>
    </div>

    <ul class="drawer-nav">
      <li class="drawer-nav-item">
        <a href="../index.php?page=dashboard" class="drawer-nav-link">
          <span class="drawer-nav-icon">🏠</span>
          <?= e(t('home', 'Dashboard')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=inbox" class="drawer-nav-link">
          <span class="drawer-nav-icon">📥</span>
          <?= e(t('inbox', 'Inbox')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=sent" class="drawer-nav-link">
          <span class="drawer-nav-icon">📤</span>
          <?= e(t('sent', 'Sent')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=cases" class="drawer-nav-link">
          <span class="drawer-nav-icon">📋</span>
          <?= e(t('cases', 'Cases')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?page=compose" class="drawer-nav-link active">
          <span class="drawer-nav-icon">✍️</span>
          <?= e(t('compose', 'Compose')) ?>
        </a>
      </li>
      <li class="drawer-nav-item">
        <a href="../index.php?action=logout" class="drawer-nav-link">
          <span class="drawer-nav-icon">🚪</span>
          <?= e(t('logout', 'Logout')) ?>
        </a>
      </li>
    </ul>
  </div>

  <!-- Mobile Drawer JavaScript -->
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

    // Additional form helper functions
    function addTab() {
      const textarea = document.getElementById('body');
      const pos = textarea.selectionStart;
      const val = textarea.value;
      textarea.value = val.slice(0, pos) + '     ' + val.slice(pos);
      textarea.selectionStart = textarea.selectionEnd = pos + 5;
      textarea.focus();
    }

    function addSignature() {
      const textarea = document.getElementById('body');
      const signature = '\n\nوتقبلوا خالص التحية والتقدير،\n\n' +
        '<?= e($u->fullname ?? $u->username) ?>\n' +
        '<?= e(getFullJobTitle($u->role ?? '')) ?>';
      textarea.value += signature;
      textarea.focus();
    }

    // File upload handling
    document.addEventListener('DOMContentLoaded', function () {
      const fileInput = document.getElementById('attachments');
      const uploadArea = document.querySelector('.file-upload-area');
      const attachmentsList = document.getElementById('attachmentsList');

      if (fileInput && uploadArea && attachmentsList) {
        // File input change handler
        fileInput.addEventListener('change', function () {
          updateAttachmentsList();
        });

        // Drag and drop handlers
        uploadArea.addEventListener('dragover', function (e) {
          e.preventDefault();
          uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', function (e) {
          e.preventDefault();
          uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', function (e) {
          e.preventDefault();
          uploadArea.classList.remove('dragover');

          const files = e.dataTransfer.files;
          fileInput.files = files;
          updateAttachmentsList();
        });

        function updateAttachmentsList() {
          attachmentsList.innerHTML = '';

          for (let i = 0; i < fileInput.files.length; i++) {
            const file = fileInput.files[i];
            const item = document.createElement('div');
            item.className = 'attachment-item';

            item.innerHTML = `
              <span class="attachment-name">${file.name}</span>
              <button type="button" class="attachment-remove" onclick="removeAttachment(${i})">×</button>
            `;

            attachmentsList.appendChild(item);
          }
        }
      }
    });

    function removeAttachment(index) {
      const fileInput = document.getElementById('attachments');
      const dt = new DataTransfer();

      for (let i = 0; i < fileInput.files.length; i++) {
        if (i !== index) {
          dt.items.add(fileInput.files[i]);
        }
      }

      fileInput.files = dt.files;
      fileInput.dispatchEvent(new Event('change'));
    }
  </script>

</body>

</html>