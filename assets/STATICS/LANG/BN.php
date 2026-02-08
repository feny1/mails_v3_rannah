<?php
// lang.php — Translations organized by region (keeps flat compatibility via array_merge)

// Common / Global labels
$COMMON = [
    'app_name' => 'প্রশাসনিক মেইল',
    'al_rannah_sa' => 'আল রান্নাহ',
    'welcome_fmt' => 'স্বাগতম, %s',
    'toggle_lang' => '🌐 عربي',
    'home' => 'হোম',
    'dashboard' => 'ড্যাশবোর্ড',
    'pages' => 'পেজ',
    'pages_fmt' => 'পৃষ্ঠা সংখ্যা: %d',
    'print' => 'প্রিন্ট',
    'serial_code' => 'সিরিয়াল',
    'msg_count_fmt' => '%s টি বার্তা',
    'total' => 'মোট',
    'total_sent' => 'মোট প্রেরিত',
    'id' => 'আইডি',
    'classification' => 'শ্রেণীবিভাগ',
    'case' => 'মামলা',
];

// Authentication / Login
$AUTH = [
    'login_title' => 'লগইন - প্রশাসনিক মেইল',
    'signin_hint' => 'আপনার অ্যাকাউন্টে সাইন ইন করুন',
    'sign_in' => 'সাইন ইন',
    'need_access' => 'প্রশাসনিক মেইলে অ্যাক্সেস প্রয়োজন?',
    'need_access_hint' => 'আপনার অ্যাকাউন্ট তৈরি করার জন্য অ্যাডমিনের সাথে যোগাযোগ করুন',
    'password' => 'পাসওয়ার্ড',
    'signed_out' => 'সফলভাবে লগআউট হয়েছে।',
    'too_many_attempts' => 'অনেক বেশি চেষ্টা। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।',
    'too_many_attempts_note' => 'আপনি সীমা অতিক্রম করেছেন। অনুগ্রহ করে একটু অপেক্ষা করুন এবং আবার চেষ্টা করুন।',
    'invalid_credentials' => 'ভুল ইমেইল বা পাসওয়ার্ড।',
    'enter_user_pass' => 'ইমেইল এবং পাসওয়ার্ড প্রবেশ করান।',
    'forgot_password' => 'পাসওয়ার্ড ভুলে গেছেন?',
];

// Profile / User
$PROFILE = [
    'profile' => 'প্রোফাইল',
    'profile_hint_readonly' => 'এই পৃষ্ঠা শুধুমাত্র পড়ার জন্য।',
    'name' => 'নাম',
    'email' => 'ইমেইল',
    'job_title' => 'পদবি',
    'role' => 'ভূমিকা',
    'language' => 'ভাষা',
    'view' => 'দেখুন',
    'back' => 'পেছনে',
    'nickname' => 'সম্বোধন',
];

// Mailbox / Messages (inbox, sent, compose)
$MAILBOX = [
    'inbox' => 'ইনবক্স',
    'outbox' => 'আউটবক্স',
    'sent' => 'পাঠানো',
    'compose' => 'বার্তা লিখুন',
    'multi' => 'বহু প্রাপক',
    'logout' => 'লগআউট',
    'unread' => 'অপঠিত', 
    'read' => 'পঠিত',
    'new' => 'নতুন',
    'from' => 'প্রেরক',
    'to' => 'প্রাপক',
    'from_label' => 'প্রেরক',
    'dept' => 'বিভাগ',
    'subject' => 'বিষয়',
    'no_subject' => '(কোনো বিষয় নেই)',
    'files_q' => 'ফাইল?',
    'attachments' => 'সংযুক্তি',
    'cc' => 'সিসি',
    'alias' => 'অ্যালিয়াস',
    'message' => 'বার্তা',
    'message_placeholder' => 'আপনার বার্তা লিখুন…',
    'send' => 'পাঠান',
    'cancel' => 'বাতিল',
    'help' => 'সাহায্য',
    'reply' => 'জবাব',
    'replay' => 'উত্তর',
    'write_your_reply' => 'আপনার জবাব লিখুন…',
    'reply_auto_attach_note' => 'এই জবাবের সাথে এই বার্তার লিংক + আসল সংযুক্তিগুলি (+ HTML প্রিন্ট স্ন্যাপশট) স্বয়ংক্রিয়ভাবে সংযুক্ত হবে।',
    'reply_auto_attach_hint' => 'এই জবাবের সাথে এই বার্তার লিংক + আসল সংযুক্তিগুলি (+ HTML প্রিন্ট স্ন্যাপশট) স্বয়ংক্রিয়ভাবে সংযুক্ত হবে।',
    'folders' => 'ফোল্ডার',
    'search_mail' => 'মেইল খুঁজুন',
    'filters' => 'ফিল্টার',
    'recent' => 'সাম্প্রতিক',
    'open_inbox' => 'ইনবক্স খুলুন',
    'open_sent' => 'প্রেরিত দেখুন',
    'external_inbox' => 'বহিরাগত ইনবক্স',
    'external_outbox' => 'বহিরাগত আউটবক্স',
    'plain' => 'সাধারণ টেক্সট',
    'no_html' => 'কোনো HTML অংশ নেই',
    'no_text' => 'কোনো সাধারণ টেক্সট নেই',
];

// UI / Pagination / Filters
$UI = [
    'fromDate' => 'থেকে',
    'toDate' => 'পর্যন্ত',
    'apply' => 'প্রয়োগ',
    'reset' => 'রিসেট',
    'prev' => 'পূর্ববর্তী',
    'next' => 'পরবর্তী',
    'perPage' => 'প্রতি পৃষ্ঠা',
    'showing' => 'দেখানো হচ্ছে',
    'of' => 'টির মধ্যে',
    'idx' => 'ক্রম',
    'type_to_filter' => 'ফিল্টার করতে টাইপ করুন…',
    'selectUser' => 'ব্যবহারকারী নির্বাচন করুন…',
    'appricate' => 'সম্মানসূচক শব্দ',
    'ending' => 'শেষাংশ',
    'date' => 'তারিখ',
];

// Cases / Administrative messages / Documents
$CASES = [
    'cases_title' => 'মামলা',
    'cases_desc' => 'মামলার ফাইলগুলি পরিচালনা ও পর্যালোচনা করুন।',
    'cases_btn' => 'মামলা দেখুন',
    'cases' => 'মামলা',
    'changeStatus' => 'মামলার অবস্থা',
    'change_status' => 'মামলার অবস্থা',
    'status' => 'অবস্থা',
    'status_opt_accepted' => 'গৃহীত',
    'status_opt_rejected' => 'প্রত্যাখ্যাত',
    'status_opt_pending' => 'পর্যালোচনাধীন',
    'accepted' => 'গৃহীত',
    'rejected' => 'প্রত্যাখ্যাত',
    'confirm_accept' => 'নিশ্চিত করুন: আপনি কি অবস্থাটি “গৃহীত” করতে চান?',
    'confirm_reject' => 'নিশ্চিত করুন: আপনি কি অবস্থাটি “প্রত্যাখ্যাত” করতে চান?',
    'processing' => 'প্রক্রিয়াকরণ চলছে…',
    'status_updated' => 'অবস্থা হালনাগাদ হয়েছে',
    'status_update_failed' => 'অবস্থা হালনাগাদ ব্যর্থ।',
    'status_updated_to' => 'অবস্থা হালনাগাদ হয়েছে:',
];

// Theme / Appearance
$THEME = [
    'theme_switcher' => 'থিম স্যুইচার',
    'choose_theme' => 'থিম নির্বাচন করুন:',
    'current_theme' => 'বর্তমান থিম',
    'switch_to_theme' => 'এই থিমে পরিবর্তন করুন',
    'theme_dark_blue' => 'গাঢ় নীল (ডিফল্ট)',
    'theme_dark_purple' => 'গাঢ় বেগুনি',
    'theme_dark_green' => 'গাঢ় সবুজ',
    'theme_light' => 'হালকা থিম',
];

// Notes / CEO notes
$NOTES = [
    'note_updated' => 'নোট সফলভাবে আপডেট হয়েছে।',
    'note_update_failed' => 'নোট আপডেট করতে ব্যর্থ।',
    'save_note' => 'নোট সংরক্ষণ করুন',
    'add_ceo_note' => 'সিইও নোট যোগ করুন',
    'edit_ceo_note' => 'সিইও নোট সম্পাদনা করুন',
    'ceo_note' => 'সিইও নোট',
];

// Problem analysis / Documents
$DOCS = [
    'problem_analysis' => 'সমস্যা বিশ্লেষণ',
    'violation_referral' => 'উল্লঙ্ঘন রেফারেল',
    'report_problem' => 'সমস্যার অভিযোগ করুন',
];

// Help / Tutorial
$HELP = [
    'help_compose_title' => 'বার্তা লেখার সহায়তা',
    'help_compose_subtitle' => 'কার্যকর এবং সঠিকভাবে ফরম্যাট করা বার্তা লেখার সম্পূর্ণ গাইড',
    'quick_tips' => 'দ্রুত টিপস',
    'greeting_auto_added' => 'সালাম "আসসালামু আলাইকুম ওয়া রাহমাতুল্লাহি ওয়া বারাকাতুহু" স্বয়ংক্রিয়ভাবে যোগ হবে',
    'paragraph_spacing_tip' => 'প্রতিটি নতুন অনুচ্ছেদের আগে ৫টি স্পেস দিন',
    'be_clear_concise' => 'আপনার বার্তায় স্পষ্ট এবং সংক্ষিপ্ত হন',
    'greeting_section' => 'সালাম ও শুভেচ্ছা',
    'greeting_explanation' => 'মেইল সিস্টেম প্রতিটি বার্তার শুরুতে স্বয়ংক্রিয়ভাবে ইসলামিক সালাম যোগ করে, তাই আপনার নিজে এটি লেখার প্রয়োজন নেই।',
    'dont_do' => 'করবেন না',
    'do_instead' => 'পরিবর্তে এটি করুন',
    'greeting_dont_example' => 'আসসালামু আলাইকুম ওয়া রাহমাতুল্লাহি ওয়া বারাকাতুহু\n\nআমি আপনার কাছে সাহায্য চাইতে চাই...',
    'greeting_do_example' => 'আমি নতুন প্রকল্পে আপনার সাহায্য চাইতে চাই...',
    'important_note' => 'গুরুত্বপূর্ণ নোট',
    'greeting_auto_note' => 'বার্তা পাঠানোর সময় সালাম স্বয়ংক্রিয়ভাবে প্রদর্শিত হবে, তাই এটি যোগ করার ব্যাপারে চিন্তা করবেন না।',
    'paragraph_formatting' => 'অনুচ্ছেদ ফরম্যাটিং',
    'paragraph_explanation' => 'আরামদায়ক পড়া এবং সুন্দর ফরম্যাটিংয়ের জন্য, প্রতিটি নতুন অনুচ্ছেদের শুরুতে ৫টি স্পেস দিন।',
    'incorrect_format' => 'ভুল ফরম্যাট',
    'correct_format' => 'সঠিক ফরম্যাট',
    'paragraph_dont_example' => 'এটি প্রথম অনুচ্ছেদ।\nএটি দ্বিতীয় অনুচ্ছেদ।\nএটি তৃতীয় অনুচ্ছেদ।',
    'paragraph_do_example' => '     এটি প্রথম অনুচ্ছেদ।\n\n     এটি দ্বিতীয় অনুচ্ছেদ।\n\n     এটি তৃতীয় অনুচ্ছেদ।',
    'formatting_tip' => 'ফরম্যাটিং টিপ',
    'five_spaces_tip' => 'প্রতিটি নতুন অনুচ্ছেদের শুরুতে স্পেসবার ৫ বার চাপুন।',
    'message_structure' => 'বার্তার কাঠামো',
    'structure_explanation' => 'একটি ভাল ফরম্যাট করা বার্তা সুসংগঠিত অনুচ্ছেদ এবং সঠিক স্পেসিং নিয়ে গঠিত।',
    'complete_example' => 'সম্পূর্ণ উদাহরণ',
    'structure_example' => '     আশা করি আপনি সুস্থ এবং ভাল আছেন।\n\n     আমি আপনাকে আমাদের নতুন প্রকল্প সম্পর্কে লিখছি যা আমরা কাজ করছি, এবং কিছু গুরুত্বপূর্ণ বিষয়ে আপনার সাহায্য চাই।\n\n     অনুগ্রহ করে সংযুক্তি পর্যালোচনা করুন এবং যত তাড়াতাড়ি সম্ভব আমাকে উত্তর দিন।\n\n     আপনার সময় এবং সহযোগিতার জন্য ধন্যবাদ।',
    'best_practices' => 'সর্বোত্তম অনুশীলন',
    'practice_1' => 'স্পষ্ট এবং বর্ণনামূলক বিষয় ব্যবহার করুন',
    'practice_2' => 'ভদ্র এবং পেশাদার ভাষায় লিখুন',
    'practice_3' => 'আপনার বার্তাকে যৌক্তিক অনুচ্ছেদে বিভক্ত করুন',
    'practice_4' => 'বানান এবং ব্যাকরণ পরীক্ষা করুন',
    'practice_5' => 'প্রয়োজনীয় ফাইল সংযুক্ত করুন যদি থাকে',
    'quick_actions' => 'দ্রুত কার্য',
    'compose_message' => 'নতুন বার্তা লিখুন',
    'view_inbox' => 'ইনবক্স দেখুন',
    'video_tutorial' => 'ভিডিও টিউটোরিয়াল',
    'common_mistakes' => 'সাধারণ ভুল',
    'mistake_1' => 'ম্যানুয়াল সালাম লেখা (স্বয়ংক্রিয়ভাবে যোগ হয়)',
    'mistake_2' => 'অনুচ্ছেদের আগে স্পেস না দেওয়া',
    'mistake_3' => 'অস্পষ্ট বিষয় ব্যবহার করা',
    'mistake_4' => 'পাঠানোর আগে বার্তা পর্যালোচনা না করা',
    'need_help' => 'সাহায্য প্রয়োজন?',
    'support_text' => 'আপনার অন্য প্রশ্ন থাকলে, সহায়তা দলের সাথে যোগাযোগ করতে দ্বিধা করবেন না।',
    'support_contact' => 'প্রযুক্তিগত সহায়তা দল আপনাকে সাহায্য করার জন্য উপলব্ধ',
    'back_to_dashboard' => 'ড্যাশবোর্ডে ফিরে যান',
    'mail_system' => 'মেইল সিস্টেম',
];

// Errors / Misc messages
$ERRORS = [
    'no_results' => 'কোনো বার্তা নেই',
    'domain' => 'ডোমেইন',
    'try_again' => 'আবার চেষ্টা করুন।',
    'error_try_again' => 'ত্রুটি হয়েছে, আবার চেষ্টা করুন।',
    'translation_failed' => 'অনুবাদ ব্যর্থ',
    'ai_translation' => 'এআই অনুবাদ',
    'show_translation' => 'অনুবাদ দেখান',
    'show_original' => 'মূল লেখা দেখান',
    'translating' => 'অনুবাদ করা হচ্ছে…',
    'translated' => 'অনুবাদ সম্পন্ন',
];

// Merge all regions to preserve backward compatibility with flat keys
$_DICT['bn'] = array_merge(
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

