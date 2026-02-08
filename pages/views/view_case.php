<?php
// view_case.php

use MODELS\USER;

$u = current_user();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0)
  redirect('../../index.php?page=inbox&error=Invalid+message+ID');

// لائحة المستخدمين للاختيار (مستقبل الإحالة)
$users = list_users(); // id, fullname, email, username, pic?, role?

// تحميل المراسلة إدارية (is_case=1 فقط)
$stmt = $conn->prepare("
  SELECT m.*,
         us.fullname AS sender_name, us.role AS sender_role, us.pic AS sender_pic,
         ur.fullname AS receiver_name, ur.role AS receiver_role
  FROM messages m
  JOIN users us ON us.id = m.sender_id
  LEFT JOIN users ur ON ur.id = m.receiver_id
  WHERE m.id = ? AND m.is_case = 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$msg = $stmt->get_result()->fetch_assoc();
$receivers_case = json_decode($msg['receivers_case'] ?? '[]', true);
$stmt->close();

if (!$msg)
  redirect('../../index.php?page=inbox&error=Message+not+found');

// السماح بالعرض: المرسل/المستقبل/أو SEC/CEO/CTO
$partOfConversation = ($msg['sender_id'] == $u['id'] || $msg['receiver_id'] == $u['id']);
if (!$partOfConversation && !in_array($u['role'], ['SEC', 'CEO', 'CTO'])) {
  redirect('../../index.php?page=inbox&error=You+do+not+have+permission+to+view+this+message');
}

// لو المستقبل فتحها، علّمها مقروء
if ($msg['receiver_id'] == $u['id'] && (int) $msg['is_read'] === 0) {
  $upd = $conn->prepare("UPDATE messages SET is_read=1 WHERE id=?");
  $upd->bind_param('i', $id);
  $upd->execute();
  $upd->close();
}

// الصلاحيات: فقط SEC/CEO/CTO يقدروا يغيّروا المستقبل ويضغطوا إحالة
$can_route = in_array($u['role'], ['SEC', 'CEO', 'CTO']) && ((int) ($msg['approved_by_transactions_officer'] ?? 0) !== 1);
$is_routed = ((int) ($msg['approved_by_transactions_officer'] ?? 0) === 1);
$approved_at = $msg['approved_at'] ?? null;
$status_text = $msg['status'] ?? 'قيد المراجعة';

if ($msg['approved_by_transactions_officer'] == 1) {
  header('location: ../../index.php?page=view&id=' . (int) $msg['id']);
}


?>
<!doctype html>
<html lang="ar">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <link rel="shortcut icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title><?= htmlspecialchars('المراسلة إدارية #' . $msg['id'], ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    .line {
      border-bottom: 1px solid #e5e7eb;
      margin: .8rem 0;
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="topbar">
      <div><strong>المراسلة إدارية</strong></div>
      <nav>
        <a href="../../index.php?page=dashboard">الرئيسية</a>
        <a href="../../index.php?page=inbox">الوارد</a>
        <a href="../../index.php?page=sent">الصادر</a>
        <a class="btn" href="../../index.php?action=logout">تسجيل الخروج</a>
        <button class="btn" type="button" onclick="window.print()">🖨 طباعة</button>
      </nav>
    </div>

    <div class="card">
      <h2 dir="<?= detect_dir($msg['subject']) ?>"><?= htmlspecialchars($msg['subject'], ENT_QUOTES, 'UTF-8') ?></h2>

      <p class="smallmuted" style="display:flex; gap:.8rem; flex-wrap:wrap;">
        <span>من: <b><?= htmlspecialchars($msg['sender_name'], ENT_QUOTES, 'UTF-8') ?></b></span>
        <span>إلى: <b><?= htmlspecialchars($msg['receiver_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></b></span>
        <span>التاريخ: <?= htmlspecialchars($msg['created_at'], ENT_QUOTES, 'UTF-8') ?></span>
        <span>حالة المراسلة إدارية: <span
            class="badge"><?= htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8') ?></span></span>
      </p>

      <div class="line"></div>

      <div style="white-space:pre-wrap;line-height:1.7;word-wrap:break-word;" dir="<?= detect_dir($msg['body']) ?>">
        <?= htmlspecialchars($msg['body'], ENT_QUOTES, 'UTF-8') ?>
      </div>

      <?php
      // تحميل المرفقات
      $att_stmt = $conn->prepare("SELECT * FROM message_attachments WHERE message_id=?");
      $att_stmt->bind_param('i', $id);
      $att_stmt->execute();
      $attachments = $att_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $att_stmt->close();
      ?>
      <?php if ($attachments): ?>
        <div class="line"></div>
        <h3>المرفقات</h3>
        <ul style="list-style:none;padding:0;margin:0;display:grid;gap:.4rem;">
          <?php foreach ($attachments as $att): ?>
            <li>📎 <a href="<?= UPLOADS_BASE_URL . '/' . $att['filepath'] ?>"
                target="_blank"><?= htmlspecialchars($att['filename'], ENT_QUOTES, 'UTF-8') ?></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($can_route): ?>
        <div class="line"></div>
        <h3>إحالة المراسلة إدارية</h3>
        <p class="smallmuted">
          اختر شخصًا أو أكثر لاستلام المراسلة إدارية. عند الضغط على <b>إحالة</b> سيتم اعتماد الإحالة وتسجيل تاريخها. لا
          يمكن تعديل الإحالة بعد الاعتماد.
        </p>

        <style>
          /* same chips style as compose */
          .chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px
          }

          .chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f3f4f6;
            color: #111827;
            border-radius: 16px;
            padding: 6px 10px;
            font-size: 13px;
            border: 1px solid #e5e7eb
          }

          .chip-ava {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #e5e7eb;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: #374151;
            user-select: none;
            object-fit: cover
          }

          .chip-x {
            border: 0;
            background: transparent;
            cursor: pointer;
            padding: 0 4px;
            font-weight: 700
          }

          .to-wrap {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px
          }

          @keyframes shake {

            10%,
            90% {
              transform: translateX(-1px)
            }

            20%,
            80% {
              transform: translateX(2px)
            }

            30%,
            50%,
            70% {
              transform: translateX(-4px)
            }

            40%,
            60% {
              transform: translateX(4px)
            }
          }

          .shake {
            animation: shake .4s both
          }
        </style>

        <?php
        // المستقبِل الحالي فقط كافتراضي
        $preselected_ids = $receivers_case;
        ?>

        <div class="row">
          <div class="field" style="min-width:320px;">
            <label for="routeSearch">المستقبلون</label>
            <div class="to-wrap">
              <!-- شريط البحث -->
              <input type="text" id="routeSearch" class="input" placeholder="اكتب للبحث…" autocomplete="off"
                autocapitalize="none" autocorrect="off" />

              <!-- قائمة المستخدمين (للاختيار الفردي وإضافتهم كشرائح) -->
              <select id="routeSelect" class="input">
                <option value="" disabled selected>اختر مستخدم…</option>
                <?php foreach ($users as $uu):
                  if ((int) $uu['id'] === (int) $u['id'])
                    continue;
                  // if (in_array((int)$uu['id'], $preselected_ids, true)) continue;
                  ?>
                  <option style="background-color: #111827;" value="<?= (int) $uu['id'] ?>"
                    data-email="<?= e($uu['email'] ?? '') ?>" data-fullname="<?= e($uu['fullname']) ?>"
                    data-pic="<?= e($uu['pic'] ?? '') ?>">
                    <?= e($uu['fullname']) ?> (<?= e($uu['email'] ?? '') ?>)
                  </option>
                <?php endforeach; ?>
              </select>

              <!-- الشرائح + حقول خفية -->
              <div class="chips" id="routeChips"></div>
              <div id="routeHidden"></div>

              <small class="smallmuted">أضف أكثر من مستلم عبر القائمة أعلاه. يمكنك إزالة أي مستلم من الشرائح.</small>
            </div>
          </div>

          <div class="field" style="min-width:auto;">
            <label>&nbsp;</label>
            <button id="routeBtn" class="btn primary" type="button" <?= $is_routed ? 'disabled' : '' ?>>إحالة</button>
          </div>

          <div class="field" style="min-width:auto;">
            <label>&nbsp;</label>
            <span id="routeState" class="smallmuted">
              حالة الإحالة:
              <?php if ($is_routed): ?>
                <b class="ok">✅ مُحال</b>
                <?php if ($approved_at): ?> · <small>(<?= e($approved_at) ?>)</small><?php endif; ?>
              <?php else: ?>
                <b class="warn">🕘 لم تُحال</b>
              <?php endif; ?>
            </span>
          </div>
        </div>

        <script>
          (function () {
            const $search = document.getElementById('routeSearch');
            const $select = document.getElementById('routeSelect');
            const $chips = document.getElementById('routeChips');
            const $hidden = document.getElementById('routeHidden');
            const $btn = document.getElementById('routeBtn');
            const $state = document.getElementById('routeState');

            const selected = new Map(); // id -> {id, fullname, email, pic}

            function escapeHtml(s) {
              return String(s).replace(/[&<>\"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
              }[m]));
            }

            function initials(name) {
              const p = (name || '').trim().split(/\s+/).slice(0, 2);
              return p.map(x => (x[0] || '').toUpperCase()).join('') || 'U';
            }

            function syncHidden() {
              $hidden.innerHTML = '';
              for (const [id] of selected) {
                const i = document.createElement('input');
                i.type = 'hidden';
                i.name = 'receiver_ids[]';
                i.value = id;
                $hidden.appendChild(i);
              }
            }

            function optionToUser(opt) {
              return {
                id: opt.value,
                fullname: opt.getAttribute('data-fullname') || opt.textContent,
                email: opt.getAttribute('data-email') || '',
                pic: opt.getAttribute('data-pic') || ''
              };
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
              // convert php $receivers_case to chips
              <?php if (!empty($receivers_case)): ?>
                <?php foreach ($receivers_case as $r):
                  $receiver = USER::getById($r); ?>
                  console.log(<?= json_encode($receivers_case) ?>);
                <?php endforeach; ?>
              <?php endif; ?>
              $chips.appendChild(chip);
              syncHidden();
            }

            // فلترة القائمة حسب البحث + إخفاء المختارين
            $search && $search.addEventListener('input', () => {
              const term = ($search.value || '').trim().toLowerCase();
              $select.selectedIndex = 0;
              for (const opt of $select.options) {
                if (!opt.value) continue;
                const txt = (opt.textContent || '').toLowerCase();
                const match = txt.includes(term);
                const taken = selected.has(opt.value);
                opt.style.display = (match && !taken) ? '' : 'none';
              }
              try {
                $select.focus();
              } catch (e) { }
            });

            // عند اختيار عنصر من القائمة
            $select && $select.addEventListener('change', () => {
              const id = $select.value;
              if (!id) return;
              const opt = $select.selectedOptions[0];
              const user = optionToUser(opt);
              addChip(user);
              opt.style.display = 'none';
              $select.selectedIndex = 0;
              $search && $search.focus();
            });

            // after load 
            // document.addEventListener('DOMContentLoaded', () => {
            //   let id = 0;
            //   let user = null;
            //   let opt = null;
            //   <?php if (!empty($receivers_case)): ?>
              //     <?php foreach ($receivers_case as $r):
                $receiver = USER::getById($r); ?>
                //       id = <?= json_encode($receiver->id) ?>;
                //       $select.value;
                //       if (!id) return;
                //       user = {
                //         id: id,
                //         fullname: <?= json_encode($receiver->fullname) ?>,
                //         email: <?= json_encode($receiver->email ?? '') ?>,
                //         pic: <?= json_encode($receiver->pic ?? '') ?>
                //       };
                //       opt = [...$select.options].find(o => o.value == String(id));
                //       if (opt) opt.style.display = 'none';
                //       optionToUser(opt);
                //       addChip(user);
                //       $select.selectedIndex = 0;
                //       $search && $search.focus();
                //     <?php endforeach; ?>
              //   <?php endif; ?>

            // });

            // تهيئة المختارين افتراضيًا (المستقبِل الحالي)
            <?php if (!empty($preselected_ids)): ?>
                (function seed() {
                  const ids = <?= json_encode($preselected_ids) ?>;
                  for (const id of ids) {
                    const opt = [...$select.options].find(o => o.value == String(id));
                    if (opt) {
                      addChip(optionToUser(opt));
                      opt.style.display = 'none';
                    }
                  }
                  syncHidden();
                })();
            <?php endif; ?>

            function setBusy(b) {
              if ($btn) $btn.disabled = b || <?= $is_routed ? 'true' : 'false' ?>;
              if ($search) $search.disabled = b || <?= $is_routed ? 'true' : 'false' ?>;
              if ($select) $select.disabled = b || <?= $is_routed ? 'true' : 'false' ?>;
            }

            $btn && $btn.addEventListener('click', () => {
              const ids = [...$hidden.querySelectorAll('input[name="receiver_ids[]"]')].map(i => i.value);
              if (!ids.length) {
                $search.classList.add('shake');
                $search.focus();
                setTimeout(() => $search.classList.remove('shake'), 450);
                return;
              }
              if (!confirm('تأكيد إحالة المراسلة إدارية للمستقبلين المحددين واعتماد الإحالة؟ لا يمكن التراجع.')) return;

              setBusy(true);
              const body = new URLSearchParams({
                csrf: '<?= e(csrf_token()) ?>',
                msg_id: '<?= (int) $msg['id'] ?>'
              });
              ids.forEach(id => body.append('receiver_ids[]', id));

              fetch('/functions/route_case.php', {
                method: 'POST',
                headers: {
                  'Content-Type': 'application/x-www-form-urlencoded'
                },
                body
              })
                .then(async res => {
                  let data = null;
                  try {
                    data = await res.json();
                  } catch (_) { }
                  if (!res.ok || !data || !data.success) throw new Error((data && data.error) || 'فشل إحالة المراسلة إدارية.');
                  return data;
                })
                .then(data => {
                  const names = (data.routed_names && data.routed_names.length) ? ' — ' + data.routed_names.join('، ') : '';
                  $state.innerHTML = 'حالة الإحالة: <b class="ok">✅ مُحال</b>' +
                    (data.approved_at ? ' · <small>(' + data.approved_at + ')</small>' : '') + names;

                  // تعطيل بعد الاعتماد
                  $btn.disabled = true;
                  $search.disabled = true;
                  $select.disabled = true;

                  // (اختياري) الانتقال لأول نسخة جديدة
                  // if (data.new_message_ids && data.new_message_ids.length) location.href = 'view_case.php?id=' + encodeURIComponent(data.new_message_ids[0]);
                })
                .catch(err => alert(err.message || 'خطأ غير متوقع.'))
                .finally(() => setBusy(false));
            });
          })();
        </script>
      <?php endif; ?>



      <div class="line"></div>


    </div>
  </div>
</body>

</html>