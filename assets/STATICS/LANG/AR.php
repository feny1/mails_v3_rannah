<?php
// lang.php — Translations organized by region (keeps flat compatibility via array_merge)

// Common / Global labels
$COMMON = [
    'app_name' => 'البريد الإداري',
    'al_rannah_sa' => 'البريد الإداري',
    'welcome_fmt' => 'مرحباً، %s',
    'toggle_lang' => 'English',
    'home' => 'الرئيسية',
    'dashboard' => 'لوحة التحكم',
    'pages' => 'الصفحات',
    'pages_fmt' => 'عدد الصفحات: %d صفحة',
    'print' => 'طباعة',
    'serial_code' => 'رمز المراسلة',
    'msg_count_fmt' => '%s رسائل',
    'total' => 'الإجمالي',
    'total_sent' => 'إجمالي الصادر',
    'id' => 'رقم التعريف',
    'yes' => 'نعم',
    'no' => 'لا',
    'of' => 'من',
    'pages' => 'الصفحات',
    'classification' => 'التصنيف',
    'documents' => 'المستندات',
    'search' => 'بحث',
    'user' => 'المستخدم',
    'date_from' => 'من تاريخ',
    'date_to' => 'إلى تاريخ',
    'case' => 'مراسلة إدارية',
];

// Authentication / Login
$AUTH = [
    'login_title' => 'تسجيل الدخول - البريد الإداري',
    'signin_hint' => 'تسجيل الدخول إلى حسابك',
    'sign_in' => 'تسجيل الدخول',
    'need_access' => 'هل تحتاج إلى الوصول إلى البريد الإداري؟',
    'need_access_hint' => 'اطلب من المدير إنشاء حسابك',
    'password' => 'كلمة المرور',
    'signed_out' => 'تم تسجيل الخروج بنجاح.',
    'too_many_attempts' => 'محاولات كثيرة جداً. يرجى المحاولة مرة أخرى بعد قليل.',
    'too_many_attempts_note' => 'لقد وصلت للحد الأقصى. يرجى الانتظار قليلاً والمحاولة مرة أخرى.',
    'invalid_credentials' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
    'enter_user_pass' => 'أدخل البريد الإلكتروني وكلمة المرور.',
    'forgot_password' => 'نسيت كلمة المرور؟',
];

// Profile / User
$PROFILE = [
    'profile' => 'الملف الشخصي',
    'profile_hint_readonly' => 'هذه الصفحة للقراءة فقط.',
    'name' => 'الاسم',
    'email' => 'البريد الإلكتروني',
    'job_title' => 'المسمى الوظيفي',
    'role' => 'الدور',
    'language' => 'اللغة',
    'view' => 'عرض',
    'back' => 'رجوع',
    'nickname' => 'لقب المرسل إليه',
];

// Mailbox / Messages (inbox, sent, compose)
$MAILBOX = [
    'inbox' => 'الوارد',
    'outbox' => 'الصادر',
    'sent' => 'الصادر',
    'compose' => 'إنشاء رسالة',
    'multi' => 'مراسلة جماعية',
    'logout' => 'تسجيل الخروج',
    'unread' => 'غير مقروء',
    'read' => 'مقروء',
    'new' => 'جديد',
    'from' => 'من',
    'to' => 'إلى',
    'from_label' => 'من',
    'dept' => 'القسم',
    'subject' => 'الموضوع',
    'no_subject' => '(بدون موضوع)',
    'files_q' => 'مرفقات؟',
    'attachments' => 'المرفقات',
    'cc' => 'نسخة إلى',
    'alias' => 'المعرّف',
    'message' => 'الرسالة',
    'message_placeholder' => 'اكتب رسالتك…',
    'send' => 'إرسال',
    'cancel' => 'إلغاء',
    'help' => 'مساعدة',
    'reply' => 'رد',
    'replay' => 'رد',
    'send_as' => 'الإرسال كـ',
    'write_your_reply' => 'اكتب ردك…',
    'reply_auto_attach_note' => 'سيتم تلقائيًا إرفاق رابط هذه الرسالة + مرفقاتها الأصلية (+ نسخة طباعة HTML) مع الرد.',
    'reply_auto_attach_hint' => 'سيتم تلقائيًا إرفاق رابط هذه الرسالة + مرفقاتها الأصلية (+ نسخة طباعة HTML) مع الرد.',
    'attachments' => 'المرفقات',
    'folders' => 'المجلدات',
    'search_mail' => 'ابحث في البريد',
    'filters' => 'عوامل التصفية',
    'recent' => 'الأحدث',
    'open_inbox' => 'فتح الوارد',
    'open_sent' => 'فتح الصادر',
    'external_inbox' => 'الوارد الخارجي',
    'external_outbox' => 'الصادر الخارجي',
    'plain' => 'نص عادي',
    'no_html' => 'لا يوجد محتوى HTML',
    'no_text' => 'لا يوجد نص عادي',
    'view_outbox' => 'عرض صندوق الصادر',
];

// UI / Pagination / Filters
$UI = [
    'fromDate' => 'من',
    'toDate' => 'إلى',
    'apply' => 'تطبيق',
    'reset' => 'إعادة ضبط',
    'prev' => 'السابق',
    'next' => 'التالي',
    'perPage' => 'لكل صفحة',
    'showing' => 'إظهار',
    'idx' => 'م',
    'type_to_filter' => 'اكتب للبحث/التصفية…',
    'selectUser' => 'اختر مستخدم…',
    'appricate' => 'كلمة الاحترام',
    'ending' => 'خاتمة',
    'date' => 'التاريخ',
];

// Cases / Administrative messages / Documents
$CASES = [
    'cases_title' => 'المراسلات إدارية',
    'cases_desc' => 'إدارة ومراجعة ملفات المراسلات إدارية.',
    'cases_btn' => 'عرض المراسلات إدارية',
    'cases' => 'مراسلة إدارية',
    'changeStatus' => 'حالة المراسلة إدارية',
    'change_status' => 'حالة المراسلة إدارية',
    'status' => 'الحالة',
    'status_opt_accepted' => 'مقبول',
    'status_opt_rejected' => 'مرفوض',
    'status_opt_pending' => 'قيد المراجعة',
    'accepted' => 'مقبول',
    'rejected' => 'مرفوض',
    'confirm_accept' => 'تأكيد: هل تريد اعتماد الحالة «مقبول»؟',
    'confirm_reject' => 'تأكيد: هل تريد اعتماد الحالة «مرفوض»؟',
    'processing' => 'جاري المعالجة…',
    'status_updated' => 'تم تحديث الحالة',
    'status_update_failed' => 'فشل تحديث الحالة.',
    'status_updated_to' => 'تم تحديث الحالة إلى',
];

// Theme / Appearance
$THEME = [
    'theme_switcher' => 'تغيير السمة',
    'choose_theme' => 'اختر السمة:',
    'current_theme' => 'السمة الحالية',
    'switch_to_theme' => 'التبديل لهذه السمة',
    'theme_dark_blue' => 'أزرق داكن (افتراضي)',
    'theme_dark_purple' => 'بنفسجي داكن',
    'theme_dark_green' => 'أخضر داكن',
    'theme_light' => 'سمة فاتحة',
];

// Notes / CEO notes
$NOTES = [
    'note_updated' => 'تم تحديث الملاحظة بنجاح.',
    'note_update_failed' => 'فشل تحديث الملاحظة.',
    'save_note' => 'حفظ الملاحظة',
    'add_ceo_note' => 'إضافة ملاحظة الرئيس التنفيذي',
    'edit_ceo_note' => 'تعديل ملاحظة الرئيس التنفيذي',
    'ceo_note' => 'ملاحظة الرئيس التنفيذي',
];

// Problem analysis / Documents
$DOCS = [
    'problem_analysis' => 'تحليل المشكلة',
    'violation_referral' => 'إحالة مخالفة',
    'project_implementation' => 'وثيقة تنفيذ مشروع',
    'report_problem' => 'الإبلاغ عن مشكلة',
];

// Help / Tutorial
$HELP = [
    'help_compose_title' => 'مساعدة في كتابة الرسائل',
    'help_compose_subtitle' => 'دليل شامل لكتابة رسائل فعالة ومنسقة بطريقة صحيحة',
    'quick_tips' => 'نصائح سريعة',
    'greeting_auto_added' => 'التحية "السلام عليكم ورحمة الله وبركاته" ستُضاف تلقائياً',
    'paragraph_spacing_tip' => 'ضع 5 مسافات قبل كل فقرة جديدة',
    'be_clear_concise' => 'كن واضحاً ومختصراً في رسالتك',
    'greeting_section' => 'التحية والسلام',
    'greeting_explanation' => 'نظام البريد يضيف التحية الإسلامية تلقائياً في بداية كل رسالة، لذا لا تحتاج لكتابتها بنفسك.',
    'dont_do' => 'لا تفعل',
    'do_instead' => 'افعل بدلاً من ذلك',
    'greeting_dont_example' => 'السلام عليكم ورحمة الله وبركاته\n\nأريد أن أطلب منك...',
    'greeting_do_example' => 'أريد أن أطلب منك المساعدة في المشروع الجديد...',
    'important_note' => 'ملاحظة مهمة',
    'greeting_auto_note' => 'التحية ستظهر تلقائياً عند إرسال الرسالة، فلا تقلق بشأن إضافتها.',
    'paragraph_formatting' => 'تنسيق الفقرات',
    'paragraph_explanation' => 'لضمان قراءة مريحة وتنسيق جميل، ضع 5 مسافات في بداية كل فقرة جديدة.',
    'incorrect_format' => 'تنسيق خاطئ',
    'correct_format' => 'تنسيق صحيح',
    'paragraph_dont_example' => 'هذه الفقرة الأولى.\nوهذه الفقرة الثانية.\nوهذه الفقرة الثالثة.',
    'paragraph_do_example' => '     هذه الفقرة الأولى.\n\n     وهذه الفقرة الثانية.\n\n     وهذه الفقرة الثالثة.',
    'formatting_tip' => 'نصيحة في التنسيق',
    'five_spaces_tip' => 'اضغط مسطرة المسافة 5 مرات في بداية كل فقرة جديدة.',
    'message_structure' => 'هيكل الرسالة',
    'structure_explanation' => 'رسالة جيدة التنسيق تتكون من فقرات منظمة مع مسافات صحيحة.',
    'complete_example' => 'مثال كامل',
    'structure_example' => '     أتمنى أن تكون بخير وصحة جيدة.\n\n     أكتب إليك بخصوص المشروع الجديد الذي نعمل عليه، وأريد أن أطلب منك المساعدة في بعض النقاط المهمة.\n\n     الرجاء مراجعة المرفقات والرد عليّ بأقرب وقت ممكن.\n\n     شكراً لك على وقتك وتعاونك.',
    'best_practices' => 'أفضل الممارسات',
    'practice_1' => 'استخدم عنواناً واضحاً ومعبراً عن محتوى الرسالة',
    'practice_2' => 'اكتب بلغة مهذبة ومهنية',
    'practice_3' => 'قسم رسالتك إلى فقرات منطقية',
    'practice_4' => 'تأكد من صحة الإملاء والنحو',
    'practice_5' => 'أرفق الملفات الضرورية إن وجدت',
    'quick_actions' => 'إجراءات سريعة',
    'compose_message' => 'كتابة رسالة جديدة',
    'view_inbox' => 'عرض صندوق الوارد',
    'video_tutorial' => 'شرح مرئي',
    'common_mistakes' => 'أخطاء شائعة',
    'mistake_1' => 'كتابة التحية يدوياً (تُضاف تلقائياً)',
    'mistake_2' => 'عدم وضع مسافات قبل الفقرات',
    'mistake_3' => 'استخدام عناوين غير واضحة',
    'mistake_4' => 'عدم مراجعة الرسالة قبل الإرسال',
    'need_help' => 'تحتاج مساعدة؟',
    'support_text' => 'إذا كانت لديك أسئلة أخرى، لا تتردد في التواصل مع فريق الدعم.',
    'support_contact' => 'فريق الدعم التقني متاح لمساعدتك',
    'back_to_dashboard' => 'العودة للوحة التحكم',
    'mail_system' => 'نظام البريد',
];

// Errors / Misc messages
$ERRORS = [
    'no_results' => 'لا توجد رسائل',
    'domain' => 'النطاق',
    'try_again' => 'حاول مجددًا.',
    'error_try_again' => 'حدث خطأ. حاول مجددًا.',
    'translation_failed' => 'فشلت الترجمة',
    'ai_translation' => 'ترجمة بالذكاء الاصطناعي',
    'show_translation' => 'إظهار الترجمة',
    'show_original' => 'إظهار الأصل',
    'translating' => 'جاري الترجمة…',
    'translated' => 'تمت الترجمة',
];

// Merge all regions to preserve backward compatibility with flat keys
$_DICT['ar'] = array_merge(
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

