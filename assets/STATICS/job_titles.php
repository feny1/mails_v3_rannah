<?php
// Organized job titles and translations.
// Primary structure: $JOB_TITLES[ROLE_CODE] = [ 'short' => ..., 'title_en' => ..., 'title_en_full' => ..., 'title_ar' => ..., 'title_bn' => ..., 'title_ur' => ... ]

$JOB_TITLES = [
  'CEO' => [
    'short' => 'CEO',
    'title_en' => 'Chief Executive Officer',
    'title_en_full' => 'Chief Executive Officer',
    'title_ar' => 'الرئيس التنفيذي لمؤسسة شعاع الشروق المتميزة',
    'title_bn' => 'সিইও',
    'title_ur' => 'چیف ایگزیکٹو آفیسر',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  'COAO' => [
    'short' => 'COAO',
    'title_en' => 'Chief Operating and Administrative Officer',
    'title_en_full' => 'Chief Operating and Administrative Officer',
    'title_ar' => 'المدير التنفيذي للتشغيل و الشؤون الإدارية',
    'title_bn' => 'সিওএও',
    'title_ur' => 'چیف آپریٹنگ اینڈ ایڈمنسٹریٹو آفیسر',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  'SEC' => [
    'short' => 'SEC',
    'title_en' => 'Executive Secretary',
    'title_en_full' => 'Executive Secretary',
    'title_ar' => 'السكرتير التنفيذي',
    'title_bn' => 'এক্সিকিউটিভ সেক্রেটারি',
    'title_ur' => 'ایگزیکٹو سیکرٹری',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  'QM' => [
    'short' => 'QA',
    'title_en' => 'Quality Assurance Manager',
    'title_en_full' => 'Quality Assurance Manager',
    'title_ar' => 'المدير التنفيذي للتشغيل و جودة الغذاء',
    'title_bn' => 'কিউএ ম্যানেজার',
    'title_ur' => 'کوالٹی ایشورنس مینیجر',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  'CMO' => [
    'short' => 'CMO',
    'title_en' => 'Chief Marketing Officer',
    'title_en_full' => 'Chief Marketing Officer',
    'title_ar' => 'مدير التسويق و الشؤون اللوجستية',
    'title_bn' => 'সিএমও',
    'title_ur' => 'چیف مارکیٹنگ آفیسر',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  'CTO' => [
    'short' => 'CTO',
    'title_en' => 'Chief Technology Officer',
    'title_en_full' => 'Chief Technology Officer',
    'title_ar' => 'مدير تقنية المعلومات',
    'title_bn' => 'সিটিও',
    'title_ur' => 'چیف ٹیکنالوجی آفیسر',
    'permissions' => [
      'admin'
    ]
  ],
  'HR' => [
    'short' => 'HR',
    'title_en' => 'Human Resources Manager',
    'title_en_full' => 'Human Resources Manager',
    'title_ar' => 'مدير الموارد البشرية',
    'title_bn' => 'এইচআর ম্যানেজার',
    'title_ur' => 'ہیومن ریسورسز مینیجر',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  
  'DFA' => [
    'short' => 'DFA',
    'title_en' => 'Director Financial and Accounts',
    'title_en_full' => 'Director Financial and Accounts',
    'title_ar' => 'مدير المالية',
    'title_bn' => 'ডিএফএ ম্যানেজার',
    'title_ur' => 'ڈائریکٹر فنانشل اینڈ اکاؤنٹس',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  'BM' => [
    'short' => 'BM',
    'title_en' => 'Branch Manager',
    'title_en_full' => 'Branch Manager',
    'title_ar' => 'مدير فرع',
    'title_bn' => 'শাখা ব্যবস্থাপক',
    'title_ur' => 'برانچ مینیجر',
    'permissions' => [
      'can_send_normal_message'
    ]
  ],
  'CHEFF' => [
    'short' => 'CHEF',
    'title_en' => 'Chef',
    'title_en_full' => 'Chef',
    'title_ar' => 'طباخ',
    'title_bn' => 'রাঁধুনি',
    'title_ur' => 'شیف',
    'permissions' => [
      'force_fill_case'
    ]
  ],
  'EMPLOYEE' => [
    'short' => 'EMP',
    'title_en' => 'Employee',
    'title_en_full' => 'Employee',
    'title_ar' => 'موظف',
    'title_bn' => 'কর্মচারী',
    'title_ur' => 'ملازم',
    'permissions' => [
      'force_fill_case'
    ]
  ],
  'CASHIER' => [
    'short' => 'CASH',
    'title_en' => 'Cashier',
    'title_en_full' => 'Cashier',
    'title_ar' => 'أمين صندوق',
    'title_bn' => 'ক্যাশিয়ার',
    'title_ur' => 'کیشئر',
    'permissions' => [
      'force_fill_case'
    ]
  ],
];

$non_admin_permissions = [
  'force_fill_case'
];

// Export simple shortcut array: ROLE_CODE => short label
$JOB_SHORTCUTS = array_combine(array_keys($JOB_TITLES), array_column($JOB_TITLES, 'short')) ?: [];

// Helper: get titles by language code ('en','ar','bn','ur'), optionally full English title
function getJobTitles(string $lang = 'en', bool $full = false): array
{
  global $JOB_TITLES;
  $out = [];
  foreach ($JOB_TITLES as $code => $meta) {
    if ($lang === 'en') {
      $out[$code] = $full ? ($meta['title_en_full'] ?? $meta['title_en']) : ($meta['title_en'] ?? $meta['title_en_full']);
    } elseif ($lang === 'ar') {
      $out[$code] = $meta['title_ar'] ?? ($meta['title_en'] ?? '');
    } elseif ($lang === 'bn') {
      $out[$code] = $meta['title_bn'] ?? ($meta['title_en'] ?? '');
    } elseif ($lang === 'ur') {
      $out[$code] = $meta['title_ur'] ?? ($meta['title_en'] ?? '');
    } else {
      $out[$code] = $meta['title_en'] ?? '';
    }
  }
  return $out;
}

// Backward-compatible variables (preserve original variable names used elsewhere)
$convertENjobTitleToAR = getJobTitles('ar');
$convertENjobTitleToBN = getJobTitles('bn');
$convertENjobTitleToUR = getJobTitles('ur');

// original mapping of English full title -> Arabic (kept for compatibility)
$convertENjobTitleToARFull = [];
foreach ($JOB_TITLES as $code => $m) {
  $convertENjobTitleToARFull[$m['title_en_full']] = $m['title_ar'];
}

function hasPermissionForRole(string $role, string $permission): bool
{
  global $JOB_TITLES;
  global $non_admin_permissions;
  if (!isset($JOB_TITLES[$role])) {
    return false;
  }
  return in_array($permission, $JOB_TITLES[$role]['permissions'] ?? [], true) || (in_array('admin', $JOB_TITLES[$role]['permissions'] ?? [], true) && !in_array($permission, $non_admin_permissions, true) );
}

// Roles list (codes)
$roles = array_keys($JOB_TITLES);


// Provide a small helper to get shortcuts
function getJobShortcuts(): array
{
  global $JOB_SHORTCUTS;
  return $JOB_SHORTCUTS;
}

function getJobArabicTitle(string $role, string $branch = ''): string
{
  global $convertENjobTitleToAR;
  return ($convertENjobTitleToAR[$role] ?? '') . ' ' . $branch;
}
