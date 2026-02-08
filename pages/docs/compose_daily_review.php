<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// pages/docs/compose_daily_review.php

// ملاحظة: هذه الصفحة تُنشئ نموذج "الرقابة الصحية اليومية" وفق أقسام الاستمارة.
// عند الإرسال، تُرسل البيانات إلى ../docs_send_daily_review.php (غيّرها إن أردت)

$token = bin2hex(random_bytes(10));
$u = current_user();

if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

// تعريف أقسام الاستمارة وبنودها (يمكن تعديلها بسهولة لاحقًا)
$days = ['الاحد', 'الاثنين', 'الثلاثاء', 'الاربعاء', 'الخميس', 'الجمعة', 'السبت'];

$sections = [
  [
    'key' => 'cleanliness',
    'title' => 'النظافة العامة',
    'items' => [
      'الأرضيات نظيفة وخالية من بقايا الطعام أو الزيوت',
      'الجدران وأسقف مناطق التحضير نظيفة وخالية من العفن',
      'توفر أدوات التنظيف في مواقع مخصصة',
      'توفر الصابون والمناشف الورقية',
      'سلال النفايات مغطاة ونظيفة',
      'عدم وجود روائح كريهة في مناطق التحضير أو التقديم',
    ]
  ],
  [
    'key' => 'workers',
    'title' => 'العاملين',
    'items' => [
      'ارتداء زي العمل الكامل',
      'ارتداء غطاء الرأس',
      'ارتداء القفازات',
      'نظافة الملابس',
      'نظافة الأظافر وعدم وجود طلاء',
      'غسل اليدين بانتظام',
      'خلو العامل من الأعراض المرضية',
      'توفر الشهادة الصحية',
      'توفر رخصة ممارسة العمل',
      'تصرف سليم أثناء العمل',
      'عدم الأكل/التدخين داخل الموقع',
      'عدم استخدام الهاتف أثناء العمل',
      'عدم ارتداء مجوهرات أو إكسسوارات',
      'احترام إجراءات النظافة والسلامة',
    ]
  ],
  [
    'key' => 'storage',
    'title' => 'التخزين',
    'items' => [
      'المواد مخزنة على رفوف غير قابلة للصدأ',
      'عدم ملامسة الأغذية للأرض مباشرة',
      'عدم تخزين الأغذية مع المنظفات أو المبيدات',
      'التخزين حسب تواريخ الصلاحية (FIFO)',
      'درجة حرارة غرفة التخزين مناسبة',
      'التكديس منظم ولا يعيق التهوية',
      'التأكد من وجود تاريخ الصلاحية',
    ]
  ],
  [
    'key' => 'fridges',
    'title' => 'الثلاجات والديب فريزر',
    'items' => [
      'الثلاجات تعمل بكفاءة والإغلاق محكم',
      'وجود ترمومتر رقمي/زجاجي داخل كل وحدة تبريد',
      'درجات الحرارة حسب الاشتراطات',
      'لا توجد سوائل متسربة داخل الثلاجات',
      'عدم تكدس المنتجات داخل الثلاجات',
      'المواد مخزنة ومغطاة ومرقمة بتاريخ الفتح',
      'استخدام الأكياس الحرارية في التخزين',
    ]
  ],
  [
    'key' => 'food_groups',
    'title' => 'اللحوم والخضار والمخبوزات',
    'items' => [
      'اللحوم مختومة رسميًا وخالية من علامات التلف',
      'اللحوم مفصولة عن باقي المواد ومغطاة',
      'عدم إعادة تجميد اللحوم بعد ذوبانها',
      'الخضار طازجة ونظيفة وخالية من التلف',
      'تخزين الخضار في حاويات نظيفة ومغطاة',
      'عدم خلط الخضار النيئة مع اللحوم أو المطبوخ',
      'المخبوزات محفوظة في خزائن مغلقة ونظيفة',
      'لا توجد عجائن قديمة أو تالفة',
      'المواد الأولية للمخبوزات ضمن تاريخ الصلاحية',
      'هل الطعام من مصدر معتمد (مؤسسة مرخصة)؟',
      'هل الطعام في حالة سليمة ومصنّف بشكل صحيح؟',
      'وجود سلاسل الإمداد للمواد الخام بالفرع',
    ]
  ],
  [
    'key' => 'devices',
    'title' => 'الأجهزة والتهوية ومكافحة الآفات',
    'items' => [
      'المعدات (فرامات/خلاطات...) نظيفة ومعقمة',
      'لا توجد أجهزة صدئة أو متهالكة',
      'سخانات المياه تعمل وتصل لـ 60 درجة مئوية',
      'فلاتر الشفط نظيفة وتعمل',
      'وجود ستائر هوائية أو بلاستيكية على الأبواب',
      'وجود مصائد للحشرات تعمل بفعالية',
      'عدم وجود آثار حشرات/قوارض (أعشاش، فضلات...)',
      'النوافذ والأبواب مغلقة أو بها شبك معدني سليم',
      'وجود مقاييس حرارة للقياس العام',
      'التأكد من وجود الملصقات المطلوبة',
    ]
  ],
];
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title>نموذج الرقابة الصحية اليومية</title>
  <style>
  </style>
</head>

<body>
  <div class="container">
    <div class="topbar">
      <div><strong>نموذج الرقابة الصحية اليومية</strong></div>
      <nav>
        <a href="../../index.php?page=dashboard">الرئيسية</a>
        <a href="../../index.php?page=inbox">الوارد</a>
        <a href="../../index.php?page=sent">الصادر</a>
        <a class="btn" href="../../index.php?action=logout">تسجيل الخروج</a>
        <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
      </nav>
    </div>

    <div class="card">
      <form method="post" action="docs_send_daily_review.php" enctype="multipart/form-data" id="dailyForm">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <div class="grid">
          <label class="lbl">اسم المراقب</label>
          <input class="input" name="inspector_name" placeholder="مثال: عبد الله" required>

          <label class="lbl">الفرع</label>
          <input class="input" name="branch" placeholder="مثال: فرع الشوقية" required>

          <label class="lbl">التاريخ</label>
          <input class="input" type="date" name="review_date" value="<?= e(date('Y-m-d')) ?>" required>

          <label class="lbl">ملاحظات عامة</label>
          <input class="input" name="general_notes" placeholder="ملاحظات مختصرة (اختياري)">
        </div>

        <?php foreach ($sections as $secIndex => $sec): ?>
          <h3 class="sec-title"><?= e($sec['title']) ?></h3>
          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th style="min-width:280px">البند التفصيلي / ملاحظات</th>
                  <?php foreach ($days as $d): ?>
                    <th><?= e($d) ?></th>
                  <?php endforeach; ?>
                  <th>ملاحظات</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sec['items'] as $rowIndex => $label):
                  $rowKey = $sec['key'] . '_' . $rowIndex; ?>
                  <tr>
                    <td style="text-align:right"><?= e($label) ?></td>
                    <?php foreach ($days as $dIndex => $d): ?>
                      <td>
                        <input type="checkbox" name="chk[<?= e($sec['key']) ?>][<?= $rowIndex ?>][<?= $dIndex ?>]" value="1"
                          aria-label="<?= e($label . ' - ' . $d) ?>">
                      </td>
                    <?php endforeach; ?>
                    <td>
                      <input class="input" name="note[<?= e($sec['key']) ?>][<?= $rowIndex ?>]"
                        placeholder="ملاحظة (اختياري)">
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endforeach; ?>

        <div style="margin-top:12px;display:flex;gap:8px;align-items:center">
          <button class="btn primary" type="submit">حفظ وإرسال</button>
          <button class="btn" type="button" id="btnPreview">معاينة الطباعة</button>
          <span class="small">سيتم توليد نسخة منسقة للطباعة برأس وتذييل.</span>
        </div>
      </form>

      <label class="small" style="display:block;margin-top:10px;">
        <input type="checkbox" id="togglePreview"> أظهر المعاينة
      </label>
      <div id="previewWrap" class="screen-preview" hidden>
        <div id="print-root"></div>
      </div>
    </div>
  </div>

  <script>
    // جمع القيم من النموذج في كائن منسّق للطباعة
    function collectFormData() {
      const form = document.getElementById('dailyForm');
      const fd = new FormData(form);
      const data = {
        inspector: fd.get('inspector_name') || '',
        branch: fd.get('branch') || '',
        date: fd.get('review_date') || '',
        notes: fd.get('general_notes') || '',
        chk: {},
        note: {}
      };
      // مصفوفات PHP المتعددة تُجمع تلقائياً عند الإرسال الحقيقي.
      // هنا نقرأ من DOM مباشرة لعرض المعاينة فقط.
      const tableSections = document.querySelectorAll('table.table');
      tableSections.forEach((tbl, si) => {
        const secKey = <?= json_encode(array_column($sections, 'key')) ?>[si];
        data.chk[secKey] = [];
        data.note[secKey] = [];
        const rows = tbl.querySelectorAll('tbody tr');
        rows.forEach((tr, ri) => {
          const tds = tr.querySelectorAll('td');
          const row = [];
          for (let i = 1; i <= 7; i++) { // 7 أعمدة أيام
            const inp = tds[i]?.querySelector('input[type="checkbox"]');
            row.push(inp && inp.checked ? 1 : 0);
          }
          data.chk[secKey].push(row);
          const noteInput = tds[8]?.querySelector('input');
          data.note[secKey].push(noteInput ? (noteInput.value || '') : '');
        });
      });
      return data;
    }

    function renderPreview(data) {
      const root = document.getElementById('print-root');
      root.innerHTML = '';

      // صفحة واحدة طويلة كافية لغالب الحالات. إن رغبت بالتجزئة لاحقًا يمكن تقطيع الأقسام.
      const page = document.createElement('div');
      page.className = 'print';

      // Header
      const header = document.createElement('div');
      header.className = 'print-header';
      header.innerHTML = '<img src="https://alrannah.sa/manage/images/header.png" alt="">';
      page.appendChild(header);

      // Meta (تاريخ/سيريال)
      const meta = document.createElement('div');
      meta.className = 'print-hdr-meta';
      const d = new Date(data.date || Date.now());
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const dd = String(d.getDate()).padStart(2, '0');
      meta.innerHTML = `<div><span class="badge">MSG-DR-${Date.now().toString().slice(-6)}</span></div>
                      <div>التاريخ: ${y}-${m}-${dd}</div>`;
      page.appendChild(meta);

      // Header info grid
      const info = document.createElement('div');
      info.className = 'grid';
      info.innerHTML = `
      <div class="lbl">اسم المراقب</div><div>${escapeHtml(data.inspector)}</div>
      <div class="lbl">الفرع</div><div>${escapeHtml(data.branch)}</div>
      <div class="lbl">ملاحظات عامة</div><div>${escapeHtml(data.notes)}</div>
    `;
      page.appendChild(info);

      // لكل قسم: جدول مُصغّر للعرض
      const days = <?= json_encode($days, JSON_UNESCAPED_UNICODE) ?>;
      const sections = <?= json_encode(array_map(fn($s) => ['key' => $s['key'], 'title' => $s['title'], 'items' => $s['items']], $sections), JSON_UNESCAPED_UNICODE) ?>;

      sections.forEach((sec) => {
        const secTitle = document.createElement('h4');
        secTitle.style.margin = '10mm 15mm 2mm';
        secTitle.textContent = sec.title;
        page.appendChild(secTitle);

        const tbl = document.createElement('table');
        tbl.className = 'preview-table';
        const thead = document.createElement('thead');
        thead.innerHTML = `<tr>
          <th style="min-width:70mm;text-align:right">البند</th>
          ${days.map(d => `<th>${d}</th>`).join('')}
          <th>ملاحظات</th>
        </tr>`;
        tbl.appendChild(thead);

        const tbody = document.createElement('tbody');
        const rows = data.chk[sec.key] || [];
        const lbls = sec.items || [];
        rows.forEach((row, i) => {
          const tr = document.createElement('tr');
          const first = document.createElement('td');
          first.style.textAlign = 'right';
          first.textContent = (lbls[i] || '—');
          tr.appendChild(first);
          for (let d = 0; d < 7; d++) {
            const td = document.createElement('td');
            td.textContent = row[d] ? '✓' : '';
            tr.appendChild(td);
          }
          const noteTd = document.createElement('td');
          noteTd.textContent = (data.note[sec.key] && data.note[sec.key][i]) ? data.note[sec.key][i] : '';
          tr.appendChild(noteTd);
          tbody.appendChild(tr);
        });
        tbl.appendChild(tbody);
        page.appendChild(tbl);
      });

      // Footer: تواقيع
      const signs = document.createElement('div');
      signs.className = 'signs';
      signs.innerHTML = `
      <div>توقيع المراقب: ____________________</div>
      <div>اعتماد المدير: ____________________</div>
    `;
      page.appendChild(signs);

      // Footer image
      const footer = document.createElement('div');
      footer.className = 'print-footer';
      footer.innerHTML = '<img src="https://alrannah.sa/manage/images/footer.png" alt="">';
      page.appendChild(footer);

      root.appendChild(page);
    }

    function escapeHtml(s) {
      return String(s || '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', '\'': '&#39;' }[m]));
    }

    document.addEventListener('DOMContentLoaded', () => {
      const toggle = document.getElementById('togglePreview');
      const wrap = document.getElementById('previewWrap');
      const btn = document.getElementById('btnPreview');

      function update() { renderPreview(collectFormData()); }

      if (toggle) {
        toggle.addEventListener('change', () => {
          wrap.hidden = !toggle.checked;
          if (!wrap.hidden) update();
        });
      }

      if (btn) btn.addEventListener('click', () => {
        wrap.hidden = false;
        toggle && (toggle.checked = true);
        update();
        // يمكن لاحقًا إضافة زر للطباعة: window.print();
      });

      // تحديث تلقائي عند تغيير أي حقل لعرض معاينة حية
      document.getElementById('dailyForm').addEventListener('input', () => {
        if (!wrap.hidden) update();
      });
    });
  </script>
</body>

</html>