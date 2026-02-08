<?php
// lang.php
// Multilingual dictionary + helpers (ar, en, ur, bn)

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

/* ---------- Supported languages & defaults ---------- */
$GLOBALS['_LANGS'] = ['ar', 'en', 'ur', 'bn'];
$GLOBALS['_DEFAULT_LANG'] = 'ar';

/* ---------- Direction map ---------- */
$GLOBALS['_DIRMAP'] = [
  'ar' => 'rtl',
  'ur' => 'rtl',
  'en' => 'ltr',
  'bn' => 'ltr',
];

/* ---------- Language resolver ---------- */
function _valid_lang($lang)
{
  return in_array($lang, $GLOBALS['_LANGS'], true);
}

/**
 * Determine and set current language:
 * - ?lang=xx in URL has priority and is stored into session
 * - fallback to session
 * - fallback to default
 */
function current_lang()
{
  if (isset($_GET['lang']) && _valid_lang($_GET['lang'])) {
    $_SESSION['_lang'] = $_GET['lang'];
    return $_GET['lang'];
  }
  if (!empty($_SESSION['_lang']) && _valid_lang($_SESSION['_lang'])) {
    return $_SESSION['_lang'];
  }
  $_SESSION['_lang'] = $GLOBALS['_DEFAULT_LANG'];
  return $_SESSION['_lang'];
}

/* Initialize once per request */
$current = current_lang();

/* ---------- Public helpers ---------- */
function t($key, $fallback = '')
{
  $lang = current_lang();
  $DICT = $GLOBALS['_DICT'] ?? [];
  if (isset($DICT[$lang][$key])) return $DICT[$lang][$key];
  // fallback to English
  if (isset($DICT['en'][$key])) return $DICT['en'][$key];
  return $fallback !== '' ? $fallback : $key;
}

function html_lang()
{
  return current_lang();
}

function html_dir()
{
  $lang = current_lang();
  $DIRMAP = $GLOBALS['_DIRMAP'] ?? [];
  return $DIRMAP[$lang] ?? 'ltr';
}

/**
 * Build a URL for the current page with the given lang parameter.
 */
function _url_with_lang($lang)
{
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
  $uri    = $_SERVER['REQUEST_URI'] ?? '/';

  $parts  = parse_url($scheme . '://' . $host . $uri);
  $path   = $parts['path'] ?? '';
  // parse query
  $q = [];
  if (!empty($parts['query'])) {
    parse_str($parts['query'], $q);
  }
  $q['lang'] = $lang;
  $query = http_build_query($q);
  return $path . ($query ? ('?' . $query) : '');
}

/**
 * Cycle to the next language (ar -> en -> ur -> bn -> ar ...)
 * and return a URL pointing to it.
 */
function toggle_lang_url()
{
  $langs = $GLOBALS['_LANGS'];
  $cur   = current_lang();
  $idx   = array_search($cur, $langs, true);
  if ($idx === false) $idx = 0;
  $next  = $langs[($idx + 1) % count($langs)];
  return _url_with_lang($next);
}

/**
 * Optional: render a compact language selector (inline links).
 * Usage: echo language_selector();
 */
function language_selector()
{
  $langs = $GLOBALS['_LANGS'];
  $cur   = current_lang();
  $labels = [
    'ar' => 'العربية',
    'en' => 'English',
    'ur' => 'اردو',
    'bn' => 'বাংলা',
  ];
  $out = [];
  foreach ($langs as $l) {
    if ($l === $cur) {
      $out[] = '<strong>' . htmlspecialchars($labels[$l] ?? $l, ENT_QUOTES, 'UTF-8') . '</strong>';
    } else {
      $out[] = '<a href="' . htmlspecialchars(_url_with_lang($l), ENT_QUOTES, 'UTF-8') . '">' .
        htmlspecialchars($labels[$l] ?? $l, ENT_QUOTES, 'UTF-8') . '</a>';
    }
  }
  return implode(' | ', $out);
}
