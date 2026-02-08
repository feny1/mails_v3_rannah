<?php
// pages/docs/problem_analysis.php

$token = bin2hex(random_bytes(10));
$u = current_user();

if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/logo.ico">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <title>نموذج إحالة مخالفة</title>
</head>

<body>
  <div class="container">
    <div class="topbar">
      <div><strong>نموذج إحالة مخالفة</strong></div>
      <nav>
        <a href="/">الرئيسية</a>
        <a href="../../index.php?page=inbox">الوارد</a>
        <a href="../../index.php?page=sent">الصادر</a>
        <a class="btn" href="../../index.php?action=logout">تسجيل الخروج</a>
        <a class="btn" href="<?= e(toggle_lang_url()) ?>"><?= e(t('toggle_lang')) ?></a>
      </nav>
    </div>

    <div class="card">
      <h1>نموذج إحالة مخالفة</h1>
      <div class="line"></div>
      <form method="post" action="functions/docs_send_violation_referral.php" enctype="multipart/form-data"
        id="problemForm">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <!-- بيانات عامة -->

        <label for="problem_title">المخالفة</label>
        <input class="input" id="problem_title" name="problem_title" placeholder="المخالفة" required>

        <label for="problem_brief">نبذة عن المخالفة</label>
        <textarea class="input" id="problem_brief" name="problem_brief" rows="4"
          placeholder="وصف موجز عن المخالفة وخلفيتها" required></textarea>

        <label for="problem_location">موقع المخالفة</label>
        <input class="input" id="problem_location" name="problem_location"
          placeholder="مثال: فرع الشوقية - منطقة التحضير" required>

        <!-- التأثيرات -->
        <label for="direct_impacts">التأثيرات المباشرة للمخالفة</label>
        <textarea class="input" id="direct_impacts" name="direct_impacts" rows="6"
          placeholder="أثر فوري على السلامة/الجودة/العمليات/التكلفة/العملاء"></textarea>

        <!-- مرفقات -->
        <label for="attachments">مرفقات داعمة (اختياري)</label>
        <input type="file" class="input" id="attachments" name="attachments[]" multiple>

        <div style="margin-top:12px;display:flex;gap:8px;align-items:center">
          <button class="btn primary" type="submit">حفظ وإرسال</button>
          <a class="btn" href="/">إلغاء</a>
        </div>
      </form>
    </div>
  </div>
</body>

</html>