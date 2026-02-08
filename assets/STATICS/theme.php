<?php
// assets/STATICS/theme.php
// Theme Configuration System

// Available themes
$themes = [
    'dark_blue' => [
        'name' => 'Dark Blue (Default)',
        'primary_bg' => '#0f172a',
        'secondary_bg' => '#1e293b',
        'card_bg' => 'rgba(255, 255, 255, 0.05)',
        'text_primary' => '#ffffff',
        'text_secondary' => 'rgba(255, 255, 255, 0.8)',
        'text_muted' => 'rgba(255, 255, 255, 0.6)',
        'accent_primary' => '#3b82f6',
        'accent_secondary' => '#1d4ed8',
        'border_color' => 'rgba(255, 255, 255, 0.1)',
        'border_hover' => 'rgba(255, 255, 255, 0.2)',
        'success' => '#10b981',
        'warning' => '#f59e0b',
        'error' => '#ef4444',
        'info' => '#06b6d4',
        'shadow_primary' => 'rgba(0, 0, 0, 0.2)',
        'shadow_secondary' => 'rgba(0, 0, 0, 0.3)',
        'backdrop_blur' => 'rgba(15, 23, 42, 0.95)',
    ],
    'dark_purple' => [
        'name' => 'Dark Purple',
        'primary_bg' => '#1a0b2e',
        'secondary_bg' => '#2d1b4e',
        'card_bg' => 'rgba(255, 255, 255, 0.05)',
        'text_primary' => '#ffffff',
        'text_secondary' => 'rgba(255, 255, 255, 0.8)',
        'text_muted' => 'rgba(255, 255, 255, 0.6)',
        'accent_primary' => '#8b5cf6',
        'accent_secondary' => '#7c3aed',
        'border_color' => 'rgba(255, 255, 255, 0.1)',
        'border_hover' => 'rgba(255, 255, 255, 0.2)',
        'success' => '#10b981',
        'warning' => '#f59e0b',
        'error' => '#ef4444',
        'info' => '#06b6d4',
        'shadow_primary' => 'rgba(0, 0, 0, 0.2)',
        'shadow_secondary' => 'rgba(0, 0, 0, 0.3)',
        'backdrop_blur' => 'rgba(26, 11, 46, 0.95)',
    ],
    'dark_green' => [
        'name' => 'Dark Green',
        'primary_bg' => '#0a1c0a',
        'secondary_bg' => '#1a3a1a',
        'card_bg' => 'rgba(255, 255, 255, 0.05)',
        'text_primary' => '#ffffff',
        'text_secondary' => 'rgba(255, 255, 255, 0.8)',
        'text_muted' => 'rgba(255, 255, 255, 0.6)',
        'accent_primary' => '#22c55e',
        'accent_secondary' => '#16a34a',
        'border_color' => 'rgba(255, 255, 255, 0.1)',
        'border_hover' => 'rgba(255, 255, 255, 0.2)',
        'success' => '#10b981',
        'warning' => '#f59e0b',
        'error' => '#ef4444',
        'info' => '#06b6d4',
        'shadow_primary' => 'rgba(0, 0, 0, 0.2)',
        'shadow_secondary' => 'rgba(0, 0, 0, 0.3)',
        'backdrop_blur' => 'rgba(10, 28, 10, 0.95)',
    ],
    'light' => [
        'name' => 'Light Theme',
        'primary_bg' => '#f8fafc',
        'secondary_bg' => '#ffffff',
        'card_bg' => '#ffffff',
        'text_primary' => '#1e293b',
        'text_secondary' => '#475569',
        'text_muted' => '#64748b',
        'accent_primary' => '#3b82f6',
        'accent_secondary' => '#1d4ed8',
        'border_color' => '#e2e8f0',
        'border_hover' => '#cbd5e1',
        'success' => '#10b981',
        'warning' => '#f59e0b',
        'error' => '#ef4444',
        'info' => '#06b6d4',
        'shadow_primary' => 'rgba(0, 0, 0, 0.1)',
        'shadow_secondary' => 'rgba(0, 0, 0, 0.15)',
        'backdrop_blur' => 'rgba(248, 250, 252, 0.95)',
    ]
];

// Function to get current theme (can be extended to read from user preferences)
function getCurrentTheme() {
    global $themes;
    
    // Check for theme in URL parameter
    if (isset($_GET['theme']) && array_key_exists($_GET['theme'], $themes)) {
        return $_GET['theme'];
    }
    
    // Check for theme in session
    if (isset($_SESSION['theme']) && array_key_exists($_SESSION['theme'], $themes)) {
        return $_SESSION['theme'];
    }
    
    // Check for theme in cookie
    if (isset($_COOKIE['theme']) && array_key_exists($_COOKIE['theme'], $themes)) {
        return $_COOKIE['theme'];
    }
    
    // Default theme
    return 'dark_blue';
}

// Function to get theme variables
function getThemeVars($themeName = null) {
    global $themes;
    
    if ($themeName === null) {
        $themeName = getCurrentTheme();
    }
    
    return $themes[$themeName] ?? $themes['dark_blue'];
}

// Function to generate CSS variables
function generateThemeCSS($themeName = null) {
    $vars = getThemeVars($themeName);
    
    $css = ":root {\n";
    foreach ($vars as $key => $value) {
        if ($key !== 'name') {
            $css .= "  --theme-{$key}: {$value};\n";
        }
    }
    $css .= "}\n";
    
    return $css;
}

// Function to save theme preference
function setThemePreference($themeName) {
    global $themes;
    
    if (array_key_exists($themeName, $themes)) {
        $_SESSION['theme'] = $themeName;
        setcookie('theme', $themeName, time() + (86400 * 30), '/'); // 30 days
        return true;
    }
    
    return false;
}

// Handle theme switching
if (isset($_POST['switch_theme']) && isset($_POST['theme_name'])) {
    setThemePreference($_POST['theme_name']);
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}