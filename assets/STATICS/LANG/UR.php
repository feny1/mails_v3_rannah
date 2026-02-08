<?php
// lang.php — Translations organized by region (keeps flat compatibility via array_merge)

// Common / Global labels
$COMMON = [
    'app_name' => 'انتظامی ڈاک',
    'al_rannah_sa' => 'الرنة',
    'welcome_fmt' => 'خوش آمدید، %s',
    'toggle_lang' => '🌐 বাংলা',
    'home' => 'گھر',
    'dashboard' => 'ڈیش بورڈ',
    'pages' => 'صفحات',
    'pages_fmt' => 'صفحوں کی تعداد: %d',
    'print' => 'پرنٹ',
    'serial_code' => 'مراسلاتی کوڈ',
    'msg_count_fmt' => '%s پیغامات',
    'total' => 'کل',
    'total_sent' => 'کل بھیجے گئے',
    'id' => 'شناختی نمبر',
    'classification' => 'درجہ بندی',
    'case' => 'انتظامی پیغام',
];

// Authentication / Login
$AUTH = [
    'login_title' => 'لاگ ان - انتظامی ڈاک',
    'signin_hint' => 'اپنے اکاؤنٹ میں لاگ ان کریں',
    'sign_in' => 'لاگ ان کریں',
    'need_access' => 'کیا آپ کو انتظامی ڈاک تک رسائی کی ضرورت ہے؟',
    'need_access_hint' => 'اپنا اکاؤنٹ بنانے کے لیے ایڈمن سے رابطہ کریں',
    'password' => 'پاس ورڈ',
    'signed_out' => 'کامیابی سے لاگ آؤٹ ہو گئے۔',
    'too_many_attempts' => 'بہت زیادہ کوششیں۔ کرپیا تھوڑی دیر بعد دوبارہ کوشش کریں۔',
    'too_many_attempts_note' => 'آپ حد سے زیادہ کوشش کر چکے ہیں۔ کرپیا تھوڑا انتظار کریں اور پھر کوشش کریں۔',
    'invalid_credentials' => 'غلط ای میل یا پاس ورڈ۔',
    'enter_user_pass' => 'ای میل اور پاس ورڈ درج کریں۔',
    'forgot_password' => 'پاس ورڈ بھول گئے؟',
];

// Profile / User
$PROFILE = [
    'profile' => 'پروفائل',
    'profile_hint_readonly' => 'یہ صفحہ صرف پڑھنے کے لیے ہے۔',
    'name' => 'نام',
    'email' => 'ای میل',
    'job_title' => 'عہدہ',
    'role' => 'کردار',
    'language' => 'زبان',
    'view' => 'دیکھیں',
    'back' => 'واپس',
    'nickname' => 'خطابی لقب',
];

// Mailbox / Messages (inbox, sent, compose)
$MAILBOX = [
    'inbox' => 'ان باکس',
    'outbox' => 'آؤٹ بکس',
    'sent' => 'بھیجے گئے',
    'compose' => 'پیغام لکھیں',
    'multi' => 'کثیر وصول کنندہ',
    'logout' => 'لاگ آؤٹ',
    'unread' => 'غیر پڑھی گئی',
    'read' => 'پڑھا گیا',
    'new' => 'نیا',
    'from' => 'جانب سے',
    'to' => 'کو',
    'from_label' => 'جانب سے',
    'dept' => 'محکمہ',
    'subject' => 'موضوع',
    'no_subject' => '(کوئی موضوع نہیں)',
    'files_q' => 'فائلز؟',
    'attachments' => 'منسلکات',
    'cc' => 'سی سی',
    'alias' => 'عرف',
    'message' => 'پیغام',
    'message_placeholder' => 'اپنا پیغام لکھیں…',
    'send' => 'بھیجیں',
    'cancel' => 'منسوخ کریں',
    'help' => 'مدد',
    'reply' => 'جواب',
    'replay' => 'جواب',
    'write_your_reply' => 'اپنا جواب لکھیں…',
    'reply_auto_attach_note' => 'اس جواب کے ساتھ اس پیغام کا لنک + اس کی اصل منسلکات (+ HTML پرنٹ اسنیپ شاٹ) خودکار طور پر منسلک ہو جائیں گی۔',
    'reply_auto_attach_hint' => 'اس جواب کے ساتھ اس پیغام کا لنک + اس کی اصل منسلکات (+ HTML پرنٹ اسنیپ شاٹ) خودکار طور پر منسلک ہو جائیں گی۔',
    'folders' => 'فولڈرز',
    'search_mail' => 'میل تلاش کریں',
    'filters' => 'فلٹرز',
    'recent' => 'حالیہ',
    'open_inbox' => 'ان باکس کھولیں',
    'open_sent' => 'بھیجے گئے کھولیں',
    'external_inbox' => 'بیرونی ان باکس',
    'external_outbox' => 'بیرونی آؤٹ بکس',
    'plain' => 'سادہ متن',
    'no_html' => 'HTML مواد موجود نہیں',
    'no_text' => 'سادہ متن موجود نہیں',
];

// UI / Pagination / Filters
$UI = [
    'fromDate' => 'سے',
    'toDate' => 'تک',
    'apply' => 'لاگو کریں',
    'reset' => 'ری سیٹ',
    'prev' => 'پچھلا',
    'next' => 'اگلا',
    'perPage' => 'فی صفحہ',
    'showing' => 'دکھا رہا ہے',
    'of' => 'میں سے',
    'idx' => 'نمبر',
    'type_to_filter' => 'فلٹر کرنے کے لیے ٹائپ کریں…',
    'selectUser' => 'صارف منتخب کریں…',
    'appricate' => 'کلمۂ احترام',
    'ending' => 'اختتامی کلمات',
    'date' => 'تاریخ',
];

// Cases / Administrative messages / Documents
$CASES = [
    'cases_title' => 'مراسلات إدارية',
    'cases_desc' => 'کیس فائلوں کی نظم و نسق اور جائزہ۔',
    'cases_btn' => 'مراسلات إدارية دیکھیں',
    'cases' => 'معاملہ',
    'changeStatus' => 'معاملے کی حالت',
    'change_status' => 'معاملے کی حالت',
    'status' => 'حالت',
    'status_opt_accepted' => 'مقبول',
    'status_opt_rejected' => 'مرفوض',
    'status_opt_pending' => 'قیدِ جائزہ',
    'accepted' => 'مقبول',
    'rejected' => 'مرفوض',
    'confirm_accept' => 'تصدیق: کیا آپ معاملہ "مقبول" کرنا چاہتے ہیں؟',
    'confirm_reject' => 'تصدیق: کیا آپ معاملہ "مرفوض" کرنا چاہتے ہیں؟',
    'processing' => 'عمل جاری ہے…',
    'status_updated' => 'حالت اپڈیٹ کر دی گئی',
    'status_update_failed' => 'حالت کی تازہ کاری ناکام رہی۔',
    'status_updated_to' => 'حالت اپڈیٹ کر دی گئی:',
];

// Theme / Appearance
$THEME = [
    'theme_switcher' => 'تھیم سوئچر',
    'choose_theme' => 'تھیم منتخب کریں:',
    'current_theme' => 'موجودہ تھیم',
    'switch_to_theme' => 'اس تھیم میں تبدیل کریں',
    'theme_dark_blue' => 'گہرا نیلا (پہلے سے طے شدہ)',
    'theme_dark_purple' => 'گہرا بنفشی',
    'theme_dark_green' => 'گہرا سبز',
    'theme_light' => 'ہلکا تھیم',
];

// Notes / CEO notes
$NOTES = [
    'note_updated' => 'نوٹ کامیابی سے اپ ڈیٹ ہو گیا۔',
    'note_update_failed' => 'نوٹ اپ ڈیٹ کرنے میں ناکام۔',
    'save_note' => 'نوٹ محفوظ کریں',
    'add_ceo_note' => 'سی ای او نوٹ شامل کریں',
    'edit_ceo_note' => 'سی ای او نوٹ میں ترمیم کریں',
    'ceo_note' => 'سی ای او نوٹ',
];

// Problem analysis / Documents
$DOCS = [
    'problem_analysis' => 'مسئلے کا تجزیہ',
    'violation_referral' => 'خلاف ورزی ریفرل',
    'report_problem' => 'مسئلے کی اطلاع دیں',
];

// Help / Tutorial
$HELP = [
    'help_compose_title' => 'پیغام لکھنے میں مدد',
    'help_compose_subtitle' => 'مؤثر اور صحیح انداز میں پیغام لکھنے کا مکمل گائیڈ',
    'quick_tips' => 'فوری ٹپس',
    'greeting_auto_added' => 'سلام "السلام علیکم ورحمۃ اللہ وبرکاتہ" خودکار طور پر شامل ہو جائے گا',
    'paragraph_spacing_tip' => 'ہر نئے پیراگراف سے پہلے 5 اسپیس ڈالیں',
    'be_clear_concise' => 'اپنے پیغام میں واضح اور مختصر ہوں',
    'greeting_section' => 'سلام اور تحیات',
    'greeting_explanation' => 'میل سسٹم ہر پیغام کی شروعات میں خودکار طور پر اسلامی سلام شامل کرتا ہے، لہذا آپ کو خود اسے لکھنے کی ضرورت نہیں۔',
    'dont_do' => 'یہ نہ کریں',
    'do_instead' => 'اس کے بجائے یہ کریں',
    'greeting_dont_example' => 'السلام علیکم ورحمۃ اللہ وبرکاتہ\n\nمیں آپ سے مدد مانگنا چاہتا ہوں...',
    'greeting_do_example' => 'میں آپ سے نئے پروجیکٹ میں مدد مانگنا چاہتا ہوں...',
    'important_note' => 'اہم نوٹ',
    'greeting_auto_note' => 'سلام پیغام بھیجنے پر خودکار طور پر ظاہر ہو جائے گا، لہذا اسے شامل کرنے کی فکر نہ کریں۔',
    'paragraph_formatting' => 'پیراگراف کی فارمیٹنگ',
    'paragraph_explanation' => 'آرام دہ پڑھنے اور خوبصورت فارمیٹنگ کے لیے، ہر نئے پیراگراف کی شروعات میں 5 اسپیس ڈالیں۔',
    'incorrect_format' => 'غلط فارمیٹ',
    'correct_format' => 'درست فارمیٹ',
    'paragraph_dont_example' => 'یہ پہلا پیراگراف ہے۔\nیہ دوسرا پیراگراف ہے۔\nیہ تیسرا پیراگراف ہے۔',
    'paragraph_do_example' => '     یہ پہلا پیراگراف ہے۔\n\n     یہ دوسرا پیراگراف ہے۔\n\n     یہ تیسرا پیراگراف ہے۔',
    'formatting_tip' => 'فارمیٹنگ کا ٹپ',
    'five_spaces_tip' => 'ہر نئے پیراگراف کی شروعات میں اسپیس بار کو 5 بار دبائیں۔',
    'message_structure' => 'پیغام کی ساخت',
    'structure_explanation' => 'ایک اچھی طرح سے فارمیٹ شدہ پیغام منظم پیراگرافوں اور صحیح اسپیسنگ پر مشتمل ہوتا ہے۔',
    'complete_example' => 'مکمل مثال',
    'structure_example' => '     امید ہے آپ خیریت اور اچھی صحت میں ہوں گے۔\n\n     میں آپ کو اس نئے پروجیکٹ کے بارے میں لکھ رہا ہوں جس پر ہم کام کر رہے ہیں، اور کچھ اہم نکات میں آپ سے مدد چاہتا ہوں۔\n\n     براہ کرم منسلکہ فائلوں کا جائزہ لیں اور جلد از جلد جواب دیں۔\n\n     آپ کے وقت اور تعاون کے لیے شکریہ۔',
    'best_practices' => 'بہترین طریقے',
    'practice_1' => 'واضح اور بیان کنندہ موضوع استعمال کریں',
    'practice_2' => 'شائستہ اور پیشہ ورانہ زبان میں لکھیں',
    'practice_3' => 'اپنے پیغام کو منطقی پیراگرافوں میں تقسیم کریں',
    'practice_4' => 'املا اور گرامر کی جانچ کریں',
    'practice_5' => 'ضروری فائلیں منسلک کریں اگر کوئی ہو',
    'quick_actions' => 'فوری کارروائیاں',
    'compose_message' => 'نیا پیغام لکھیں',
    'view_inbox' => 'ان باکس دیکھیں',
    'video_tutorial' => 'ویڈیو ٹیوٹوریل',
    'common_mistakes' => 'عام غلطیاں',
    'mistake_1' => 'دستی طور پر سلام لکھنا (خودکار شامل ہوتا ہے)',
    'mistake_2' => 'پیراگراف سے پہلے اسپیس نہ ڈالنا',
    'mistake_3' => 'غیر واضح موضوعات کا استعمال',
    'mistake_4' => 'بھیجنے سے پہلے پیغام کا جائزہ نہ لینا',
    'need_help' => 'مدد چاہیے؟',
    'support_text' => 'اگر آپ کے پاس دوسرے سوالات ہیں تو سپورٹ ٹیم سے رابطہ کرنے میں ہچکچاہٹ نہ کریں۔',
    'support_contact' => 'تکنیکی سپورٹ ٹیم آپ کی مدد کے لیے دستیاب ہے',
    'back_to_dashboard' => 'ڈیش بورڈ پر واپس',
    'mail_system' => 'میل سسٹم',
];

// Errors / Misc messages
$ERRORS = [
    'no_results' => 'کوئی پیغامات نہیں',
    'domain' => 'ڈومین',
    'try_again' => 'دوبارہ کوشش کریں۔',
    'error_try_again' => 'خرابی پیش آئی، دوبارہ کوشش کریں۔',
    'translation_failed' => 'ترجمہ ناکام رہا',
    'ai_translation' => 'AI ترجمہ',
    'show_translation' => 'ترجمہ دکھائیں',
    'show_original' => 'اصل دکھائیں',
    'translating' => 'ترجمہ ہو رہا ہے…',
    'translated' => 'ترجمہ ہو گیا',
];

// Merge all regions to preserve backward compatibility with flat keys
$_DICT['ur'] = array_merge(
    $COMMON,
    $AUTH,
    $PROFILE,
    $MAILBOX,
    $UI,
    $CASES,
    $THEME,
    $NOTES,
    $DOCS,
    $HELP,
    $ERRORS
);

