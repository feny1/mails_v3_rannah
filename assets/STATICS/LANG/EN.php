<?php
// lang.php — Translations organized by region (keeps flat compatibility via array_merge)

// Common / Global labels
$COMMON = [
    'app_name' => 'Administrative Mail',
    'al_rannah_sa' => 'Al Rannah',
    'welcome_fmt' => 'Welcome, %s',
    'toggle_lang' => '🌐 Urdu',
    'home' => 'Home',
    'dashboard' => 'Dashboard',
    'pages' => 'Pages',
    'pages_fmt' => 'Pages: %d',
    'print' => 'Print',
    'serial_code' => 'Serial',
    'msg_count_fmt' => '%s messages',
    'total' => 'Total',
    'total_sent' => 'Total sent',
    'id' => 'ID',
    'classification' => 'Classification',
    'documents' => 'Documents',
    'search' => 'Search',
    'user' => 'User',
    'date_from' => 'Date From',
    'date_to' => 'Date To',
    'case' => 'Administrative Message',
];

// Authentication / Login
$AUTH = [
    'login_title' => 'Login - Administrative Mail',
    'signin_hint' => 'Sign in to your account',
    'sign_in' => 'Sign In',
    'need_access' => 'Need access to Administrative Mail?',
    'need_access_hint' => 'Ask the admin to create your account',
    'password' => 'Password',
    'signed_out' => 'Signed out successfully.',
    'too_many_attempts' => 'Too many attempts. Please try again shortly.',
    'too_many_attempts_note' => 'You have reached the limit. Please wait a moment and try again.',
    'invalid_credentials' => 'Invalid email or password.',
    'enter_user_pass' => 'Enter email and password.',
    'forgot_password' => 'Forgot your password?',
];

// Profile / User
$PROFILE = [
    'profile' => 'Profile',
    'profile_hint_readonly' => 'This page is read-only.',
    'name' => 'Name',
    'email' => 'Email',
    'job_title' => 'Job Title',
    'role' => 'Role',
    'language' => 'Language',
    'view' => 'View',
    'back' => 'Back',
    'nickname' => 'Nickname',
];

// Mailbox / Messages (inbox, sent, compose)
$MAILBOX = [
    'inbox' => 'Inbox',
    'outbox' => 'Outbox',
    'sent' => 'Sent',
    'compose' => 'Compose',
    'multi' => 'Multi-recipient',
    'logout' => 'Logout',
    'unread' => 'Unread',
    'read' => 'Read',
    'new' => 'New',
    'from' => 'From',
    'to' => 'To',
    'from_label' => 'From',
    'dept' => 'Department',
    'subject' => 'Subject',
    'no_subject' => '(No subject)',
    'files_q' => 'Files?',
    'attachments' => 'Attachments',
    'cc' => 'CC',
    'alias' => 'Alias',
    'message' => 'Message',
    'message_placeholder' => 'Write your message…',
    'send' => 'Send',
    'cancel' => 'Cancel',
    'help' => 'Help',
    'reply' => 'Reply',
    'replay' => 'Reply',
    'write_your_reply' => 'Write your reply…',
    'reply_auto_attach_note' => 'A link to this message + its original attachments (+ an HTML print snapshot) will be attached automatically to the reply.',
    'reply_auto_attach_hint' => 'A link to this message + its original attachments (+ an HTML print snapshot) will be attached automatically to the reply.',
    'folders' => 'Folders',
    'search_mail' => 'Search mail',
    'filters' => 'Filters',
    'recent' => 'Recent',
    'open_inbox' => 'Open Inbox',
    'open_sent' => 'Open Sent',
    'external_inbox' => 'External Inbox',
    'external_outbox' => 'External Outbox',
    'plain' => 'Plain text',
    'no_html' => 'No HTML body',
    'no_text' => 'No plain text body',
];

// UI / Pagination / Filters
$UI = [
    'fromDate' => 'From',
    'toDate' => 'To',
    'apply' => 'Apply',
    'reset' => 'Reset',
    'prev' => 'Prev',
    'next' => 'Next',
    'perPage' => 'Per page',
    'showing' => 'Showing',
    'of' => 'of',
    'idx' => '#',
    'type_to_filter' => 'Type to filter…',
    'selectUser' => 'Select user…',
    'appricate' => 'Appricate',
    'ending' => 'Ending',
    'date' => 'Date',
];

// Cases / Administrative messages / Documents
$CASES = [
    'cases_title' => 'Cases',
    'cases_desc' => 'Manage and review case files.',
    'cases_btn' => 'View Cases',
    'cases' => 'Case',
    'changeStatus' => 'Case status',
    'change_status' => 'Case status',
    'status' => 'Status',
    'status_opt_accepted' => 'Accepted',
    'status_opt_rejected' => 'Rejected',
    'status_opt_pending' => 'Pending review',
    'accepted' => 'Accepted',
    'rejected' => 'Rejected',
    'confirm_accept' => 'Confirm: mark case as “Accepted”?',
    'confirm_reject' => 'Confirm: mark case as “Rejected”?',
    'processing' => 'Processing…',
    'status_updated' => 'Status updated',
    'status_update_failed' => 'Failed to update status.',
    'status_updated_to' => 'Status updated to',
];

// Theme / Appearance
$THEME = [
    'theme_switcher' => 'Theme Switcher',
    'choose_theme' => 'Choose Theme:',
    'current_theme' => 'Current Theme',
    'switch_to_theme' => 'Switch to This Theme',
    'theme_dark_blue' => 'Dark Blue (Default)',
    'theme_dark_purple' => 'Dark Purple',
    'theme_dark_green' => 'Dark Green',
    'theme_light' => 'Light Theme',
];

// Notes / CEO notes
$NOTES = [
    'note_updated' => 'Note updated successfully.',
    'note_update_failed' => 'Failed to update note.',
    'save_note' => 'Save Note',
    'add_ceo_note' => 'Add CEO Note',
    'edit_ceo_note' => 'Edit CEO Note',
    'ceo_note' => 'CEO Note',
];

// Problem analysis / Documents
$DOCS = [
    'problem_analysis' => 'Problem Analysis',
    'violation_referral' => 'Violation Referral',
    'project_implementation' => 'Project Implementation Document',
    'report_problem' => 'Report a Problem',
];

// Help / Tutorial
$HELP = [
    'help_compose_title' => 'Message Writing Help',
    'help_compose_subtitle' => 'Complete guide to writing effective and properly formatted messages',
    'quick_tips' => 'Quick Tips',
    'greeting_auto_added' => 'The greeting "Peace be upon you and God\'s mercy and blessings" will be added automatically',
    'paragraph_spacing_tip' => 'Put 5 spaces before each new paragraph',
    'be_clear_concise' => 'Be clear and concise in your message',
    'greeting_section' => 'Greeting and Salutation',
    'greeting_explanation' => 'The mail system automatically adds the Islamic greeting at the beginning of every message, so you don\'t need to write it yourself.',
    'dont_do' => 'Don\'t Do',
    'do_instead' => 'Do Instead',
    'greeting_dont_example' => 'Peace be upon you and God\'s mercy and blessings\n\nI want to ask you for...',
    'greeting_do_example' => 'I want to ask you for help with the new project...',
    'important_note' => 'Important Note',
    'greeting_auto_note' => 'The greeting will appear automatically when the message is sent, so don\'t worry about adding it.',
    'paragraph_formatting' => 'Paragraph Formatting',
    'paragraph_explanation' => 'To ensure comfortable reading and beautiful formatting, put 5 spaces at the beginning of each new paragraph.',
    'incorrect_format' => 'Incorrect Format',
    'correct_format' => 'Correct Format',
    'paragraph_dont_example' => 'This is the first paragraph.\nThis is the second paragraph.\nThis is the third paragraph.',
    'paragraph_do_example' => '     This is the first paragraph.\n\n     This is the second paragraph.\n\n     This is the third paragraph.',
    'formatting_tip' => 'Formatting Tip',
    'five_spaces_tip' => 'Press the spacebar 5 times at the beginning of each new paragraph.',
    'message_structure' => 'Message Structure',
    'structure_explanation' => 'A well-formatted message consists of organized paragraphs with proper spacing.',
    'complete_example' => 'Complete Example',
    'structure_example' => '     I hope you are well and in good health.\n\n     I am writing to you regarding the new project we are working on, and I want to ask for your help with some important points.\n\n     Please review the attachments and reply to me as soon as possible.\n\n     Thank you for your time and cooperation.',
    'best_practices' => 'Best Practices',
    'practice_1' => 'Use a clear and descriptive subject line',
    'practice_2' => 'Write in polite and professional language',
    'practice_3' => 'Divide your message into logical paragraphs',
    'practice_4' => 'Check spelling and grammar',
    'practice_5' => 'Attach necessary files if any',
    'quick_actions' => 'Quick Actions',
    'compose_message' => 'Compose New Message',
    'view_inbox' => 'View Inbox',
    'video_tutorial' => 'Video Tutorial',
    'common_mistakes' => 'Common Mistakes',
    'mistake_1' => 'Writing the greeting manually (added automatically)',
    'mistake_2' => 'Not putting spaces before paragraphs',
    'mistake_3' => 'Using unclear subject lines',
    'mistake_4' => 'Not reviewing the message before sending',
    'need_help' => 'Need Help?',
    'support_text' => 'If you have other questions, don\'t hesitate to contact the support team.',
    'support_contact' => 'Technical support team is available to help you',
    'back_to_dashboard' => 'Back to Dashboard',
    'mail_system' => 'Mail System',
];

// Errors / Misc messages
$ERRORS = [
    'no_results' => 'No messages',
    'domain' => 'Domain',
    'try_again' => 'Please try again.',
    'error_try_again' => 'An error occurred. Please try again.',
    'translation_failed' => 'Translation failed',
    'ai_translation' => 'AI translation',
    'show_translation' => 'Show translation',
    'show_original' => 'Show original',
    'translating' => 'Translating…',
    'translated' => 'Translated',
];

// Merge all regions to preserve backward compatibility with flat keys
$_DICT['en'] = array_merge(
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

