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
function getCurrentTheme()
{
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
function getThemeVars($themeName = null)
{
    global $themes;

    if ($themeName === null) {
        $themeName = getCurrentTheme();
    }

    return $themes[$themeName] ?? $themes['dark_blue'];
}

// Function to generate CSS variables
function generateThemeCSS($themeName = null)
{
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
function setThemePreference($themeName)
{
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

/**
 * Renders a floating theme switcher UI.
 * This is called in many pages to allow dynamic theme adjustment.
 */
function renderThemeSwitcher()
{
    global $themes;
    $current = getCurrentTheme();

    ob_start();
    ?>
    <style>
        .theme-switcher-wrapper {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
        }

        .theme-toggle-btn {
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            font-size: 20px;
            cursor: pointer;
            background: var(--theme-secondary_bg);
            border: 1px solid var(--theme-border_color);
            color: var(--theme-text_primary);
            transition: all 0.3s ease;
        }

        .theme-toggle-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
        }

        .theme-menu {
            display: none;
            position: absolute;
            bottom: 60px;
            right: 0;
            background: var(--theme-secondary_bg);
            border: 1px solid var(--theme-border_color);
            border-radius: 12px;
            padding: 10px;
            width: 220px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
        }

        .theme-menu-form {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .theme-option-btn {
            justify-content: flex-start;
            width: 100%;
            text-align: start;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            background: transparent;
            border: 1px solid transparent;
            color: var(--theme-text_primary);
            cursor: pointer;
            border-radius: 8px;
            transition: background 0.2s ease;
            font-family: inherit;
        }

        .theme-option-btn:hover {
            background: var(--theme-border_hover);
        }

        .theme-option-btn.active {
            background: var(--theme-accent_primary);
            color: white;
        }

        .theme-color-indicator {
            display: inline-block;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            margin-inline-end: 10px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
    </style>
    <div id="theme-switcher-wrapper" class="theme-switcher-wrapper">
        <button id="theme-toggle-btn" class="theme-toggle-btn" title="Switch Theme">
            🎨
        </button>
        <div id="theme-menu" class="theme-menu">
            <form method="POST" class="theme-menu-form">
                <input type="hidden" name="switch_theme" value="1">
                <?php foreach ($themes as $id => $theme): ?>
                    <button type="submit" name="theme_name" value="<?= htmlspecialchars((string) $id) ?>"
                        class="theme-option-btn <?= $current === $id ? 'active' : '' ?>">
                        <span class="theme-color-indicator"
                            style="background: <?= htmlspecialchars((string) $theme['accent_primary']) ?>;"></span>
                        <?= htmlspecialchars((string) $theme['name']) ?>
                    </button>
                <?php endforeach; ?>
            </form>
        </div>
    </div>
    <script>
        (function () {
            const toggleBtn = document.getElementById('theme-toggle-btn');
            const menu = document.getElementById('theme-menu');
            const wrapper = document.getElementById('theme-switcher-wrapper');

            if (toggleBtn && menu) {
                toggleBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
                });

                document.addEventListener('click', function (e) {
                    if (!wrapper.contains(e.target)) {
                        menu.style.display = 'none';
                    }
                });
            }
        })();
    </script>
    <?php
    return ob_get_clean();
}