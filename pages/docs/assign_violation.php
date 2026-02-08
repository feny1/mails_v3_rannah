<?php
// pages/docs/assign_violation.php

use MODELS\BRANCH;

$token = bin2hex(random_bytes(10));
$u = current_user();

if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

// Fetch branches (assume getBranches() is available globally)
$branches = BRANCH::getAllBranches();
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title>نموذج تسجيل مخالفة</title>
</head>

<body>
  <div class="container">
    <div class="topbar">
      <div><strong>نموذج تسجيل مخالفة</strong></div>
      <nav>
        <a href="/">الرئيسية</a>
        <a href="../../index.php?page=inbox">الوارد</a>
        <a href="../../index.php?page=sent">الصادر</a>
        <a class="btn" href="../../index.php?action=logout">تسجيل الخروج</a>
        <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
      </nav>
    </div>

    <div class="card">
      <h1>نموذج تسجيل مخالفة من ( )</h1>
      <div class="line"></div>

      <!-- رأس النموذج - بيانات أساسية -->
      <div class="violation-head">
        <div class="violation-row">
          <div class="violation-cell">
            رقم المخالفة :-
            <input type="text" name="form_no" form="violationForm" class="input">
          </div>
          <div class="violation-cell">
            رقم الفرع:-
            <select name="branch_no" form="violationForm" class="input">
              <option style="background-color: #002246ff;" value="">اختر الفرع</option>
              <?php foreach ($branches as $branch): ?>
                <option style="background-color: #002246ff;" value="<?= e($branch->branch_no) ?>"><?= e($branch->name) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="violation-cell">
            مديرالفرع:-
            <input type="text" name="branch_manager" form="violationForm" class="input">
          </div>
        </div>
        <div class="violation-row">
          <div class="violation-cell">
            تاريخ المخالفة:-
            <input type="date" name="violation_date" form="violationForm" class="input">
          </div>
          <div class="violation-cell">
            الزمن:-
            <input type="time" name="violation_time" form="violationForm" class="input">
          </div>
          <div class="violation-cell">
            نوع المخالفة:-
            <label>
              <input type="radio" name="violation_type" value="شفهي" form="violationForm"> شفهي
            </label>
            <label>
              <input type="radio" name="violation_type" value="خطي" form="violationForm"> خطي
            </label>
          </div>
        </div>
      </div>

      <form method="post" action="functions/docs_send_violation.php" enctype="multipart/form-data" id="violationForm">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <label for="violation_content">محتوى المخالفة</label>
        <textarea class="input" id="violation_content" name="violation_content" rows="6" required></textarea>

        <label for="violator">المتسبب</label>
        <input class="input" id="violator" name="violator" required>

        <label for="violation_resolution">إجراء حل المخالفة</label>
        <textarea class="input" id="violation_resolution" name="violation_resolution" rows="4"></textarea>

        <label for="results">النتائج</label>
        <textarea class="input" id="results" name="results" rows="6" required></textarea>

        <label for="objection">الإعتراض</label>
        <textarea class="input" id="objection" name="objection" rows="6"></textarea>

        <label for="attachments">مرفقات داعمة (اختياري)</label>
        <input type="file" class="input" id="attachments" name="attachments[]" multiple>

        <div class="form-actions">
          <button class="btn primary" type="submit">حفظ وإرسال</button>
          <a class="btn" href="/">إلغاء</a>
        </div>
      </form>
    </div>
  </div>
</body>

</html>